<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat', [ConversationController::class, 'create'])->name('conversations.store');
    Route::post('/chat/popup/new', [ConversationController::class, 'createForPopup'])->name('conversations.popup.store');
    Route::get('/requests/{conversationId}/popup-feed', [ConversationController::class, 'popupFeed'])->name('conversations.popup.feed');
    Route::post('/chat/{conversationId}/requests', [ConversationController::class, 'addRequestToConversation']);
    Route::delete('/chat/{conversationId}', [ConversationController::class, 'destroy'])->name('conversations.delete');
    Route::get('/chat/feed', [ConversationController::class, 'lfeed'])->name('conversations.feed');
    Route::get('/chat/editor/feed', [ConversationController::class, 'lfeed_editor'])->name('conversations.feed_editor');
    Route::get('/requests/{conversationId}/feed', [ConversationController::class, 'feed']);
    Route::get('/requests/code/{requestId}', [ChatController::class, 'getCode']);
    Route::get('/requests/feed', [ChatController::class, 'globalFeed']);
    Route::get('/request', [ChatMessageController::class, 'index'])->name('chat.messages.index');
    Route::get('/request/{id}', [ChatController::class, 'retrieve'])->name('chat.messages.show');
    Route::post('/requests/empty', [ChatMessageController::class, 'empty'])->name('chat.messages.clear');
    Route::get('/requests/load-older', [ChatMessageController::class, 'loadOlder'])->name('chat.messages.load-older');
});
