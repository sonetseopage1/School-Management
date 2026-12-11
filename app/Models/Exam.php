<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use Translates;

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
     * Student-subject pairs still without a mark. 0 and absent both count as entered.
     */
    public function missingMarksCount(): int
    {
        $subjectIds = $this->examSubjects()->pluck('subject_id');
        $studentIds = Student::active()->where('school_class_id', $this->school_class_id)->pluck('id');
        $entered = Mark::where('exam_id', $this->id)
            ->whereIn('subject_id', $subjectIds)
            ->whereIn('student_id', $studentIds)
            ->where(fn ($q) => $q->whereNotNull('marks')->orWhere('absent', true))
            ->count();

        return $subjectIds->count() * $studentIds->count() - $entered;
    }

    public function canBePublished(): bool
    {
        return $this->examSubjects()->exists() && $this->missingMarksCount() === 0;
    }
}
