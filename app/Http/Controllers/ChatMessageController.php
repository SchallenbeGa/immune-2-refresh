<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\ChatMessage;
use App\Domains\Intelligence\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatMessageController extends Controller
{
    public function index()
    {
    }

    public function deleteConversation($conversationId)
    {
        $conversation = Conversation::findOrFail($conversationId);
        $conversation->delete();

        return response()->json(['message' => text('success_delete_msg')]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_query' => 'required|string|max:2500',
        ]);
        if ($request->input('conversation_id') == null) {
            $conversation = Conversation::create([
                'user_id' => auth()->id(),
                'title' => 'conv_' . date('Y-m-d H:i'),
            ]);
            $conversation->save();
        } else {
            $conversation = Conversation::findOrFail($request->input('conversation_id'));
        }

        $userQuery = $request->input('user_query');

        $userMessage = $conversation->messages()->create([
            'user_id' => auth()->id(),
            'user_query' => $userQuery,
            'sent' => false,
        ]);
        $messages = ChatMessage::where('user_id', Auth::user()->id)
            ->where('conversation_id', $conversation->id)
            ->orderBy('updated_at', 'asc')
            ->get();

        $data = [
            'id_req' => $userMessage->id,
            'id_conv' => $conversation->id,
        ];

        return $data;
    }

    public function loadOlder(Request $request)
    {
        $conversationId = $request->input('conv_id');
        $beforeId = $request->input('before_id');
        $limit = $request->input('limit', 4);

        $query = ChatMessage::where('conversation_id', $conversationId)
            ->orderBy('updated_at', 'desc');

        if ($beforeId) {
            $beforeMessage = ChatMessage::find($beforeId);
            if ($beforeMessage) {
                $query->where('updated_at', '<', $beforeMessage->updated_at);
            }
        }

        $olderMessages = $query->limit($limit)->get()->reverse();

        return response()->json([
            'requests' => $olderMessages,
            'next_before_id' => $olderMessages->isEmpty() ? null : $olderMessages->first()->id,
        ]);
    }

    public function empty()
    {
        ChatMessage::where('user_id', auth()->id())->delete();
        $latestConversation = Conversation::where('user_id', Auth::id())
            ->orderBy('updated_at', 'desc')
            ->first();

        if (!$latestConversation) {
            return redirect()->route('chat.index');
        }

        $messages = ChatMessage::where('conversation_id', $latestConversation->id)
            ->orderBy('updated_at', 'asc')
            ->get();
        if ($messages->isEmpty()) {
            $nextId = null;
        } else {
            $nextId = $messages->last()->id;
        }

        return redirect()->route('chat.index', ['requests' => $messages, 'conv_id' => $latestConversation->id, 'last_req_id' => $nextId]);
    }

    public function getPending()
    {
        $messages = ChatMessage::whereNull('response')
            ->with([
                'previousMessages' => function ($query) {
                    $query->whereNotNull('response');
                },
            ])
            ->get();

        return response()->json($messages);
    }

    public function saveResponse(Request $request, $id)
    {
        if ($id === 'null') {
            if (!empty($request->conversation_id)) {
                $conversation = Conversation::find($request->conversation_id);
                if ($conversation) {
                    $message = $conversation->messages()->latest()->first();
                }
            }
        } else {
            $message = ChatMessage::find($id);
        }

        // Handle missing message
        if (!$message) {
            return response()->json([
                'message' => 'Aucune requête trouvée pour cet ID ou cette conversation.',
            ], 404);
        }

        $message->update([
            'response' => $request->response,
            'code' => $request->script,
            'sent' => true,
        ]);

        return response()->json(['message' => 'Réponse enregistrée.']);
    }

    public function storeInternal(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
        ]);

        // Security Check: Ensure request comes from trusted Service (slv.py)
        $serviceToken = config('services.immune.internal_token');
        $providedToken = $request->header('X-Service-Token');

        if ($providedToken !== $serviceToken) {
            abort(403, 'Unauthorized Service Access');
        }

        $userId = $request->input('user_id');
        $conversationId = $request->input('conversation_id');

        // Optional fields
        $userQuery = $request->input('user_query', '');
        $response = $request->input('response', null);
        $role = $request->input('role', 'user');

        if (!$conversationId || $conversationId === 'new' || (is_numeric($conversationId) && $conversationId > 2147483647)) {
            $conversation = Conversation::create([
                'user_id' => $userId,
                'title' => 'conv_' . date('Y-m-d H:i'),
            ]);
            $conversationId = $conversation->id;
        } else {
            $conversation = Conversation::find($conversationId);
            if (!$conversation) {
                // Fallback creates new if not found
                $conversation = Conversation::create([
                    'user_id' => $userId,
                    'title' => 'conv_' . date('Y-m-d H:i'),
                ]);
                $conversationId = $conversation->id;
            }
        }

        $message = $conversation->messages()->create([
            'user_id' => $userId,
            'user_query' => $userQuery,
            'response' => $response,
            'role' => $role,
            'sent' => $response ? true : false,
        ]);

        return response()->json([
            'id_req' => $message->id,
            'id_conv' => $conversationId,
        ]);
    }

    /**
     * Update progress for an AiRequest (called by Python TTS worker)
     */
    public function updateProgress(Request $request, $id)
    {
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::find($id);

        if (!$aiRequest) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        $currentResult = $aiRequest->result;
        if (is_string($currentResult)) {
            $currentResult = json_decode($currentResult, true) ?? [];
        }

        if (!is_array($currentResult)) {
            $currentResult = [];
        }

        // Merge new progress data
        $progressData = [
            'progress' => $request->input('progress', $currentResult['progress'] ?? 0),
            'total_chunks' => $request->input('total_chunks', $currentResult['total_chunks'] ?? 0),
            'completed_chunks' => $request->input('completed_chunks', $currentResult['completed_chunks'] ?? 0),
            'started_at' => $currentResult['started_at'] ?? now()->toIso8601String(),
        ];

        $aiRequest->update([
            'status' => $request->input('status', 'processing'),
            'result' => json_encode(array_merge($currentResult, $progressData)),
        ]);

        return response()->json(['success' => true]);
    }
}
