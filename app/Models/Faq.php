<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use Translates;

    protected $guarded = [];
}
