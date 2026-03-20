<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;

class ConversationController extends Controller
{
    public function lfeed()
    {
        $conversations = Conversation::where('user_id', auth()->id())->orderByDesc('created_at')->get();

        return view('chat.conversations', compact('conversations'));
    }

    public function lfeed_editor()
    {
        $conversations = Conversation::where('user_id', auth()->id())->orderByDesc('created_at')->get();

        return view('editor.partials.conversations', compact('conversations'));
    }

    public function create(HTTPRequest $request)
    {
        $conversation = Conversation::create([
            'user_id' => auth()->id(),
            'title' => 'conv_'.date('Y-m-d H:i'),
        ]);
        $conversation->save();

        return redirect()->route('chat.index');
    }

    /**
     * Create a new conversation for the popup (HTMX)
     * Returns the updated conversation list HTML
     */
    public function createForPopup(HTTPRequest $request)
    {
        $conversation = Conversation::create([
            'user_id' => auth()->id(),
            'title' => 'conv_'.date('Y-m-d H:i'),
        ]);
        $conversation->save();

        $conversations = Conversation::where('user_id', auth()->id())->orderByDesc('created_at')->get();

        return response()
            ->view('editor.partials.conversations', ['conversations' => $conversations, 'activeConvId' => $conversation->id])
            ->header('X-Conversation-Id', $conversation->id);
    }

    /**
     * Load conversation messages for popup (HTMX)
     */
    public function popupFeed($conversationId)
    {
        $userId = Auth::user()->id;

        $messages = ChatMessage::where('user_id', $userId)
            ->where('conversation_id', $conversationId)
            ->orderBy('updated_at', 'asc')
            ->get();

        return view('chat.popup_messages', ['messages' => $messages, 'conv_id' => $conversationId]);
    }

    public function feed($conversationId)
    {
        $userId = Auth::user()->id;

        $messages = ChatMessage::where('user_id', $userId)
            ->where('conversation_id', $conversationId)
            ->orderBy('updated_at', 'asc')
            ->get();

        if ($messages->isEmpty()) {
            $nextId = ChatMessage::where('user_id', $userId)
                ->where('conversation_id', $conversationId)
                ->latest('updated_at')
                ->value('id');
        } else {
            $nextId = $messages->last()->id;
        }

        return view('chat.index', ['requests' => $messages, 'conv_id' => $conversationId, 'last_req_id' => $nextId]);
    }

    public function destroy($id)
    {
        $conversation = Conversation::findOrFail($id);
        $conversation->delete();

        // For HTMX requests, return empty response so the element is removed
        if (request()->header('HX-Request')) {
            return response('', 200);
        }

        return redirect()->route('chat.index');
    }

    public function addRequestToConversation($conversationId, HTTPRequest $request)
    {
        $conversation = Conversation::where('user_id', Auth::id())
            ->where('id', $conversationId)
            ->firstOrFail();

        $request->validate([
            'user_query' => 'required|string|max:2500',
        ]);

        $userMessage = $conversation->messages()->create([
            'user_id' => auth()->id(),
            'user_query' => $request->input('user_query'),
            'sent' => false,
        ]);

        return response()->json([
            'id_req' => $userMessage->id,
            'id_conv' => $conversation->id,
            'status' => 'success',
        ]);
    }
}
