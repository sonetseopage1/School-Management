<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['is_public' => 'boolean', 'is_important' => 'boolean', 'published_at' => 'datetime'];

    public const CATEGORIES = ['general', 'important', 'event', 'admission', 'exam', 'holiday'];

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function scopePublished($q)
    {
        return $q->where('published_at', '<=', now());
    }

    /** Notices a given user is allowed to see. */
    public function scopeVisibleTo($q, User $user)
    {
        $q->published();
        $branchIds = $user->branchIds();
        if ($branchIds !== null) {
            $q->where(fn ($b) => $b->whereNull('branch_id')->orWhereIn('branch_id', $branchIds));
        }

        return $q->where(function ($w) use ($user) {
            if ($user->hasRole('admin', 'accounts')) {
                return;
            }
            $w->where('audience', 'all');
            if ($user->hasRole('teacher')) {
                $w->orWhere('audience', 'teachers')->orWhere('created_by', $user->id);
                $w->orWhere('audience', 'class');
            } else {
                $w->orWhere('audience', 'guardians');
                $classIds = $user->familyStudents()->pluck('school_class_id');
                $w->orWhere(fn ($c) => $c->where('audience', 'class')->whereIn('school_class_id', $classIds));
            }
        });
    }
}
