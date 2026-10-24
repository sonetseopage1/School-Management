<?php

use Carbon\Carbon;
use Illuminate\Support\Str;

if (! function_exists('n')) {
    /** Localised number: converts digits to Bangla when the locale is bn. */
    function n($value): string
    {
        $value = (string) $value;
        if (app()->getLocale() !== 'bn') {
            return $value;
        }

        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('money')) {
    function money($amount): string
    {
        return '৳'.n(number_format((float) $amount, 0));
    }
}

if (! function_exists('dfmt')) {
    /** Localised date, e.g. 15 Nov 2026 / ১৫ নভেম্বর ২০২৬ */
    function dfmt($date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '—';
        }
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);
        $out = $date->format($format);
        if (app()->getLocale() === 'bn') {
            $months = ['January' => 'জানুয়ারি', 'February' => 'ফেব্রুয়ারি', 'March' => 'মার্চ', 'April' => 'এপ্রিল', 'May' => 'মে', 'June' => 'জুন', 'July' => 'জুলাই', 'August' => 'আগস্ট', 'September' => 'সেপ্টেম্বর', 'October' => 'অক্টোবর', 'November' => 'নভেম্বর', 'December' => 'ডিসেম্বর'];
            $short = ['Jan' => 'জানু', 'Feb' => 'ফেব্রু', 'Mar' => 'মার্চ', 'Apr' => 'এপ্রিল', 'Jun' => 'জুন', 'Jul' => 'জুলাই', 'Aug' => 'আগস্ট', 'Sep' => 'সেপ্টেম্বর', 'Oct' => 'অক্টোবর', 'Nov' => 'নভেম্বর', 'Dec' => 'ডিসেম্বর'];
            $days = ['Saturday' => 'শনিবার', 'Sunday' => 'রবিবার', 'Monday' => 'সোমবার', 'Tuesday' => 'মঙ্গলবার', 'Wednesday' => 'বুধবার', 'Thursday' => 'বৃহস্পতিবার', 'Friday' => 'শুক্রবার'];
            $out = strtr($out, $days + $months + $short + ['Sat' => 'শনি', 'Sun' => 'রবি', 'Mon' => 'সোম', 'Tue' => 'মঙ্গল', 'Wed' => 'বুধ', 'Thu' => 'বৃহঃ', 'Fri' => 'শুক্র']);
        }

        return n($out);
    }
}

if (! function_exists('media')) {
    /** URL for an uploaded file or an external image. */
    function media(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : asset($path);
    }
}

if (! function_exists('store_upload')) {
    /** Move an uploaded file to public/uploads/{dir}; returns the relative path. */
    function store_upload($file, string $dir): string
    {
        $name = Str::random(20).'.'.$file->getClientOriginalExtension();
        $file->move(public_path('uploads/'.$dir), $name);

        return 'uploads/'.$dir.'/'.$name;
    }
}

if (! function_exists('delete_upload')) {
    function delete_upload(?string $path): void
    {
        if ($path && Str::startsWith($path, 'uploads/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
