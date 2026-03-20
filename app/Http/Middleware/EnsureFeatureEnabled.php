<?php

namespace App\Http\Middleware;

use App\Domains\Publishing\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $enabled = SiteSetting::val("feature_{$feature}", true);
        if (!$enabled) {
            abort(404);
        }

        return $next($request);
    }
}
