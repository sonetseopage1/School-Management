<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\SmsLog;
use App\Services\ResultService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Sends exam results by SMS to students and guardians (admin only, one click per batch). */
class ExamSmsController extends Controller
{
    /** Messages sent per request, so a large class never runs into the server time limit. */
    private const BATCH = 40;

    public function show(Request $request, Exam $exam, SmsService $sms)
    {
        $after = $request->filled('after') ? $request->integer('after') : null;
        $items = $this->items($exam, $after);

        return view('exams.sms', [
            'exam' => $exam->load('schoolClass'),
            'items' => $items,
            'pending' => $items->where('sent', false)->count(),
            'configured' => $sms->isConfigured(),
            'after' => $after,
            'withoutPhone' => $this->withoutPhone($exam),
        ]);
    }

    public function send(Request $request, Exam $exam, SmsService $sms)
    {
        abort_unless($sms->isConfigured(), 422, __('SMS is not set up. Add SMS_API_KEY to the .env file.'));
        $after = $request->boolean('resend')
            ? (int) SmsLog::where('exam_id', $exam->id)->max('id')
            : ($request->filled('after') ? $request->integer('after') : null);

        $batch = $this->items($exam, $after)->where('sent', false)->sortBy('attempted')->take(self::BATCH);
        $sent = 0;
        $failed = 0;
        set_time_limit(120);

        foreach ($batch as $item) {
            $result = $sms->send($item['phone'], $item['message']);
            SmsLog::create([
                'exam_id' => $exam->id,
                'student_id' => $item['student']->id,
                'recipient' => $item['recipient'],
                'phone' => $item['phone'],
                'message' => $item['message'],
                'status' => $result['ok'] ? SmsLog::SENT : SmsLog::FAILED,
                'response' => $result['response'],
            ]);
            $result['ok'] ? $sent++ : $failed++;
        }

        $remaining = $this->items($exam, $after)->where('sent', false)->count();
        $note = __(':sent sent, :failed failed, :left left.', ['sent' => $sent, 'failed' => $failed, 'left' => $remaining]);

        return redirect()->route('app.exams.sms', ['exam' => $exam, 'after' => $after])->with('ok', $note);
    }

    /**
     * One entry per message that would go out, with its delivery state.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function items(Exam $exam, ?int $after): Collection
    {
        $sheet = ResultService::compile($exam);
        $sheet['rows']->each(fn (array $row) => $row['student']->loadMissing(['user', 'guardian']));
        $logs = SmsLog::where('exam_id', $exam->id)->get()->groupBy(fn (SmsLog $log) => $log->student_id.'|'.$log->recipient.'|'.$log->phone);

        return $sheet['rows']
            ->filter(fn (array $row) => collect($row['lines'])->contains(fn (array $line) => $line['marks'] !== null || $line['absent']))
            ->flatMap(function (array $row) use ($exam, $sheet, $logs, $after) {
                $message = SmsService::resultMessage($exam, $sheet['subjects'], $row);

                return collect(SmsService::resultRecipients($row['student']))->map(function (string $phone, string $recipient) use ($row, $message, $logs, $after) {
                    $mine = $logs->get($row['student']->id.'|'.$recipient.'|'.$phone, collect());

                    return [
                        'student' => $row['student'],
                        'recipient' => $recipient,
                        'phone' => $phone,
                        'message' => $message,
                        'sent' => $mine->contains(fn (SmsLog $log) => $log->status === SmsLog::SENT && ($after === null || $log->id > $after)),
                        'attempted' => $mine->isNotEmpty() ? 1 : 0,
                        'failed' => $mine->last()?->status === SmsLog::FAILED,
                    ];
                });
            })
            ->values();
    }

    /** Students with marks but no usable phone number for anyone. */
    private function withoutPhone(Exam $exam): Collection
    {
        return ResultService::compile($exam)['rows']
            ->filter(fn (array $row) => collect($row['lines'])->contains(fn (array $line) => $line['marks'] !== null || $line['absent']))
            ->filter(function (array $row) {
                $row['student']->loadMissing(['user', 'guardian']);

                return SmsService::resultRecipients($row['student']) === [];
            })
            ->map(fn (array $row) => $row['student'])
            ->values();
    }
}
