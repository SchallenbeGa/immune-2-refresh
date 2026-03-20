<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\Builder\BlockController;
use App\Http\Controllers\Builder\PageController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CommandHistoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HTMX\HTMXSignUpController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NavigationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\PaymentSettingsController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ProjectFeaturesController;
use App\Http\Controllers\PublicWebsiteController;
use App\Http\Controllers\SceneController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SignInController;
use App\Http\Controllers\SignUpController;
use App\Http\Controllers\SnapshotController;


use App\Http\Controllers\UserController;
use App\Http\Controllers\WebsiteBuilderController;
use App\Http\Controllers\WebsiteVersionController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

// --------------------------------------------------
// Include modular route files
// --------------------------------------------------
require __DIR__ . '/htmx.php';
require __DIR__ . '/lang.php';
require __DIR__ . '/sitemap.php';
require __DIR__ . '/chat.php';
require __DIR__ . '/site_settings.php';
require __DIR__ . '/check.php';

// --------------------------------------------------
// Public Routes (no auth required)
// --------------------------------------------------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tag-feed/{tag}', [HomeController::class, 'tags'])->name('tag-feed');



// Feeds
Route::prefix('feed')->name('feed.')->group(function () {
    Route::get('/global', [HomeController::class, 'index'])->name('global');

    // Shop
    Route::get('/shop', [ArticleController::class, 'shopIndex'])->name('shop.index');
    Route::get('/recipe', [HomeController::class, 'recipeFeed'])->name('recipe');
    Route::get('/tag/{tag}', [HomeController::class, 'tags'])->name('tag');
});

// Public Website Viewing Routes
Route::prefix('site')->name('public.site.')->group(function () {
    Route::get('/{id}', [PublicWebsiteController::class, 'index'])->name('home');
    Route::get('/{id}/{slug}', [PublicWebsiteController::class, 'show'])->name('page')->where('slug', '.*');

    // Public API for Custom Models (Dynamic Records)
    Route::get('/{id}/api/{modelSlug}', [\App\Http\Controllers\DynamicRecordController::class, 'index'])->name('api.model.index');
    Route::post('/{id}/api/{modelSlug}', [\App\Http\Controllers\DynamicRecordController::class, 'store'])->name('api.model.store');
    Route::get('/{id}/api/{modelSlug}/{entryId}', [\App\Http\Controllers\DynamicRecordController::class, 'show'])->name('api.model.show');

    // Public Checkout
    Route::post('/{website}/checkout', [\App\Http\Controllers\CheckoutController::class, 'checkout'])->name('public.checkout');
    Route::get('/{website}/checkout/success', [\App\Http\Controllers\CheckoutController::class, 'success'])->name('public.checkout.success');
    Route::get('/{website}/checkout/cancel', [\App\Http\Controllers\CheckoutController::class, 'cancel'])->name('public.checkout.cancel');
});

