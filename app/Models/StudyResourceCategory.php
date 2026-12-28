<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyResourceCategory extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function resources(): HasMany
    {
        return $this->hasMany(StudyResource::class);
    }
}
