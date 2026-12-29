<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class Fee extends Model
{
    use BelongsToBranch;

    protected string $branchFrom = 'student';

    protected $guarded = [];

    protected $casts = ['due_date' => 'date'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function due(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid);
    }
}
