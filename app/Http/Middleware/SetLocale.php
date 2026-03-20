<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    public function handle($request, Closure $next)
    {
        $lang = Session::get('locale');

        if (! $lang) {
            $acceptLanguage = $request->server('HTTP_ACCEPT_LANGUAGE');
            $lang = $acceptLanguage ? substr($acceptLanguage, 0, 2) : 'en';
        }

        if (! in_array($lang, ['en', 'fr', 'es', 'de', 'it'])) {
            $lang = 'en';
        }

        App::setLocale($lang);
        Session::put('locale', $lang);

        return $next($request);
    }
}
