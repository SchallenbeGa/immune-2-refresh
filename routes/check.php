<?php

use App\Http\Controllers\CheckController;

use Illuminate\Support\Facades\Route;

Route::get('check', [CheckController::class, 'index'])->name('check.index');
Route::get('check/create', [CheckController::class, 'create'])->name('check.create');
Route::get('/check/export', [CheckController::class, 'export'])->name('check.export');
Route::post('/check/import', [CheckController::class, 'import'])->name('check.import');
Route::post('check', [CheckController::class, 'store'])->name('check.store');
Route::get('check/{id}/edit', [CheckController::class, 'edit'])->name('check.edit');
Route::post('check/{id}', [CheckController::class, 'update'])->name('check.update');
Route::delete('check/{id}', [CheckController::class, 'destroy'])->name('check.destroy');
Route::get('check/{check}/results', [CheckController::class, 'results'])->name('check.results');
Route::post('/check/{check}/copy', [CheckController::class, 'copy'])->name('check.copy');

