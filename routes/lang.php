<?php

use Illuminate\Support\Facades\Route;

Route::get('/lang/{lang}', function ($lang) {
    $available = ['en', 'fr', 'es', 'de', 'it']; // supported languages
    if (! in_array($lang, $available)) {
        $lang = 'en';
    }

    session(['locale' => $lang]);
    app()->setLocale($lang);

    return redirect()->back(); // go back to the page you were on
})->name('change.lang');
