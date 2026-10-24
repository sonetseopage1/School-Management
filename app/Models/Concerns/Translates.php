<?php

namespace App\Models\Concerns;

trait Translates
{
    /** Returns the Bangla column ({field}_bn) when the locale is bn and it has a value. */
    public function t(string $field): ?string
    {
        if (app()->getLocale() === 'bn') {
            $bn = $this->{$field.'_bn'} ?? null;
            if (filled($bn)) {
                return $bn;
            }
        }

        return $this->{$field};
    }
}
