<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\HTMX\HTMXArticleController;
use App\Http\Controllers\HTMX\HTMXEditorController;
use App\Http\Controllers\HTMX\HTMXHomeController;
use App\Http\Controllers\HTMX\HTMXSettingsController;
use App\Http\Controllers\HTMX\HTMXSignInController;
use App\Http\Controllers\HTMX\HTMXSignUpController;
use App\Http\Controllers\HTMX\HTMXUserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SessionRecordingController;

Route::get('/auth/{provider}', [HTMXSignInController::class, 'redirectToProvider']);
Route::get('/auth/{provider}/callback', [HTMXSignInController::class, 'handleProviderCallback']);
Route::get('/sessions/{id}/video', [SessionRecordingController::class, 'generateVideo'])->name('admin.sessions.video');
Route::get('/htmx/administration', [AdminController::class, 'index'])->name('htmx.admin.index');
Route::prefix('htmx')->group(function () {

    Route::controller(HTMXHomeController::class)->group(function () {
        Route::get('/home', 'index');
        Route::get('/home/feed-navigation', 'feedNavigation');
        Route::get('/home/global-feed', 'globalFeed');
        Route::get('/home/global-product-feed', 'globalProduct');
        Route::get('/home/light-feed', 'lightFeed');
        Route::get('/home/recipe-article/{article}', 'articlePreview');

        Route::get('/home/recipe-feed', 'recipeFeed');
        Route::get('/home/your-feed', 'yourFeed');
        Route::get('/home/tag-list', 'tagList');
        Route::get('/home/tag-feed/{tag}', 'tagFeed');
        Route::get('/home/trade-feed', 'tradeFeed');
        Route::get('/popular-tags', 'popularTags');
        Route::post('/home/articles/{article}/favorite', 'favorite');
    });
    Route::controller(HTMXArticleController::class)->group(function () {
        Route::get('/articles/{article}', 'show');
        Route::post('/articles/{article}/favorite', 'favorite');
        Route::post('/articles/follow-user/{user}', 'follow');
        Route::get('/articles/{article}/comments', 'comments');
        Route::post('/articles/{article}/comments', 'postComment');
        Route::delete('/articles/{article}', 'delete');
    });

    Route::post('article/{id}/restore', [HTMXEditorController::class, 'restoreArticle'])->name('article.restore');
    Route::delete('article/{id}/force-delete', [HTMXEditorController::class, 'forceDeleteArticle'])->name('article.forceDelete');

    Route::post('notebook/reorder', [HTMXEditorController::class, 'reorderNotebook']);
    Route::post('section/reorder', [HTMXEditorController::class, 'reorderSection']);
    Route::post('article/reorder', [HTMXEditorController::class, 'reorderArticle']);

    // Editor
    Route::controller(HTMXEditorController::class)->group(function () {
        Route::get('/editor', 'create');
        Route::get('/editor/easy', 'createEasy');
        Route::post('/editor/create', 'store');
        Route::get('/editor/{article}', 'edit');
        Route::get('/editor/easy/{article}', 'editEasy');
        Route::post('/editor/edit/{article}', 'update');
    });
    Route::get('sidebar', [HTMXEditorController::class, 'sidebar'])->name('htmx.sidebar');

    Route::post('notebook/create', [HTMXEditorController::class, 'createNotebook'])->name('htmx.notebook.create');
    Route::post('section/create', [HTMXEditorController::class, 'createSection'])->name('htmx.section.create');
    Route::post('article/create', [HTMXEditorController::class, 'createArticle'])->name('htmx.article.create');

    Route::match(['get', 'post'], 'conversation/{conversation}/rename', [ChatController::class, 'renameConversation'])->name('htmx.conversation.rename');
    Route::match(['get', 'post'], 'notebook/{notebook}/rename', [HTMXEditorController::class, 'renameNotebook'])->name('htmx.notebook.rename');
    Route::match(['get', 'post'], 'section/{section}/rename', [HTMXEditorController::class, 'renameSection'])->name('htmx.section.rename');
    Route::match(['get', 'post'], 'article/{article}/rename', [HTMXEditorController::class, 'renameArticle'])->name('htmx.article.rename');

    Route::delete('notebook/{notebook}', [HTMXEditorController::class, 'deleteNotebook'])->name('htmx.notebook.delete');

    Route::delete('section/{section}', [HTMXEditorController::class, 'deleteSection'])->name('htmx.section.delete');

    Route::delete('article/{article}', [HTMXEditorController::class, 'deleteArticle'])->name('htmx.article.delete');
    // Users
    Route::post('/editor', [ChatMessageController::class, 'store'])->name('chat.messages.store');

    // Auth
    Route::controller(HTMXSignInController::class)->group(function () {
        Route::get('/sign-in', 'index');
        Route::post('/sign-in', 'signIn');
    });
    Route::controller(HTMXSignUpController::class)->group(function () {
        Route::get('/sign-up', 'index');
        Route::post('/sign-up', 'signUp');
    });

    // Settings
    Route::controller(HTMXSettingsController::class)->group(function () {
        Route::get('/settings', 'index');
        Route::post('/settings', 'update');
    });
    // Users
    Route::controller(HTMXUserController::class)->group(function () {
        Route::get('/users/{user}', 'show');
        Route::get('/users/{user}/articles', 'articles');
        Route::get('/users/{user}/favorites', 'favoriteArticles');
        Route::post('/users/{user}/follow', 'follow');
        Route::post('/users/articles/{article}/favorite', 'favorite');
    });

    // Shake Log — error reporting from chat widget
    Route::post('/shake-log', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'error_message' => 'required|string|max:1000',
            'page_url' => 'required|string|max:512',
            'source' => 'nullable|string|max:32',
            'context' => 'nullable|json',
        ]);

        \App\Domains\Platform\Models\ShakeLog::create([
            'user_id' => auth()->id(),
            'page_url' => $request->input('page_url'),
            'error_message' => $request->input('error_message'),
            'error_context' => json_decode($request->input('context', '{}'), true),
            'source' => $request->input('source', 'chat_widget'),
        ]);

        return response('<span class="gcw-reported">✅ Reported — thanks!</span>', 200);
    })->middleware('auth')->name('htmx.shake-log');
});
