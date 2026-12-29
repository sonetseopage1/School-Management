<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use BelongsToBranch, Translates;

    protected $guarded = [];

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('level')->orderBy('id');
    }
}
