<?php

use App\Http\Controllers\SitesController;
use App\Http\Controllers\WebsiteBuilderController;
use Illuminate\Support\Facades\Route;

// Website Management Routes (authenticated)
Route::middleware('auth')->prefix('websites')->name('websites.')->group(function () {
    // Redirect to builder
    Route::get('/{website}/edit', [SitesController::class, 'edit'])->name('edit');
});

// Website Builder Routes (authenticated)
// Website Builder Routes (authenticated)
// Moved to web.php
/*
Route::middleware('auth')->prefix('builder')->name('builder.')->group(function () {
    // Main builder editor
    Route::get('/{website}/edit', [WebsiteBuilderController::class, 'edit'])->name('edit');

    // Builder API endpoints
    Route::post('/{website}/pages', [WebsiteBuilderController::class, 'storePage'])->name('pages.store');
    Route::post('/{website}/save', [WebsiteBuilderController::class, 'save'])->name('save');
    Route::post('/{website}/publish', [WebsiteBuilderController::class, 'publish'])->name('publish');
    Route::get('/{website}/preview', [WebsiteBuilderController::class, 'preview'])->name('preview');
});
*/
