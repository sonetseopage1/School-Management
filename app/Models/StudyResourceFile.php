<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** One downloadable file of a study resource, kept on the private "study" disk. */
class StudyResourceFile extends Model
{
    protected $guarded = [];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(StudyResource::class, 'study_resource_id');
    }

    public function deleteStored(): void
    {
        Storage::disk('study')->delete($this->file_path);
    }

    public function humanSize(): string
    {
        return StudyResource::formatBytes((int) $this->file_size);
    }

    public function icon(): string
    {
        return match ($this->file_type) {
            'pdf' => '📕',
            'zip' => '🗜️',
            'image' => '🖼️',
            'pptx' => '📊',
            default => '📄',
        };
    }
}
