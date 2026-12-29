<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One published build of the Android app. A mandatory release forces older installs to update. */
class AppRelease extends Model
{
    protected $guarded = [];

    protected $casts = ['is_mandatory' => 'boolean', 'version_code' => 'integer'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function latest(): ?self
    {
        return static::query()->orderByDesc('version_code')->first();
    }

    /** Oldest version code still allowed to run: the newest mandatory release (0 when none is mandatory). */
    public static function minimumCode(): int
    {
        return (int) static::query()->where('is_mandatory', true)->max('version_code');
    }

    public function downloadUrl(): ?string
    {
        return $this->apk_path ? asset($this->apk_path) : $this->apk_url;
    }
}
