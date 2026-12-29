<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Who a study resource is shared with: a class (optionally one section), one student, one teacher,
 * every student or every teacher. A guardian sees what their children can see.
 */
class StudyResourceShare extends Model
{
    public const SCOPES = ['class', 'student', 'teacher', 'all_students', 'all_teachers'];

    /** Head office making a resource available to a whole branch (super admin only). */
    public const BRANCH_SCOPE = 'branch';

    protected $guarded = [];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(StudyResource::class, 'study_resource_id');
    }

    public function targetBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'target_branch_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Shares that reach this viewer. Teachers match by user; students and guardians match through
     * the given students (a guardian passes all their children, or the one being viewed).
     *
     * @param  Collection<int, Student>  $students
     */
    public function scopeReaching(Builder $query, User $user, Collection $students): Builder
    {
        return $query->where(function (Builder $q) use ($user, $students) {
            if ($user->hasRole('teacher')) {
                $q->where(fn (Builder $w) => $w->where('scope', 'all_teachers')
                    ->where(fn (Builder $b) => $b->whereNull('branch_id')->orWhere('branch_id', $user->branch_id)))
                    ->orWhere(fn (Builder $w) => $w->where('scope', 'teacher')->where('user_id', $user->id));

                return;
            }

            if ($students->isEmpty()) {
                $q->whereRaw('1 = 0');

                return;
            }

            $branchIds = $students->pluck('branch_id')->filter()->unique()->values();
            $q->where(fn (Builder $w) => $w->where('scope', 'all_students')
                ->where(fn (Builder $b) => $b->whereNull('branch_id')->orWhereIn('branch_id', $branchIds)))
                ->orWhere(fn (Builder $w) => $w->where('scope', 'student')->whereIn('student_id', $students->pluck('id')));

            foreach ($students as $student) {
                $q->orWhere(fn (Builder $w) => $w->where('scope', 'class')
                    ->where('school_class_id', $student->school_class_id)
                    ->where(fn (Builder $s) => $s->whereNull('section_id')->orWhere('section_id', $student->section_id)));
            }
        });
    }

    /** Human readable target, e.g. "Class Nine — Section A". */
    public function label(): string
    {
        return match ($this->scope) {
            'class' => trim($this->schoolClass?->t('name').($this->section ? ' — '.$this->section->name : ' — '.__('All sections'))),
            'student' => (string) $this->student?->t('name'),
            'teacher' => (string) $this->user?->displayName(),
            'branch' => '🏢 '.($this->targetBranch?->t('name') ?? '—'),
            'all_students' => __('All students'),
            default => __('All teachers'),
        };
    }
}
