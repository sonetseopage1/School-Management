<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keeps a model's rows inside the branch of whoever is logged in. Branch staff only ever see their own
 * branch; the super admin sees every branch unless one is picked in the branch switcher.
 *
 * A model can set `$branchFrom` to the name of a belongsTo relation so a new row inherits its parent's
 * branch (a student takes the branch of their class).
 */
trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            $branchId = BranchContext::id();
            if ($branchId !== null) {
                $query->where($query->getModel()->qualifyColumn('branch_id'), $branchId);
            }
        });

        static::creating(function ($model) {
            if ($model->branch_id !== null) {
                return;
            }

            $source = $model->branchSource();
            if ($source !== null) {
                $relation = $model->{$source}();
                if ($model->getAttribute($relation->getForeignKeyName()) !== null) {
                    $model->branch_id = $relation->withoutGlobalScopes()->value('branch_id');
                }
            }

            $model->branch_id ??= BranchContext::id() ?: Branch::mainId();
        });
    }

    /** Name of the belongsTo relation a new row copies its branch from, if any. */
    public function branchSource(): ?string
    {
        return $this->branchFrom ?? null;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
