<?php

use App\Http\Controllers\ArticleGenerationController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\ImageUploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::controller(EditorController::class)->group(function () {
        Route::get('/editor', 'create')->name('editor.create');
        Route::get('/editor/{article}', 'edit')->name('editor.edit');
    });

    Route::controller(ImageUploadController::class)->group(function () {
        Route::post('/upload-image', 'upload')->name('image.upload');
    });
    Route::controller(ArticleGenerationController::class)->group(function () {
        Route::post('/generate-article', 'generate');
    });
});
