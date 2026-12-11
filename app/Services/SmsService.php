<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Student;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/** Sends SMS through the sms.net.bd gateway; the API key lives in .env (SMS_API_KEY). */
class SmsService
{
    public function isConfigured(): bool
    {
        return filled(config('services.sms.key'));
    }

    /** Bangladeshi mobile numbers only: returns 8801XXXXXXXXX, or null when the number is unusable. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? '88'.$digits : null;
    }

    /**
     * @return array{ok: bool, response: string}
     */
    public function send(string $phone, string $message): array
    {
        try {
            $response = Http::asForm()
                ->connectTimeout(10)
                ->timeout(30)
                ->post(config('services.sms.url'), [
                    'api_key' => config('services.sms.key'),
                    'msg' => $message.' - '.config('school.name'),
                    'to' => $phone,
                ]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'response' => $e->getMessage()];
        }

        return [
            'ok' => $response->successful() && (int) $response->json('error', 1) === 0,
            'response' => mb_substr($response->body(), 0, 500),
        ];
    }

    /**
     * Phones that get a student's result. A number shared by both is used once.
     *
     * @return array<string, string> recipient type => normalized phone
     */
    public static function resultRecipients(Student $student): array
    {
        $phones = array_filter([
            'student' => self::normalizePhone($student->user?->phone),
            'guardian' => self::normalizePhone($student->guardian?->phone),
        ]);

        return array_unique($phones);
    }

    /**
     * Short English texts (one SMS part is 160 characters; Bangla would cut that to 70).
     * A test message carries one subject; the full result message carries total, GPA, grade and position.
     *
     * @param  array<string, mixed>  $row  one row of ResultService::compile()
     */
    public static function subjectMessage(Exam $exam, ExamSubject $examSubject, array $row, ?string $link = null): string
    {
        $line = $row['lines'][$examSubject->subject_id];
        $result = $line['absent'] ? 'Absent' : self::number($line['marks']).'/'.self::number($examSubject->full_marks);

        return self::who($row['student']).' '.$exam->name.' - '.$examSubject->subject->name.': '.$result.self::details($link);
    }

    /**
     * @param  array<string, mixed>  $row  one row of ResultService::compile()
     */
    public static function resultMessage(Exam $exam, Collection $subjects, array $row, ?string $link = null): string
    {
        if ($subjects->count() === 1) {
            return self::subjectMessage($exam, $subjects->first(), $row, $link);
        }

        $result = 'Total '.self::number($row['total']).'/'.self::number($row['full']).', GPA '.number_format($row['gpa'], 2).', Grade '.$row['letter'];
        $result .= $row['position'] ? ', Position '.$row['position'] : ($row['passed'] ? '' : ', Failed');

        return self::who($row['student']).' '.$exam->name.': '.$result.self::details($link);
    }

    private static function details(?string $link): string
    {
        return $link ? ' Details: '.$link : '';
    }

    private static function who(Student $student): string
    {
        return $student->name.($student->roll ? ' (Roll '.$student->roll.')' : '');
    }

    private static function number(mixed $value): string
    {
        return (string) (0 + round((float) $value, 2));
    }
}
