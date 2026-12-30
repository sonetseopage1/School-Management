<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\SmsLog;
use App\Services\ResultService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Sends results by SMS to students and guardians (admin only, one click per batch).
 * Scope: the full exam result, or a single test (one subject of the exam).
 */
class ExamSmsController extends Controller
{
    /** Messages sent per request, so a large class never runs into the server time limit. */
    private const BATCH = 40;

    public function show(Request $request, Exam $exam, SmsService $sms)
    {
        $examSubject = $this->scope($request, $exam);
        $after = $request->filled('after') ? $request->integer('after') : null;
        $items = $this->items($exam, $examSubject, $after);

        return view('exams.sms', [
            'exam' => $exam->load(['schoolClass', 'examSubjects.subject']),
            'examSubject' => $examSubject,
            'items' => $items,
            'pending' => $items->where('sent', false)->count(),
            'configured' => $sms->isConfigured(),
            'after' => $after,
            'withoutPhone' => $this->withoutPhone($exam, $examSubject),
            'published' => $this->isPublished($exam, $examSubject),
        ]);
    }

    public function send(Request $request, Exam $exam, SmsService $sms)
    {
        abort_unless($sms->isConfigured(), 422, __('SMS is not set up. Add SMS_API_KEY to the .env file.'));
        $examSubject = $this->scope($request, $exam);
        $after = $request->boolean('resend')
            ? (int) SmsLog::where('exam_id', $exam->id)->where('subject_id', $examSubject?->subject_id)->max('id')
            : ($request->filled('after') ? $request->integer('after') : null);

        $items = $this->items($exam, $examSubject, $after);
        if ($request->boolean('selection')) {
            $picked = array_map('strval', (array) $request->input('pick', []));
            $batch = $items->filter(fn (array $item) => in_array($item['student']->id.'|'.$item['recipient'], $picked, true))->take(self::BATCH);
        } else {
            $batch = $items->where('sent', false)->sortBy('attempted')->take(self::BATCH);
        }
        $sent = 0;
        $failed = 0;
        set_time_limit(120);

        foreach ($batch as $item) {
            $result = $sms->send($item['phone'], $item['message']);
            SmsLog::create([
                'exam_id' => $exam->id,
                'student_id' => $item['student']->id,
                'subject_id' => $examSubject?->subject_id,
                'recipient' => $item['recipient'],
                'phone' => $item['phone'],
                'message' => $item['message'],
                'status' => $result['ok'] ? SmsLog::SENT : SmsLog::FAILED,
                'response' => $result['response'],
            ]);
            $result['ok'] ? $sent++ : $failed++;
        }

        $remaining = $this->items($exam, $examSubject, $after)->where('sent', false)->count();
        $note = __(':sent sent, :failed failed, :left left.', ['sent' => $sent, 'failed' => $failed, 'left' => $remaining]);

        return redirect()->route('app.exams.sms', array_filter(['exam' => $exam, 'subject' => $examSubject?->id, 'after' => $after], fn ($v) => $v !== null))->with($failed ? 'warn' : 'ok', $note);
    }

    /** The portal link is only worth sending once what it points to is published. */
    private function isPublished(Exam $exam, ?ExamSubject $examSubject): bool
    {
        return $exam->is_published || ($examSubject !== null && $examSubject->is_published);
    }

    /** The single test asked for in ?subject=, or null for the full exam result. */
    private function scope(Request $request, Exam $exam): ?ExamSubject
    {
        if (! $request->filled('subject')) {
            return null;
        }

        return $exam->examSubjects()->with('subject')->whereKey($request->input('subject'))->firstOrFail()->setRelation('exam', $exam);
    }

    /**
     * The result sheet and its rows that have something to report for the chosen scope.
     *
     * @return array{0: array<string, mixed>, 1: Collection<int, array<string, mixed>>}
     */
    private function rows(Exam $exam, ?ExamSubject $examSubject): array
    {
        $sheet = ResultService::compile($exam);
        $rows = $sheet['rows']->filter(function (array $row) use ($examSubject) {
            $lines = $examSubject ? [$row['lines'][$examSubject->subject_id]] : $row['lines'];

            return collect($lines)->contains(fn (array $line) => $line['marks'] !== null || $line['absent']);
        })->each(fn (array $row) => $row['student']->loadMissing(['user', 'guardian']));

        return [$sheet, $rows];
    }

    /**
     * One entry per message that would go out, with its delivery state.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function items(Exam $exam, ?ExamSubject $examSubject, ?int $after): Collection
    {
        [$sheet, $rows] = $this->rows($exam, $examSubject);
        $logs = SmsLog::where('exam_id', $exam->id)->where('subject_id', $examSubject?->subject_id)->get()
            ->groupBy(fn (SmsLog $log) => $log->student_id.'|'.$log->recipient.'|'.$log->phone);

        return $rows
            ->flatMap(function (array $row) use ($exam, $examSubject, $sheet, $logs, $after) {
                $link = $this->isPublished($exam, $examSubject) ? route('result.link', [$exam, $row['student']]) : null;
                $message = $examSubject
                    ? SmsService::subjectMessage($exam, $examSubject, $row, $link)
                    : SmsService::resultMessage($exam, $sheet['subjects'], $row, $link);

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
                })->values();
            })
            ->values();
    }

    /** Students with marks but no usable phone number for anyone. */
    private function withoutPhone(Exam $exam, ?ExamSubject $examSubject): Collection
    {
        return $this->rows($exam, $examSubject)[1]
            ->filter(fn (array $row) => SmsService::resultRecipients($row['student']) === [])
            ->map(fn (array $row) => $row['student'])
            ->values();
    }
}
