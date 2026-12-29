<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyResourceCategory extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Head-office categories (no branch) are shared with everyone; a manager adds their own on top. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $ids = $user->branchIds();

        return $ids === null ? $query : $query->where(fn (Builder $q) => $q->whereNull('branch_id')->orWhereIn('branch_id', $ids));
    }

    public function isEditableBy(User $user): bool
    {
        return $user->isSuperAdmin() || ($this->branch_id !== null && (int) $this->branch_id === (int) $user->branch_id);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(StudyResource::class);
    }
}