// Sites Dashboard (authenticated)
Route::middleware('auth')->prefix('sites')->name('sites.')->group(function () {
    Route::get('/', [\App\Http\Controllers\SitesController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\SitesController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\SitesController::class, 'store'])->name('store');
    Route::post('/{id}/duplicate', [\App\Http\Controllers\SitesController::class, 'duplicate'])->name('duplicate');
    Route::delete('/{id}', [\App\Http\Controllers\SitesController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/archive', [\App\Http\Controllers\SitesController::class, 'archive'])->name('archive');
    Route::post('/{id}/restore', [\App\Http\Controllers\SitesController::class, 'restore'])->name('restore');
    Route::get('/{id}/settings', [\App\Http\Controllers\SitesController::class, 'settings'])->name('settings');
    Route::put('/{id}/settings', [\App\Http\Controllers\SitesController::class, 'updateSettings'])->name('settings.update');

    // Database & Models Routes
    Route::get('/{site}/database', [\App\Http\Controllers\DatabaseController::class, 'index'])->name('database.index');
    Route::post('/{site}/database', [\App\Http\Controllers\DatabaseController::class, 'store'])->name('database.store');
    Route::get('/{site}/database/{model}', [\App\Http\Controllers\DatabaseController::class, 'show'])->name('database.show');
    Route::get('/{site}/database/{model}/fields', [\App\Http\Controllers\DatabaseController::class, 'storeField'])->name('database.fields.store');

    // Orders & Commerce (Feature Enforced)
    Route::middleware(['feature:commerce'])->group(function () {
        Route::get('{website}/orders', [OrdersController::class, 'index'])->name('orders.index');
        Route::get('{website}/orders/{order}', [OrdersController::class, 'show'])->name('orders.show');
        Route::post('{website}/orders/{order}/status', [OrdersController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::post('{website}/orders/{order}/refund', [OrdersController::class, 'refund'])->name('orders.refund');
        Route::get('{website}/analytics', [OrdersController::class, 'analytics'])->name('analytics');

        // Payment Settings
        Route::get('{website}/payment-settings', [PaymentSettingsController::class, 'index'])->name('payment-settings');
        Route::post('{website}/payment-settings/stripe', [PaymentSettingsController::class, 'updateStripe'])->name('payment-settings.stripe');
        Route::post('{website}/payment-settings/aliexpress', [PaymentSettingsController::class, 'updateAliExpress'])->name('payment-settings.aliexpress');
        // Dropshipping
        Route::get('{website}/dropshipping', [\App\Http\Controllers\DropshippingController::class, 'index'])->name('dropshipping.index');
        Route::get('{website}/dropshipping/search', [\App\Http\Controllers\DropshippingController::class, 'search'])->name('dropshipping.search');
        Route::post('{website}/dropshipping/import', [\App\Http\Controllers\DropshippingController::class, 'import'])->name('dropshipping.import');
    });
});

// Builder Routes
Route::middleware(['auth'])->prefix('builder')->name('builder.')->group(function () {
    // ======================
    // MAIN BUILDER VIEWS
    // ======================
    Route::get('/{website}/edit', [WebsiteBuilderController::class, 'edit'])->name('edit');
    Route::get('/{website}/canvas', [WebsiteBuilderController::class, 'canvas'])->name('canvas');
    Route::get('/{id}/flow', [WebsiteBuilderController::class, 'flow'])->name('flow');
    Route::get('/{website}/preview', [WebsiteBuilderController::class, 'preview'])->name('preview');

    // Save/Publish/History
    Route::post('/{website}/save', [WebsiteBuilderController::class, 'save'])->name('save');
    Route::post('/{website}/publish', [WebsiteBuilderController::class, 'publish'])->name('publish');
    Route::post('/{website}/undo', [WebsiteBuilderController::class, 'undo'])->name('undo');
    Route::post('/{website}/redo', [WebsiteBuilderController::class, 'redo'])->name('redo');
    Route::post('/{website}/export-code', [WebsiteBuilderController::class, 'exportLaravel'])->name('export.code');

    // ======================
    // PAGE ROUTES (PageController)
    // ======================
    Route::post('/{website}/pages', [PageController::class, 'store'])->name('pages.store');
    Route::put('/{website}/pages/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/{website}/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
    Route::post('/{website}/pages/{page}/homepage', [PageController::class, 'setHomepage'])->name('pages.homepage');
    Route::post('/{website}/pages/{page}/duplicate', [PageController::class, 'duplicate'])->name('pages.duplicate');
    Route::post('/{id}/flow/page/{pageId}/position', [PageController::class, 'updatePosition'])->name('flow.page.position');

    // ======================
    // BLOCK ROUTES (BlockController)
    // ======================
    Route::post('/{website}/block/add', [BlockController::class, 'store'])->name('block.add');
    Route::post('/{website}/block/move', [BlockController::class, 'move'])->name('block.move');
    Route::get('/{website}/block/{blockId}/settings', [BlockController::class, 'settings'])->name('block.settings');
    Route::post('/{website}/block/{blockId}/update', [BlockController::class, 'update'])->name('block.update');
    Route::post('/{website}/block/{blockId}/delete', [BlockController::class, 'destroy'])->name('block.delete');
    Route::delete('/{website}/block/{blockId}', [BlockController::class, 'destroy'])->name('block.destroy');

    // Block Types API (for sidebar)
    Route::get('/api/block-types', [BlockController::class, 'types'])->name('block.types');

    // Website Versions
    Route::get('/{website}/versions', [WebsiteVersionController::class, 'index'])->name('versions.index');
    Route::post('/{website}/versions', [WebsiteVersionController::class, 'store'])->name('versions.store');
    Route::post('/{website}/versions/{version}/restore', [WebsiteVersionController::class, 'restore'])->name('versions.restore');

    // Visual Database System
    Route::get('/{website}/database', [\App\Http\Controllers\DatabaseController::class, 'index'])->name('database.index');
    Route::post('/{website}/database', [\App\Http\Controllers\DatabaseController::class, 'store'])->name('database.store');
    Route::get('/{website}/database/{model}/schema', [\App\Http\Controllers\DatabaseController::class, 'edit'])->name('database.edit');
    Route::put('/{website}/database/{model}/schema', [\App\Http\Controllers\DatabaseController::class, 'update'])->name('database.update');
    Route::get('/{website}/database/{model}/entries', [\App\Http\Controllers\DatabaseController::class, 'entries'])->name('database.entries');
    Route::get('/{website}/database/{model}/entries/create', [\App\Http\Controllers\DatabaseController::class, 'createEntry'])->name('database.entries.create');
    Route::get('/{website}/database/{model}/entries/{entry}/edit', [\App\Http\Controllers\DatabaseController::class, 'editEntry'])->name('database.entries.edit');
    Route::post('/{website}/database/{model}/entries', [\App\Http\Controllers\DatabaseController::class, 'storeEntry'])->name('database.entries.store');

    // Workflows (Attached to Website)
    Route::get('/{website}/workflows', [\App\Http\Controllers\WorkflowController::class, 'index'])->name('workflows.index');
    Route::post('/{website}/workflows', [\App\Http\Controllers\WorkflowController::class, 'store'])->name('workflows.store');
    Route::get('/{website}/workflows/{workflow}', [\App\Http\Controllers\WorkflowController::class, 'editor'])->name('workflows.editor');
    Route::post('/{website}/workflows/{workflow}', [\App\Http\Controllers\WorkflowController::class, 'update'])->name('workflows.update');
    Route::post('/{website}/workflows/{workflow}/execution/{requestId}/stop', [\App\Http\Controllers\WorkflowController::class, 'stopExecution'])->name('workflows.execution.stop');

    // Agent Builder
    // Platform specific routes (MUST be before {website} wildcard)
    Route::get('/agents/builder/platform', [\App\Http\Controllers\AgentBuilderController::class, 'platformIndex'])->name('agent.builder.platform');
    Route::post('/agents/builder/platform/save', [\App\Http\Controllers\AgentBuilderController::class, 'platformSave'])->name('agent.builder.platform.save');
    Route::post('/agents/builder/platform/run', [\App\Http\Controllers\AgentBuilderController::class, 'platformRun'])->name('agent.builder.platform.run');

    Route::get('/agents/builder/{website}', [\App\Http\Controllers\AgentBuilderController::class, 'index'])->name('agent.builder');
    Route::post('/agents/builder/{website}/save', [\App\Http\Controllers\AgentBuilderController::class, 'save'])->name('agent.builder.save');
    Route::post('/agents/builder/{website}/run', [\App\Http\Controllers\AgentBuilderController::class, 'run'])->name('agent.builder.run');
    Route::get('/agents/builder/{website}/execution/{requestId}/status', [\App\Http\Controllers\AgentBuilderController::class, 'executionStatus'])->name('agent.execution.status');

    // Platform execution status
    Route::get('/agents/builder/platform/execution/{requestId}/status', [\App\Http\Controllers\AgentBuilderController::class, 'platformExecutionStatus'])->name('agent.platform.execution.status');
});

// Payment Routes (Stripe Integration)
Route::middleware(['auth'])->group(function () {
    Route::post('/websites/{website}/checkout', [\App\Http\Controllers\PaymentController::class, 'checkout'])->name('checkout');
    Route::get('/payment/{order}/success', [\App\Http\Controllers\PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/{order}/cancel', [\App\Http\Controllers\PaymentController::class, 'cancel'])->name('payment.cancel');
});

// Stripe Webhook (no auth, verified by signature)
Route::post('/stripe/webhook', [\App\Http\Controllers\PaymentController::class, 'webhook']);

// Guest routes
Route::middleware('visit')->group(function () {
    // Sign In/Up requiring Auth Feature
    Route::middleware(['feature:auth'])->group(function () {
        Route::get('/sign-in', [SignInController::class, 'index'])->middleware('guest')->name('login');
        Route::get('/sign-up', [SignUpController::class, 'index'])->middleware('guest')->name('signup');
        Route::post('/sign-in', [SignInController::class, 'signIn'])->middleware('guest');
    });

    Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('article.show');
    Route::post('/articles/{article}/audio/generate', [\App\Http\Controllers\ArticleAudioController::class, 'generate'])->name('article.audio.generate');
    Route::get('/articles/{article}/audio/status/{reqId}', [\App\Http\Controllers\ArticleAudioController::class, 'status'])->name('article.audio.status');
    Route::post('/articles/{article}/video/generate', [\App\Http\Controllers\ArticleVideoController::class, 'generate'])->name('article.video.generate');
    Route::get('/articles/{article}/video/status/{reqId}', [\App\Http\Controllers\ArticleVideoController::class, 'status'])->name('article.video.status');
});

// Flashcards (Guest accessible)
Route::middleware('visit')->group(function () {
    Route::get('/flashcards', [\App\Http\Controllers\FlashcardController::class, 'index'])->name('flashcards.index');
    Route::get('/writing-game', [\App\Http\Controllers\FlashcardController::class, 'writingGame'])->name('writing-game.index');
    Route::post('/writing-game/tts', [\App\Http\Controllers\FlashcardController::class, 'generateTTS'])->name('writing-game.tts');
    Route::get('/writing-game/tts/status/{requestId}', [\App\Http\Controllers\FlashcardController::class, 'statusTTS'])->name('writing-game.tts.status');
    Route::get('/flashcards/download', [\App\Http\Controllers\Api\FlashcardController::class, 'download'])->name('flashcards.download');
    Route::get('/api/flashcards/words', [\App\Http\Controllers\FlashcardController::class, 'getWords'])->name('flashcards.words');
});

// HTMX verification notice
// HTMX email verification
Route::get('/htmx/verify-email', [HTMXSignUpController::class, 'verifyEmailNotice'])->name('htmx.verify-email');
Route::post('/htmx/verification/send', [HTMXSignUpController::class, 'resendVerification'])->name('htmx.verification.send');
Route::get('/htmx/verification/status', [HTMXSignUpController::class, 'verificationStatus'])->name('htmx.verification.status');

// Laravel email verification routes
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    // Redirect to home or dashboard after verification
    return redirect()->route('home');
})->middleware(['auth', 'signed'])->name('verification.verify');

// Misc public POSTs
Route::post('/record', [HomeController::class, 'record_session'])->name('record');

// --------------------------------------------------
// Authenticated User Routes
// --------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::post('/wysiwyg/render', [EditorController::class, 'renderBlock'])->name('editor.render');
    Route::post('/wysiwyg/save', [EditorController::class, 'save'])->name('editor.save');
    Route::post('/wysiwyg/update-meta', [EditorController::class, 'updateMeta'])->name('editor.updateMeta');
    Route::post('/wysiwyg/upload', [\App\Http\Controllers\MediaController::class, 'upload'])->name('editor.upload');
    Route::post('/wysiwyg/parse-html', [EditorController::class, 'parseHtml'])->name('editor.parse-html');
    Route::post('/wysiwyg/render-full', [EditorController::class, 'renderFull'])->name('editor.render-full');
});

// Video Editor Routes
Route::middleware('auth')->prefix('video-editor')->name('video-editor.')->group(function () {
    Route::get('/', [\App\Http\Controllers\VideoEditorController::class, 'index'])->name('list'); // Index page
    Route::get('/create/new', [\App\Http\Controllers\VideoEditorController::class, 'create'])->name('create'); // Create new

    Route::get('/{sessionId}', [\App\Http\Controllers\VideoEditorController::class, 'editor'])->name('editor');

    Route::get('/project/{sessionId}', [\App\Http\Controllers\VideoEditorController::class, 'loadProject'])->name('load');
    Route::post('/project/{sessionId}', [\App\Http\Controllers\VideoEditorController::class, 'saveProject'])->name('save');
    Route::post('/render/{sessionId}', [\App\Http\Controllers\VideoEditorController::class, 'renderProject'])->name('render');
    Route::get('/render/status/{requestId}', [\App\Http\Controllers\VideoEditorController::class, 'statusRender'])->name('render.status');
    Route::post('/tts/generate', [\App\Http\Controllers\VideoEditorController::class, 'generateTTS'])->name('tts.gen');
    Route::get('/tts/status/{requestId}', [\App\Http\Controllers\VideoEditorController::class, 'statusTTS'])->name('tts.status');
    Route::post('/clip/regenerate', [\App\Http\Controllers\VideoEditorController::class, 'regenerateClip'])->name('clip.gen');
    Route::get('/clip/status/{requestId}', [\App\Http\Controllers\VideoEditorController::class, 'statusClip'])->name('clip.status');
});

Route::middleware('auth')->group(function () {
    Route::get('/your-feed', [HomeController::class, 'yourFeed'])->name('feed.your');

    // Standalone Workflows
    Route::get('/workflows', [\App\Http\Controllers\StandaloneWorkflowController::class, 'index'])->name('workflows.standalone.index');
    Route::post('/workflows', [\App\Http\Controllers\StandaloneWorkflowController::class, 'store'])->name('workflows.standalone.store');
    Route::get('/workflows/{workflow}', [\App\Http\Controllers\StandaloneWorkflowController::class, 'editor'])->name('workflows.editor');
    Route::post('/workflows/{workflow}', [\App\Http\Controllers\StandaloneWorkflowController::class, 'update'])->name('workflows.standalone.update');
    Route::post('/workflows/{workflow}/run', [\App\Http\Controllers\StandaloneWorkflowController::class, 'run'])->name('workflows.standalone.run'); // NEW
    Route::get('/workflows/{workflow}/execution/{requestId}/status', [\App\Http\Controllers\StandaloneWorkflowController::class, 'executionStatus'])->name('workflows.standalone.execution.status'); // NEW
    Route::post('/workflows/{workflow}/execution/{requestId}/stop', [\App\Http\Controllers\StandaloneWorkflowController::class, 'stopExecution'])->name('workflows.standalone.execution.stop'); // NEW
    Route::delete('/workflows/{workflow}', [\App\Http\Controllers\StandaloneWorkflowController::class, 'destroy'])->name('workflows.standalone.destroy');
    Route::patch('/workflows/{workflow}/toggle', [\App\Http\Controllers\StandaloneWorkflowController::class, 'toggleActive'])->name('workflows.standalone.toggle');

    // Static Export (accessible to all auth users)
    Route::post('/export-site', [AdminController::class, 'exportSite'])->name('static.export');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/logout', [SignInController::class, 'logout'])->name('logout');

    // User favorites
    Route::get('/users/{user}/favorites', [UserController::class, 'favorites'])->name('user.favorites');

    // Word Game
    Route::prefix('game')->name('game.')->group(function () {
        Route::get('/level', [\App\Http\Controllers\GameController::class, 'getLevel'])->name('level');
        Route::post('/validate', [\App\Http\Controllers\GameController::class, 'validateWord'])->name('validate');
        Route::get('/leaderboard', [\App\Http\Controllers\GameController::class, 'leaderboard'])->name('leaderboard');
    });
    // WYSIWYG Editor Routes
    // WYSIWYG Editor Routes (Moved to public for guest builder)
    Route::get('/editor/easy', [EditorController::class, 'createEasy'])->name('editor.easy');
    Route::get('/editor/easy/{article}', [EditorController::class, 'editEasy'])->name('editor.easy.edit');

    Route::get('/administration', [AdminController::class, 'index_c'])->name('admin.index');
    Route::get('/administration/stats/{model}', [AdminController::class, 'modelStats'])
        ->name('admin.modelStats');
    Route::get('/admin_stat', [AdminController::class, 'index_stat'])->name('admin.stat');

    // Project Features (Accessible to Builders)
    Route::get('/features', [ProjectFeaturesController::class, 'index'])->name('features.index');
    Route::post('/features', [ProjectFeaturesController::class, 'update'])->name('features.update');

    // Notification Settings (ntfy)
    Route::get('/notifications', [NotificationSettingsController::class, 'index'])->name('notifications.index');
    Route::post('/notifications', [NotificationSettingsController::class, 'update'])->name('notifications.update');

    // --- Site Management Tools (Moved from Admin) ---

    // Navigation (Menu Builder)
    Route::get('{website}/menus', [NavigationController::class, 'index'])->name('menus.index');
    Route::post('{website}/menus', [NavigationController::class, 'store'])->name('menus.store');
    Route::put('{website}/menus/{item}', [NavigationController::class, 'update'])->name('menus.update');
    Route::delete('{website}/menus/{item}', [NavigationController::class, 'destroy'])->name('menus.destroy');
    Route::post('/menus/reorder', [NavigationController::class, 'reorder'])->name('menus.reorder');

    // Appearance (Theme Customizer)
    Route::get('/appearance', [AppearanceController::class, 'index'])->name('appearance.index');
    Route::post('/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

    // WYSIWYG Editor Routes (render block)

    // Snapshots (Versions)
    Route::post('/snapshots', [SnapshotController::class, 'store'])->name('snapshots.store');
    Route::get('/snapshots/{filename}', [SnapshotController::class, 'download'])->name('snapshots.download');
    Route::delete('/snapshots/{filename}', [SnapshotController::class, 'destroy'])->name('snapshots.destroy');

    // Global SEO
    Route::get('/seo', [SeoController::class, 'index'])->name('seo.index');
    Route::post('/seo', [SeoController::class, 'update'])->name('seo.update');

    // Media Manager
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');

    // 3D Scene
    Route::get('/scene', [SceneController::class, 'index'])->name('scene.index');
    Route::get('/scene/evolution', [SceneController::class, 'evolution'])->name('scene.evolution');
    Route::post('/scene/input', [SceneController::class, 'sendInput'])->name('scene.input');
    Route::get('/scene/poll', [SceneController::class, 'poll'])->name('scene.poll');
});

// --------------------------------------------------
// Internal Recorder Routes (Token Protected)
// --------------------------------------------------
Route::middleware(['throttle:1000,1'])->group(function () {
    Route::get('/internal/recorder/replay/{sessionId}', [\App\Http\Controllers\VisitController::class, 'showPublic'])->name('internal.recorder.replay');
    Route::get('/internal/recorder/proxy', [\App\Http\Controllers\VisitController::class, 'proxyPublic'])->name('internal.recorder.proxy');
});

// --------------------------------------------------
// Admin & Role-Based Routes
// --------------------------------------------------
Route::middleware('role:3')->prefix('admin')->name('admin.')->group(function () {

    // Dashboard & Stats
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/visits/json', [DashboardController::class, 'getVisits'])->name('visits.json');
    Route::get('/visits/proxy', [\App\Http\Controllers\VisitController::class, 'proxy'])->name('visits.proxy');
    Route::get('/visits/replay/{sessionId}', [\App\Http\Controllers\VisitController::class, 'show'])->name('visits.replay');
    Route::get('/visits/video/{sessionId}', [\App\Http\Controllers\VisitController::class, 'exportVideo'])->name('sessions.video'); // NEW
    Route::post('/visits/replay/bulk', [\App\Http\Controllers\VisitController::class, 'bulkDestroy'])->name('visits.replay.bulk');
    Route::delete('/visits/replay/{id}', [\App\Http\Controllers\VisitController::class, 'destroySession'])->name('session.destroy');
    Route::get('/command-history', [CommandHistoryController::class, 'index'])->name('command.history.index');
    Route::get('/commands/json', [CommandHistoryController::class, 'getCommands'])->name('commands.json');

    // Storage Management
    Route::get('/storage/download', [AdminController::class, 'downloadFile'])->name('storage.download');
    Route::delete('/storage/delete', [AdminController::class, 'deleteFile'])->name('storage.delete');

    // Admin Utilities
    Route::post('/utilities/import-translations', [\App\Http\Controllers\Admin\AdminUtilityController::class, 'importTranslations'])->name('utilities.import-translations');
    Route::post('/utilities/generate-word-grids', [\App\Http\Controllers\Admin\AdminUtilityController::class, 'generateWordGrids'])->name('utilities.generate-word-grids');

    // Dynamic Utility Workflows
    Route::post('/utilities/run/{workflow}', [\App\Http\Controllers\Admin\AdminWorkflowUtilityController::class, 'run'])->name('utilities.run');
    Route::put('/utilities/{workflow}', [\App\Http\Controllers\Admin\AdminWorkflowUtilityController::class, 'update'])->name('utilities.update');

    // Progress Routes
    Route::get('/import-progress/{jobId}', [AdminController::class, 'importProgress'])->name('import-progress');

    Route::post('/api/upload-audio', [AudioController::class, 'store'])->name('audio.upload');

    // Git update
    Route::post('/git/pull-update', [CommandHistoryController::class, 'pullUpdate'])->name('git.pull.update');

    // Analysis
    Route::get('/structure', [ChatController::class, 'showStructure'])->name('analysis.structure');
    Route::get('/analyse/{date}', [ChatController::class, 'showByDate'])->name('analysis.byDate');
    Route::get('/analyses/{file}', [ChatController::class, 'showAnalyses'])->name('analysis.file');

    // Build / Builder
    Route::get('/build', [HomeController::class, 'index_builder'])->name('build.index');

    // Symbol & Order Resources
    Route::resources([
        'order' => OrderController::class,
    ]);

    // CodeTok (Code Review)
    Route::prefix('code-review')->name('code-review.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CodeReviewController::class, 'index'])->name('index');
        Route::get('/fetch', [\App\Http\Controllers\Admin\CodeReviewController::class, 'fetch'])->name('fetch');
        Route::get('/list', [\App\Http\Controllers\Admin\CodeReviewController::class, 'list'])->name('list');
        Route::post('/review', [\App\Http\Controllers\Admin\CodeReviewController::class, 'store'])->name('store');
    });

    // SEO Article Stock Manager
    Route::prefix('seo-manager')->name('seo-manager.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SeoManagerController::class, 'index'])->name('index');
        Route::get('/keywords', [\App\Http\Controllers\SeoManagerController::class, 'keywords'])->name('keywords');
        Route::post('/keywords', [\App\Http\Controllers\SeoManagerController::class, 'storeKeyword'])->name('keywords.store');
        Route::post('/audit/{article}', [\App\Http\Controllers\SeoManagerController::class, 'audit'])->name('audit');
        Route::post('/generate-ideas', [\App\Http\Controllers\SeoManagerController::class, 'generateIdeas'])->name('ideas');
        Route::post('/run-automation', [\App\Http\Controllers\SeoManagerController::class, 'runAutomation'])->name('run-automation');
        Route::post('/stop-automation', [\App\Http\Controllers\SeoManagerController::class, 'stopAutomation'])->name('stop-automation');
        Route::post('/audit/{id}', [\App\Http\Controllers\SeoManagerController::class, 'auditArticle'])->name('audit-article');
        Route::get('/logs', [\App\Http\Controllers\SeoManagerController::class, 'logs'])->name('logs');
    });

    // Article Wizard & Management (Blog Feature)
    Route::middleware(['feature:blog'])->group(function () {
        Route::get('/articles/write', [AdminController::class, 'writeArticle'])->name('article.write');
        Route::post('/articles/write', [AdminController::class, 'storeArticle'])->name('article.store');
        Route::get('/articles/{id}/edit', [AdminController::class, 'editArticle'])->name('article.edit');
        Route::put('/articles/{id}', [AdminController::class, 'updateArticle'])->name('article.update');
    });

    // Pages & Products bulk delete
    Route::post('/pages/bulk-destroy', [AdminController::class, 'bulkDestroyPages'])->name('pages.bulk-destroy');
    Route::post('/products/bulk-destroy', [AdminController::class, 'bulkDestroyProducts'])->name('products.bulk-destroy');

    // Admin CRUD for models
    Route::post('{model}/bulk-destroy', [AdminController::class, 'bulkDestroy'])->name('bulk-destroy');
    Route::get('{model}/export', [AdminController::class, 'export'])->name('export');
    Route::get('{model}', [AdminController::class, 'list'])->name('list');
    Route::get('{model}/create', [AdminController::class, 'create'])->name('create');
    Route::post('{model}', [AdminController::class, 'store'])->name('store');
    Route::get('{model}/{id}/edit', [AdminController::class, 'edit'])->name('edit');
    Route::put('{model}/{id}', [AdminController::class, 'update'])->name('update');
    Route::delete('{model}/{id}', [AdminController::class, 'destroy'])->name('destroy');
    Route::get('/stats/{model}', [AdminController::class, 'modelStats'])->name('stats');

});

// --------------------------------------------------
// Shopify Embedded App Route (Auto-login)
// --------------------------------------------------
Route::get('/app', [\App\Http\Controllers\Shopify\ShopifyAppController::class, 'index'])
    ->name('shopify.app');

// --------------------------------------------------
// Client Dashboard Routes (Shopify-authenticated only)
// --------------------------------------------------
Route::prefix('client')->name('client.')->middleware('client.auth')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Client\ClientDashboardController::class, 'index'])
        ->name('dashboard');
    Route::get('/replay/{sessionId}', [\App\Http\Controllers\Client\ClientDashboardController::class, 'show'])
        ->name('replay');
    Route::get('/proxy', [\App\Http\Controllers\Client\ClientDashboardController::class, 'proxy'])
        ->name('proxy');
    Route::get('/settings', [\App\Http\Controllers\Client\ClientSettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [\App\Http\Controllers\Client\ClientSettingsController::class, 'update'])->name('settings.update');
});

