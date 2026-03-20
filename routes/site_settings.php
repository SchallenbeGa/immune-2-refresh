<?php

use App\Http\Controllers\SiteSettingController;
use Illuminate\Support\Facades\Route;

Route::get('site-settings', [SiteSettingController::class, 'index'])->name('site-settings.index');
Route::get('site-texts', [SiteSettingController::class, 'index_translation'])->name('site-texts.index');
Route::get('site-settings/create', [SiteSettingController::class, 'create'])->name('site-settings.create');
Route::get('/site-settings/export', [SiteSettingController::class, 'export'])->name('site-settings.export');
Route::post('/site-settings/import', [SiteSettingController::class, 'import'])->name('site-settings.import');
Route::get('/site-texts/export', [SiteSettingController::class, 'exportTranslations'])->name('site-texts.export-translations');
Route::post('/site-texts/import', [SiteSettingController::class, 'importTranslations'])->name('site-texts.import-translations');
Route::post('site-settings', [SiteSettingController::class, 'store'])->name('site-settings.store');
Route::get('site-settings/{id}/edit', [SiteSettingController::class, 'edit'])->name('site-settings.edit');
Route::post('site-settings/{id}', [SiteSettingController::class, 'update'])->name('site-settings.update');
Route::delete('site-settings/{id}', [SiteSettingController::class, 'destroy'])->name('site-settings.destroy');
Route::get('site-settings/diff/{id}', [SiteSettingController::class, 'diff'])->name('site-settings.diff');
Route::put('/site-settings/{key}/update-multi', [SiteSettingController::class, 'updateMulti'])->name('site-settings.update.multi');
Route::post('site-settings/section/create', [SiteSettingController::class, 'createSection'])->name('site-settings.section.create');
Route::post('site-settings/section/rename', [SiteSettingController::class, 'renameSection'])->name('site-settings.section.rename');
Route::post('site-settings/{id}/ajax-update', [SiteSettingController::class, 'ajaxUpdate'])->name('site-settings.ajax-update');
Route::post('site-settings/publish/{versionId}', [SiteSettingController::class, 'publish'])->name('site-settings.publish');
Route::get('site-settings/{id}/versions', [SiteSettingController::class, 'versions'])->name('site-settings.versions');
Route::post('site-settings/{id}/revert/{versionId}', [SiteSettingController::class, 'revert'])->name('site-settings.revert');
