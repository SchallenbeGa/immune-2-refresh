<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CanvasAIController;
use App\Http\Controllers\Api\InternalAgentController;
use App\Http\Controllers\Api\ArticleController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Scene / Evolution API (Should be accessible by frontend)
Route::prefix('scene')->group(function () {
    Route::get('/agents', [\App\Http\Controllers\Api\SceneController::class, 'index'])->name('api.scene.agents');
    Route::get('/messages', [\App\Http\Controllers\Api\SceneController::class, 'getSceneMessages'])->name('api.scene.messages');
    Route::post('/evolution/tick', [\App\Http\Controllers\Api\SceneController::class, 'tick'])->name('api.scene.evolution.tick');
    Route::get('/experiment/stats', [\App\Http\Controllers\Api\SceneController::class, 'getExperimentStats'])->name('api.scene.experiment.stats');
    Route::patch('/agents/{agent}', [\App\Http\Controllers\Api\SceneController::class, 'updateAgent'])->name('api.scene.updateAgent');
    Route::post('/news', [\App\Http\Controllers\Api\SceneController::class, 'injectNews'])->name('api.scene.injectNews');
    Route::post('/agents/{agent}/interact', [\App\Http\Controllers\Api\SceneController::class, 'recordInteraction'])->name('api.scene.agents.interact');
    Route::get('/agents/{agent}/memory', [\App\Http\Controllers\Api\SceneController::class, 'getMemoryContext'])->name('api.scene.agents.memory');
    Route::post('/agents/{agent}/learn', [\App\Http\Controllers\Api\SceneController::class, 'learnFact'])->name('api.scene.agents.learn');
    Route::get('/relationships', [\App\Http\Controllers\Api\SceneController::class, 'getAllRelationships'])->name('api.scene.relationships');
    Route::get('/agents/{agent}/timeline', [\App\Http\Controllers\Api\SceneController::class, 'getTimeline'])->name('api.scene.agents.timeline');
    Route::get('/evolution/report', [\App\Http\Controllers\Api\SceneController::class, 'getEvolutionReport'])->name('api.scene.evolution.report');
});

// Public routes
Route::get('/canvas/generate', [CanvasAIController::class, 'generate'])->name('api.canvas.generate');
Route::get('/canvas/status/{id}', [CanvasAIController::class, 'status'])->name('api.canvas.status');
Route::post('/shopify/record', [\App\Http\Controllers\Api\SessionRecordingController::class, 'store'])->name('api.shopify.record');
Route::get('/shopify/config', [\App\Http\Controllers\Client\ClientSettingsController::class, 'getConfig'])->name('api.shopify.config');

// Agent / Worker Routes
Route::prefix('agent')->group(function () {
    Route::get('/tasks', [CanvasAIController::class, 'pendingTasks'])->name('api.agent.tasks');
    Route::post('/result', [CanvasAIController::class, 'submitResult'])->name('api.agent.result');

    // Queue Management
    Route::get('/queue/list', [CanvasAIController::class, 'listQueue'])->name('api.agent.queue.list');
    Route::post('/queue/clear', [CanvasAIController::class, 'clearQueue'])->name('api.agent.queue.clear');

    // Workflow Events
    Route::post('/workflow/run/create', [\App\Http\Controllers\WorkflowController::class, 'createRun'])->name('api.agent.workflow.create');
    Route::post('/workflow/run/{run}/event', [\App\Http\Controllers\WorkflowController::class, 'logEvent'])->name('api.agent.workflow.event');
});

// Requests Routes
Route::prefix('requests')->group(function () {
    Route::post('/internal', [CanvasAIController::class, 'internalRequest'])->name('api.requests.internal');
    Route::post('/{id}/response', [CanvasAIController::class, 'updateInternalResponse'])->name('api.requests.update');
    Route::post('/{id}/progress', [CanvasAIController::class, 'updateProgress'])->name('api.requests.progress');
});

// Internal Actions Route For Python Worker
Route::prefix('internal')->group(function () {
    Route::post('/artisan', [\App\Http\Controllers\Api\InternalArtisanController::class, 'execute'])->name('api.internal.artisan');
});

// Chat Workflow Route for Agent
Route::get('/chat/workflow/{id}', [\App\Http\Controllers\WorkflowController::class, 'showForAgent'])->name('api.chat.workflow.show');
Route::get('/chat/workflows', [\App\Http\Controllers\WorkflowController::class, 'listForChat'])->name('api.chat.workflows.list');

// Internal Agent State Updates (from evolution protocol)
Route::post('/agent/{id}/update', [InternalAgentController::class, 'updateState'])->name('api.agent.update');

// Telegram Webhook
Route::post('/telegram/webhook', [\App\Http\Controllers\Api\TelegramWebhookController::class, 'handle'])->name('api.telegram.webhook');

// Database Action Routes
Route::post('/db/{table}/{operation}', [\App\Http\Controllers\Api\DatabaseActionController::class, 'execute'])->name('api.db.action');

// Extension Routes (need web middleware for session cookie auth)
Route::prefix('extension')->middleware('web')->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\ExtensionController::class, 'getConfig'])->name('api.extension.config');
    Route::middleware('auth:web')->group(function () {
        Route::get('/auth', [\App\Http\Controllers\Api\ExtensionController::class, 'checkAuth'])->name('api.extension.auth');
        Route::post('/save', [\App\Http\Controllers\Api\ExtensionController::class, 'saveContent'])->name('api.extension.save');
        Route::post('/chat', [\App\Http\Controllers\Api\ExtensionController::class, 'chat'])->name('api.extension.chat');
        Route::get('/saved', [\App\Http\Controllers\Api\ExtensionController::class, 'listSaved'])->name('api.extension.saved');
        Route::delete('/saved/{id}', [\App\Http\Controllers\Api\ExtensionController::class, 'deleteSaved'])->name('api.extension.saved.delete');
        Route::post('/sync-chat', [\App\Http\Controllers\Api\ExtensionController::class, 'syncChat'])->name('api.extension.sync-chat');
    });
});

// Audio Chunk Upload Routes
Route::post('/upload-audio-chunk', [\App\Http\Controllers\AudioController::class, 'uploadChunk'])->name('api.audio.uploadChunk');
Route::post('/finalize-audio-chunks', [\App\Http\Controllers\AudioController::class, 'finalizeChunks'])->name('api.audio.finalizeChunks');

// Article API for internal use
Route::get('/articles/{id}', [ArticleController::class, 'show'])->name('api.articles.show');
Route::put('/articles/{id}/video-path', [ArticleController::class, 'updateVideoPath'])->name('api.articles.video-path');