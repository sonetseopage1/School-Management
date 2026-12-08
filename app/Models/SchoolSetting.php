<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** School identity edited by the admin; blank values fall back to config/school.php. */
class SchoolSetting extends Model
{
    public const SOCIAL = ['facebook', 'youtube', 'linkedin'];

    protected $guarded = [];

    /** Overlay the saved values on config('school.*') so every view picks them up. */
    public function applyToConfig(): void
    {
        foreach ($this->only(['name', 'name_bn', 'short_name', 'tagline', 'motto', 'phone', 'email', 'address', 'address_bn', 'logo']) as $key => $value) {
            if (filled($value)) {
                config(["school.{$key}" => $value]);
            }
        }

        foreach (self::SOCIAL as $network) {
            if (filled($this->{$network})) {
                config(["school.social.{$network}" => $this->{$network}]);
            }
        }
    }
}
