<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SceneController extends Controller
{
    public function index()
    {
        $user = \Illuminate\Support\Facades\Auth::user();

        return view('scene.index', [
            'navbar_active' => 'scene',
            'website_id' => null,
            'workflow_id' => $user->chat_workflow_id, // Get user's default workflow
        ]);
    }

    public function evolution()
    {
        return view('scene.evolution', [
            'navbar_active' => 'scene',
            'website_id' => null,
        ]);
    }

    public function sendInput(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'conversation_id' => 'required',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();

        // Find or Create Conversation
        // If the ID is a timestamp (long number), it's likely a temporary frontend ID
        // We will create a new conversation in that case.
        $conversation = \App\Domains\Intelligence\Models\Conversation::find($validated['conversation_id']);

        if (! $conversation) {
            $conversation = \App\Domains\Intelligence\Models\Conversation::create([
                'user_id' => $user->id,
                'title' => 'Jungle Simulation '.now()->toTimeString(),
            ]);
        }

        // Store message
        \App\Domains\Intelligence\Models\ChatMessage::create([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'role' => 'user',
            'user_query' => $validated['message'],
            'sent' => true,
        ]);

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id, // Return the REAL ID
        ]);
    }

    public function poll(Request $request)
    {
        $conversationId = $request->query('conversation_id');
        $afterId = $request->query('after_id', 0);

        if (! $conversationId) {
            return response()->json(['messages' => []]);
        }

        $messages = \App\Domains\Intelligence\Models\ChatMessage::where('conversation_id', $conversationId)
            ->where('id', '>', $afterId)
            ->with('user')
            ->orderBy('id', 'asc')
            ->get();

        // Transform for the frontend
        $data = $messages->map(function ($msg) {
            // Determine who is speaking
            $agent = 'user';
            // Very simple heuristic for demo:
            if ($msg->role === 'assistant') {
                $agent = 'bear'; // Default AI avatar
            } elseif ($msg->role === 'tool') {
                $agent = 'raccoon'; // Tools are the raccoon
            }

            return [
                'id' => $msg->id,
                'agent' => $agent,
                'text' => $msg->response ?? $msg->user_query ?? '...',
                'role' => $msg->role,
            ];
        });

        return response()->json(['messages' => $data]);
    }
}
