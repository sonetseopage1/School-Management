<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One school branch. Super admin creates branches and their managers; every branch keeps its own data. */
class Branch extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function managers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'branch_manager');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** The first branch: where data from before branches existed lives. */
    public static function mainId(): ?int
    {
        return static::query()->orderBy('id')->value('id');
    }
}
