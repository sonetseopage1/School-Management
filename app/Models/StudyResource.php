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

    /** Admins open everything; everyone else needs a share. */
    public static function canOpen(self $resource, User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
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
