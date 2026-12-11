<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Student;
use Illuminate\Support\Collection;

class ResultService
{
    /** Bangladesh GPA-5 scale. */
    public static function grade(float $percent): array
    {
        return match (true) {
            $percent >= 80 => ['A+', 5.0],
            $percent >= 70 => ['A', 4.0],
            $percent >= 60 => ['A-', 3.5],
            $percent >= 50 => ['B', 3.0],
            $percent >= 40 => ['C', 2.0],
            $percent >= 33 => ['D', 1.0],
            default => ['F', 0.0],
        };
    }

    /**
     * Build the full result sheet of an exam: one row per student, ranked.
     * With $publishedSubjectsOnly only the subjects published on their own are included.
     *
     * @return array{exam: Exam, subjects: Collection, rows: Collection}
     */
    public static function compile(Exam $exam, ?int $sectionId = null, bool $publishedSubjectsOnly = false): array
    {
        $exam->loadMissing('schoolClass');
        $subjects = $exam->examSubjects()->with('subject')->when($publishedSubjectsOnly, fn ($q) => $q->where('is_published', true))->get();
        $students = Student::active()
            ->where('school_class_id', $exam->school_class_id)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->with('section')
            ->orderBy('roll')->orderBy('name')
            ->get();
        $marks = $exam->marks()->get()->groupBy('student_id');

        $rows = $students->map(function (Student $s) use ($subjects, $marks) {
            $mine = ($marks[$s->id] ?? collect())->keyBy('subject_id');
            $total = 0;
            $full = 0;
            $points = 0;
            $fails = 0;
            $entered = 0;
            $lines = [];
            foreach ($subjects as $es) {
                $m = $mine[$es->subject_id] ?? null;
                $obtained = $m && ! $m->absent && $m->marks !== null ? (float) $m->marks : null;
                $pct = $obtained !== null && $es->full_marks ? $obtained / $es->full_marks * 100 : 0;
                [$letter, $gp] = self::grade($pct);
                if ($obtained !== null && $obtained < $es->pass_marks) {
                    $letter = 'F';
                    $gp = 0.0;
                }
                if ($obtained === null) {
                    $letter = $m && $m->absent ? 'AB' : '—';
                    $gp = 0.0;
                    $fails += $m && $m->absent ? 1 : 0;
                } else {
                    $entered++;
                    $fails += $letter === 'F' ? 1 : 0;
                }
                $total += $obtained ?? 0;
                $full += $es->full_marks;
                $points += $gp;
                $lines[$es->subject_id] = ['marks' => $obtained, 'letter' => $letter, 'gp' => $gp, 'absent' => (bool) ($m?->absent)];
            }
            $count = max(1, $subjects->count());
            $gpa = $fails > 0 || $entered === 0 ? 0.0 : min(5.0, round($points / $count, 2));
            $percent = $full ? round($total / $full * 100, 1) : 0;

            return [
                'student' => $s,
                'lines' => $lines,
                'total' => $total,
                'full' => $full,
                'percent' => $percent,
                'gpa' => $gpa,
                'letter' => $fails > 0 || $entered === 0 ? 'F' : self::grade($percent)[0],
                'passed' => $fails === 0 && $entered > 0,
                'complete' => $entered === $subjects->count(),
            ];
        });

        $previous = null;
        $rank = 0;
        $ranked = $rows->sortBy([['passed', 'desc'], ['gpa', 'desc'], ['total', 'desc']])->values()
            ->map(function ($r, $i) use (&$previous, &$rank) {
                $key = [$r['passed'], $r['gpa'], $r['total']];
                $rank = $key === $previous ? $rank : $i + 1;
                $previous = $key;
                $r['rank'] = $rank;
                $r['position'] = $r['passed'] ? $rank : null;

                return $r;
            });

        return ['exam' => $exam, 'subjects' => $subjects, 'rows' => $ranked];
    }

    /**
     * Class-level figures for the result report: pass rate, grade spread, subject analysis and the merit list.
     *
     * @param  array{exam: Exam, subjects: Collection, rows: Collection}  $sheet  from compile()
     * @return array<string, mixed>
     */
    public static function analyse(array $sheet): array
    {
        $rows = $sheet['rows']->filter(fn (array $r) => collect($r['lines'])->contains(fn (array $l) => $l['marks'] !== null || $l['absent']))->values();
        $passed = $rows->where('passed', true);

        $subjects = $sheet['subjects']->map(function ($es) use ($rows) {
            $lines = $rows->map(fn (array $r) => $r['lines'][$es->subject_id]);
            $marks = $lines->pluck('marks')->filter(fn ($m) => $m !== null);
            $failed = $lines->filter(fn (array $l) => $l['letter'] === 'F' || $l['letter'] === 'AB')->count();

            return [
                'subject' => $es,
                'appeared' => $marks->count(),
                'absent' => $lines->where('absent', true)->count(),
                'average' => $marks->count() ? round($marks->avg(), 1) : null,
                'highest' => $marks->max(),
                'lowest' => $marks->min(),
                'failed' => $failed,
                'passRate' => $lines->count() ? (int) round(($lines->count() - $failed) / $lines->count() * 100) : 0,
            ];
        });

        $grades = collect(['A+', 'A', 'A-', 'B', 'C', 'D', 'F'])->mapWithKeys(fn (string $g) => [$g => $rows->where('letter', $g)->count()]);

        return [
            'students' => $rows->count(),
            'passed' => $passed->count(),
            'failed' => $rows->count() - $passed->count(),
            'passRate' => $rows->count() ? (int) round($passed->count() / $rows->count() * 100) : 0,
            'average' => $rows->count() ? round($rows->avg('percent'), 1) : 0,
            'topGpa' => $rows->max('gpa') ?? 0,
            'highest' => $rows->sortByDesc('total')->first(),
            'subjects' => $subjects,
            'grades' => $grades,
            'merit' => $rows->sortBy('rank')->values(),
        ];
    }

    /** Result of a single student in an exam (with position among class). */
    public static function forStudent(Exam $exam, Student $student, bool $publishedSubjectsOnly = false): ?array
    {
        $sheet = self::compile($exam, null, $publishedSubjectsOnly);
        $row = $sheet['rows']->firstWhere(fn ($r) => $r['student']->id === $student->id);

        return $row ? ['exam' => $exam, 'subjects' => $sheet['subjects'], 'row' => $row, 'classSize' => $sheet['rows']->count()] : null;
    }
}
