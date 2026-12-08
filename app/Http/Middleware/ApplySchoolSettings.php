<?php

namespace App\Http\Middleware;

use App\Models\SchoolSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySchoolSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        SchoolSetting::first()?->applyToConfig();

        return $next($request);
    }
}
