<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    use Translates;

    protected $guarded = [];

    protected $casts = ['show_public' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
