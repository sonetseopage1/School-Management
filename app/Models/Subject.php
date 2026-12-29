<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use BelongsToBranch, Translates;

    protected string $branchFrom = 'schoolClass';

    protected $guarded = [];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
