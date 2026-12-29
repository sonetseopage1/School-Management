<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use BelongsToBranch, Translates;

    protected string $branchFrom = 'schoolClass';

    protected $guarded = [];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_published' => 'boolean', 'published_at' => 'datetime'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function examSubjects()
    {
        return $this->hasMany(ExamSubject::class)->orderBy('exam_date')->orderBy('id');
    }

    public function marks()
    {
        return $this->hasMany(Mark::class);
    }

    /**
     * How many student-subject marks exist out of how many are expected. 0 and absent both count as entered.
     *
     * @return array{total: int, entered: int, percent: int}
     */
    public function marksProgress(): array
    {
        $subjectIds = $this->examSubjects()->pluck('subject_id');
        $studentIds = Student::active()->where('school_class_id', $this->school_class_id)->pluck('id');
        $entered = Mark::where('exam_id', $this->id)
            ->whereIn('subject_id', $subjectIds)
            ->whereIn('student_id', $studentIds)
            ->where(fn ($q) => $q->whereNotNull('marks')->orWhere('absent', true))
            ->count();
        $total = $subjectIds->count() * $studentIds->count();

        return ['total' => $total, 'entered' => $entered, 'percent' => $total ? (int) floor($entered / $total * 100) : 0];
    }

    /** Student-subject pairs still without a mark. */
    public function missingMarksCount(): int
    {
        $progress = $this->marksProgress();

        return $progress['total'] - $progress['entered'];
    }

    /** Where the exam is in its life: setup, marking, ready or published. */
    public function stage(?array $progress = null): string
    {
        $progress ??= $this->marksProgress();

        return match (true) {
            $this->is_published => 'published',
            $progress['total'] === 0 => 'setup',
            $progress['entered'] < $progress['total'] => 'marking',
            default => 'ready',
        };
    }

    public function canBePublished(): bool
    {
        return $this->examSubjects()->exists() && $this->missingMarksCount() === 0;
    }
}
