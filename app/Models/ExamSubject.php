<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSubject extends Model
{
    protected $guarded = [];

    protected $casts = ['exam_date' => 'date', 'is_published' => 'boolean', 'published_at' => 'datetime'];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Students of the class still without a mark in this subject. 0 and absent both count as entered.
     */
    public function missingMarksCount(): int
    {
        $studentIds = Student::active()->where('school_class_id', $this->exam->school_class_id)->pluck('id');
        $entered = Mark::where('exam_id', $this->exam_id)
            ->where('subject_id', $this->subject_id)
            ->whereIn('student_id', $studentIds)
            ->where(fn ($q) => $q->whereNotNull('marks')->orWhere('absent', true))
            ->count();

        return $studentIds->count() - $entered;
    }

    public function canBePublished(): bool
    {
        return $this->missingMarksCount() === 0 && Student::active()->where('school_class_id', $this->exam->school_class_id)->exists();
    }
}
