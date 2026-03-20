<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Domains\Intelligence\Models\AiRequest;
use App\Domains\Intelligence\Models\Conversation;
use App\Domains\Intelligence\Models\SavedContent;
use Illuminate\Support\Facades\Auth;

class ExtensionController extends Controller
{
    /**
     * Get public configuration for the extension.
     */
    public function getConfig(): JsonResponse
    {
        return response()->json([
            'reverb' => [
                'key' => config('broadcasting.connections.reverb.key'),
                'host' => config('broadcasting.connections.reverb.options.host'),
                'port' => config('broadcasting.connections.reverb.options.port'),
                'scheme' => config('broadcasting.connections.reverb.options.scheme'),
            ],
            'user' => Auth::check() ? [
                'id' => Auth::id(),
                'name' => Auth::user()->name,
                'email' => Auth::user()->email,
            ] : null,
        ]);
    }

    /**
     * Check if the user is authenticated.
     */
    public function checkAuth(): JsonResponse
    {
        if (Auth::check()) {
            return response()->json([
                'authenticated' => true,
                'user' => [
                    'id' => Auth::id(),
                    'name' => Auth::user()->name,
                    'email' => Auth::user()->email,
                ],
            ]);
        }

        return response()->json([
            'authenticated' => false,
        ], 401);
    }

    /**
     * Save extracted content from the extension.
     */
    public function saveContent(Request $request): JsonResponse
    {
        $request->validate([
            'url' => 'required|url',
            'title' => 'nullable|string',
            'content' => 'required|string',
            'metadata' => 'nullable|array',
        ]);

        $saved = SavedContent::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'url_hash' => hash('sha256', $request->url),
            ],
            [
                'url' => $request->url,
                'title' => $request->title,
                'content' => $request->content,
                'metadata' => $request->metadata,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $saved->wasRecentlyCreated ? 'Content saved' : 'Content updated',
            'id' => $saved->id,
        ]);
    }

    /**
     * Proxy chat messages to the internal agent system.
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string',
            'context' => 'nullable|array',
        ]);

        $aiRequest = AiRequest::create([
            'type' => 'extension_chat',
            'prompt' => [
                'message' => $request->message,
                'source' => 'extension',
                'context' => $request->context,
                'user_id' => Auth::id(),
            ],
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'req_id' => $aiRequest->id,
            'status' => 'pending',
        ]);
    }

    /**
     * List saved content for the authenticated user.
     */
    public function listSaved(Request $request): JsonResponse
    {
        $items = SavedContent::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->paginate(20);

        return response()->json($items);
    }

    /**
     * Delete a saved content item.
     */
    public function deleteSaved(int $id): JsonResponse
    {
        $item = SavedContent::where('user_id', Auth::id())->findOrFail($id);
        $item->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Sync a chat exchange from the extension to the conversation history.
     * Creates a Conversation if needed, saves user query + assistant response.
     */
    public function syncChat(Request $request): JsonResponse
    {
        $request->validate([
            'user_query' => 'required|string',
            'response' => 'required|string',
            'conversation_id' => 'nullable|integer',
        ]);

        $conversationId = $request->input('conversation_id');

        if (!$conversationId) {
            $conversation = Conversation::create([
                'user_id' => Auth::id(),
                'title' => 'Extension ' . date('Y-m-d H:i'),
            ]);
        } else {
            $conversation = Conversation::find($conversationId);
            if (!$conversation || $conversation->user_id !== Auth::id()) {
                $conversation = Conversation::create([
                    'user_id' => Auth::id(),
                    'title' => 'Extension ' . date('Y-m-d H:i'),
                ]);
            }
        }

        // Save user message + assistant response as a single exchange
        $message = $conversation->messages()->create([
            'user_id' => Auth::id(),
            'user_query' => $request->input('user_query'),
            'response' => $request->input('response'),
            'role' => 'user',
            'sent' => true,
        ]);

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
        ]);
    }
}
