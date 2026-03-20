<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CoopMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Set COOP header
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        return $response;
    }
}
