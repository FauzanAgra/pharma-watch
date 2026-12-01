<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoModeEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('pharmawatch.demo_mode')) {
            abort(403, 'Mode Demo tidak aktif pada lingkungan ini.');
        }

        return $next($request);
    }
}
