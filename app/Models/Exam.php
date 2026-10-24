<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_published' => 'boolean', 'published_at' => 'datetime'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function examSubjects()
    {
        return $this->hasMany(ExamSubject::class)->orderBy('exam_date')->orderBy('id');
    }

    public function marks()
    {
        return $this->hasMany(Mark::class);
    }
}
