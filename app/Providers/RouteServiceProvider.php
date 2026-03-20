<?php

namespace App\Providers;

use App\Domains\Publishing\Models\Article;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });

        // Higher rate limit for agent/workflow APIs (internal service calls)
        RateLimiter::for('agent-api', function (Request $request) {
            return Limit::perMinute(500)->by($request->ip()); // Much higher for internal calls
        });

        Route::bind('article', function ($value) {
            // Support both numeric IDs (for website pages) and slugs (for CMS articles)
            if (is_numeric($value)) {
                return Article::findOrFail($value);
            }

            return Article::whereHas('translations', function ($q) use ($value) {
                $q->where('slug', $value);
            })->firstOrFail();
        });
        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));



            Route::middleware('web')
                ->group(base_path('routes/editor.php'));

            Route::middleware('web')
                ->group(base_path('routes/websites.php'));


        });
    }
}
