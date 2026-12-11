<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Exam;
use App\Services\ResultService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Guardian / student views: attendance, results, performance, fees. */
class FamilyController extends Controller
{
    private function ctx(Request $request): array
    {
        $user = $request->user();
        $student = $user->pickStudent($request->query('student'));

        return ['student' => $student, 'students' => $user->familyStudents()];
    }

    public function attendance(Request $request)
    {
        $ctx = $this->ctx($request);
        $student = $ctx['student'];
        $month = Carbon::parse(($request->query('month') ?: now()->format('Y-m')).'-01');
        $records = collect();
        $summary = null;
        if ($student) {
            $records = Attendance::where('student_id', $student->id)
                ->whereBetween('date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->get()
                ->keyBy(fn ($r) => $r->date->day);
            $summary = $student->attendanceSummary($month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString());
        }

        return view('family.attendance', $ctx + ['month' => $month, 'records' => $records, 'summary' => $summary, 'overall' => $student?->attendanceSummary()]);
    }

    public function results(Request $request)
    {
        $ctx = $this->ctx($request);
        $student = $ctx['student'];
        $exams = $student
            ? Exam::where('school_class_id', $student->school_class_id)
                ->where(fn ($q) => $q->where('is_published', true)->orWhereHas('examSubjects', fn ($s) => $s->where('is_published', true)))
                ->latest('id')->get()
            : collect();
        $exam = $exams->firstWhere('id', (int) $request->query('exam')) ?? $exams->first();

        return view('family.results', $ctx + ['exams' => $exams, 'exam' => $exam, 'res' => $exam ? ResultService::forStudent($exam, $student, ! $exam->is_published) : null, 'partial' => $exam && ! $exam->is_published]);
    }

    public function performance(Request $request)
    {
        $ctx = $this->ctx($request);
        $student = $ctx['student'];
        $trend = collect();
        $months = collect();
        if ($student) {
            $exams = Exam::where('school_class_id', $student->school_class_id)->where('is_published', true)->oldest('published_at')->get();
            $trend = $exams->map(function ($e) use ($student) {
                $res = ResultService::forStudent($e, $student);

                return $res ? ['exam' => $e, 'row' => $res['row'], 'size' => $res['classSize']] : null;
            })->filter()->values();
            $months = collect(range(5, 0))->map(function ($i) use ($student) {
                $m = now()->subMonths($i);

                return ['label' => $m->format('M'), 'sum' => $student->attendanceSummary($m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString())];
            });
        }

        return view('family.performance', $ctx + [
            'trend' => $trend,
            'months' => $months,
            'overall' => $student?->attendanceSummary(),
            'remarks' => $student ? $student->remarks()->with('teacher')->latest()->limit(10)->get() : collect(),
        ]);
    }

    public function fees(Request $request)
    {
        $ctx = $this->ctx($request);
        $fees = $ctx['student'] ? $ctx['student']->fees()->with('payments')->latest()->get() : collect();

        return view('family.fees', $ctx + ['fees' => $fees]);
    }
}
