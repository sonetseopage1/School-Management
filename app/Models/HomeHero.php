<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The single hero banner of the home page. */
class HomeHero extends Model
{
    public const DEFAULT_IMAGE = 'images/landing/hero.jpg';

    protected $guarded = [];

    public function imageUrl(): string
    {
        return media($this->image ?: self::DEFAULT_IMAGE);
    }
}