// --------------------------------------------------
// Local Test Route for Session Replay
// --------------------------------------------------
if (app()->environment('local')) {
    Route::get('/test/replay/{sessionId}', function ($sessionId) {
        $recording = \App\Domains\Platform\Models\SessionRecording::where('session_id', $sessionId)->firstOrFail();

        // Mock Client if needed, or find existing
        $client = \App\Models\Client::where('shop_domain', $recording->shop_domain)->first();
        if (!$client) {
            $client = new \App\Models\Client([
                'shop_domain' => 'test-shop.local',
                'name' => 'Test Shop (Mock)'
            ]);
        }

        // Aggregate events from chunks if main events are empty
        $events = $recording->events ?? [];
        if (empty($events)) {
            $chunks = $recording->chunks()->orderBy('chunk_index')->get();
            foreach ($chunks as $chunk) {
                if ($chunk->events && is_array($chunk->events)) {
                    $events = array_merge($events, $chunk->events);
                }
            }
        }

        // Pass as $eventsJson to match view expectation
        $eventsJson = json_encode($events, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        return view('client.replay', compact('recording', 'client', 'eventsJson'));
    });
}

// Catch-All for Custom Pages (MUST BE LAST)
Route::get('/{slug}', [ArticleController::class, 'showPage'])->name('page.show');

Route::get('/debug/ai-check', function () {
    return [
        'last_ai_request' => \App\Domains\Intelligence\Models\AiRequest::latest()->first(),
        'last_review' => \App\Domains\Dev\Models\CodeReview::latest()->first(),
    ];
});

Route::get('/auto-login', function () {
    $user = \App\Models\User::first();
    Auth::login($user);
    return redirect('/workflows');
});
