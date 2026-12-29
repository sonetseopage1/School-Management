<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A study resource (notes, suggestions, question banks…) an admin shares with classes, students or teachers.
 * A package is a resource without files of its own that bundles other resources.
 */
class StudyResource extends Model
{
    public const FILE_TYPES = ['pdf', 'zip', 'image', 'pptx'];

    protected $guarded = [];

    protected $casts = ['is_package' => 'boolean', 'is_active' => 'boolean', 'demo_is_custom' => 'boolean'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Resources a manager can work with: the super admin sees all (or the picked branch plus head office),
     * a branch manager sees their own plus head-office ones made available to their branch.
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            $picked = $user->branchIds();

            return $picked === null ? $query : $query->where(fn (Builder $q) => $q->whereNull('study_resources.branch_id')->orWhereIn('study_resources.branch_id', $picked));
        }

        $branchId = (int) $user->branch_id;

        return $query->where(fn (Builder $q) => $q->where('study_resources.branch_id', $branchId)
            ->orWhereIn('study_resources.id', StudyResourceShare::query()->where('scope', StudyResourceShare::BRANCH_SCOPE)->where('target_branch_id', $branchId)->select('study_resource_id')));
    }

    /** Only the super admin edits head-office resources; a branch manager edits their own. */
    public function isEditableBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->branch_id !== null && (int) $this->branch_id === (int) $user->branch_id;
    }

    public function isManageableBy(User $user): bool
    {
        return static::query()->manageableBy($user)->whereKey($this->id)->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StudyResourceCategory::class, 'study_resource_category_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(StudyResourceFile::class)->orderBy('sort_order')->orderBy('id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(StudyResourceShare::class);
    }

    /** The resources bundled into a package. */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'study_resource_items', 'package_id', 'item_id')
            ->withPivot('sort_order')->orderBy('study_resource_items.sort_order');
    }

    /**
     * Resources this viewer may open: shared with them directly, or part of a shared package.
     *
     * @param  Collection<int, Student>  $students
     */
    public function scopeAccessibleBy(Builder $query, User $user, Collection $students): Builder
    {
        $shared = StudyResourceShare::query()->reaching($user, $students)->pluck('study_resource_id')->unique()->values();
        $bundled = DB::table('study_resource_items')->whereIn('package_id', $shared)->pluck('item_id');

        return $query->where('is_active', true)
            ->whereIn('id', $shared->merge($bundled)->unique()->values());
    }

    /** Admins open everything they manage; everyone else needs a share. */
    public static function canOpen(self $resource, User $user): bool
    {
        if ($user->hasRole('admin')) {
            return $resource->isManageableBy($user);
        }

        return static::query()->accessibleBy($user, $user->familyStudents())->whereKey($resource->id)->exists();
    }

    public static function typeFromExtension(string $extension): ?string
    {
        return match (strtolower($extension)) {
            'pdf' => 'pdf',
            'zip' => 'zip',
            'jpg', 'jpeg', 'png', 'webp', 'gif' => 'image',
            'ppt', 'pptx' => 'pptx',
            default => null,
        };
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return n(number_format($bytes / 1048576, 1)).' MB';
        }

        return n(max(1, (int) ceil($bytes / 1024))).' KB';
    }

    public function humanSize(): string
    {
        return self::formatBytes((int) $this->file_size);
    }

    public function coverUrl(): ?string
    {
        return media($this->cover_path)
            ?? (($this->demo_path && ! $this->isPdfDemo()) ? media($this->demo_path) : null);
    }

    public function isPdfDemo(): bool
    {
        return $this->demo_path && strtolower(pathinfo($this->demo_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    /** Total size and page count follow the files (or, for a package, the bundled resources). */
    public function syncFromFiles(): void
    {
        $files = $this->files()->get();
        $this->file_size = (int) $files->sum('file_size');
        $this->total_pages = ((int) $files->sum('total_pages')) ?: null;
    }

    /** Removes every stored file, cover and demo of this resource. */
    public function deleteFiles(): void
    {
        foreach ($this->files as $file) {
            $file->deleteStored();
        }
        delete_upload($this->cover_path);
        delete_upload($this->demo_path);
    }
}
