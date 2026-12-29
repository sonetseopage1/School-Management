<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || ! $user->hasRole(...$roles)) {
            abort(403, __('You do not have access to this page.'));
        }

        return $next($request);
    }
}
