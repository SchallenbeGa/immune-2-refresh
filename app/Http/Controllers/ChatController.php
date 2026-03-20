<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index(HttpRequest $request)
    {
        $limit = 4;
        $conversation = null;

        // 1. Try to load requested conversation
        if ($request->has('conv_id')) {
            $conversation = Conversation::where('user_id', Auth::id())
                ->where('id', $request->input('conv_id'))
                ->first();
        }

        // 2. Fallback to latest if not found or not provided
        if (! $conversation) {
            $conversation = Conversation::where('user_id', Auth::id())
                ->orderBy('created_at', 'desc')
                ->first();
        }

        if ($conversation) {
            $messages = ChatMessage::where('conversation_id', $conversation->id)
                ->orderBy('updated_at', 'desc')
                ->limit($limit)
                ->get()
                ->reverse();

            $nextId = $messages->isEmpty() ? null : $messages->first()->id;

            return view('chat.index', [
                'requests' => $messages,
                'navbar_active' => 'chat',
                'conv_id' => $conversation->id,
                'last_req_id' => $nextId,
            ]);
        } else {
            // Create new if absolutely no conversation exists
            $conversation = Conversation::create([
                'user_id' => auth()->id(),
                'title' => 'conv_'.now()->format('Y-m-d H:i'),
            ]);

            return view('chat.index', [
                'requests' => [],
                'navbar_active' => 'chat',
                'conv_id' => $conversation->id,
                'last_req_id' => null,
            ]);
        }
    }

    public function getCode($requestId)
    {
        $message = ChatMessage::findOrFail($requestId);

        if ($message->user_id !== Auth::id() && Auth::user()->role <= 2) {
            abort(403, 'Unauthorized.');
        }

        $code = $message->code;

        return response()->json([
            'code' => $code,
            'request_id' => $requestId,
        ]);
    }

    public function globalFeed()
    {
        // Return public/shared messages for community feed
        $limit = 20;

        $publicMessages = ChatMessage::whereHas('conversation', function ($query) {
            $query->where('is_public', true);
        })
            ->where('sent', true)
            ->whereNotNull('response')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'messages' => $publicMessages->map(function ($msg) {
                return [
                    'id' => $msg->id,
                    'query' => $msg->user_query,
                    'response' => $msg->response,
                    'created_at' => $msg->created_at->diffForHumans(),
                ];
            }),
            'count' => $publicMessages->count(),
        ]);
    }

    public function retrieve($reqId)
    {
        $file = ChatMessage::where('user_id', Auth::user()->id)->findOrFail($reqId);

        return $file;
    }

    public function renameConversation(HttpRequest $request, Conversation $conversation)
    {
        if ($conversation->user_id !== Auth::id() && Auth::user()->role <= 2) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->isMethod('get')) {
            return view('chat.rename_conversation', compact('conversation'));
        }

        $request->validate(['title' => 'required|string|max:255']);
        $conversation->update(['title' => $request->input('title')]);

        return view('chat.span_conversation', compact('conversation'));
    }
}
