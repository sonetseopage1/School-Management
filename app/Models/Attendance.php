<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use BelongsToBranch;

    protected string $branchFrom = 'student';

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
