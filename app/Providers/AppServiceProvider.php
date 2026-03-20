<?php

namespace App\Providers;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        \Illuminate\Database\Eloquent\Factories\Factory::guessFactoryNamesUsing(function (string $modelName) {
            // App\Domains\Identity\Models\User -> Database\Factories\UserFactory
            // Remove 'App\Domains\' ... '\Models\' and append 'Factory'
            // But flattening it might be ambiguous if names collide.
            // Let's assume flatness for now as factories are flat in database/factories.

            $modelName = class_basename($modelName);

            return 'Database\\Factories\\' . $modelName . 'Factory';
        });

        if (config('app.env') === 'production') {
            $this->app['request']->server->set('HTTPS', 'on');
            \URL::forceScheme('https');
        }
        View::composer('*', function ($view) {
            $site_settings = Cache::rememberForever('site_settings:all', function () {
                try {
                    return SiteSetting::all()->pluck('value', 'key')->toArray();
                } catch (\Exception $e) {
                    // Handle case where table doesn't exist yet (e.g., first migration)
                    return [];
                }
            });

            $view->with('site_settings', $site_settings);
        });
    }
}
