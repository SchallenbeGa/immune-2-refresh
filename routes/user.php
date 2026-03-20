<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 🧍‍♂️ Authenticated User Routes
|--------------------------------------------------------------------------
|
| These routes are for logged-in users (non-admin).
| Includes personalized feeds, settings, and user-related pages.
|
*/
Route::middleware('auth')->group(function () {

    // Personalized feeds
    Route::get('/your-feed', [HomeController::class, 'yourFeed'])->name('feed.your');

    // Settings (main UI version)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');

    // User favorites
    Route::get('/users/{user}/favorites', [UserController::class, 'favorites'])
        ->name('users.favorites');

    // Logout
    Route::post('/logout', [App\Http\Controllers\SignInController::class, 'logout'])
        ->name('logout');
});

/*
|--------------------------------------------------------------------------
| 🧭 Guest Routes with 'visit' Middleware
|--------------------------------------------------------------------------
|
| Routes that can be accessed by guests or during a visit session.
|
*/
Route::middleware('visit')->group(function () {
    Route::get('/sign-in', [App\Http\Controllers\SignInController::class, 'index'])
        ->middleware('guest')->name('login');

    Route::get('/sign-up', [App\Http\Controllers\SignUpController::class, 'index'])
        ->middleware('guest')->name('sign-up');

    // Public article viewing
    Route::get('/articles/{article}', [App\Http\Controllers\ArticleController::class, 'show'])
        ->name('article.show');
});
