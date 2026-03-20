<?php

namespace App\Http\Controllers\Api;

use App\Domains\Intelligence\Models\AiRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CanvasAIController extends Controller
{
    // Frontend: Initiate Generation
    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'prompt' => 'required|string|max:1000',
        ]);

        $aiRequest = AiRequest::create([
            'type' => 'canvas_generation',
            'prompt' => $request->prompt,
            'status' => 'pending',
        ]);

        return response()->json([
            'req_id' => $aiRequest->id,
            'status' => 'pending',
        ]);
    }

    // Frontend: Poll Status
    public function status($id): JsonResponse
    {
        $aiRequest = AiRequest::findOrFail($id);

        return response()->json([
            'id' => $aiRequest->id,
            'status' => $aiRequest->status,
            'result' => $aiRequest->result,
        ]);
    }

    // Agent: Poll Pending Tasks
    public function pendingTasks(): JsonResponse
    {
        // Check for stale processing tasks (older than 2 minutes) that probably crashed
        $staleTask = AiRequest::where('status', 'processing')
            ->whereIn('type', ['canvas_generation', 'agent_workflow_execution', 'chat_workflow_execution', 'video_clip_generation', 'video_render_project', 'session_video_generation', 'code_review_reply'])
            ->where('updated_at', '<', now()->subMinutes(2))
            ->oldest()
            ->first();

        if ($staleTask) {
            // Found a zombie task, let's pick it up!
            $task = $staleTask;
        } else {
            // Get oldest pending task
            $task = AiRequest::where('status', 'pending')
                ->whereIn('type', ['canvas_generation', 'agent_workflow_execution', 'chat_workflow_execution', 'video_clip_generation', 'video_render_project', 'session_video_generation', 'code_review_reply'])
                ->oldest()
                ->first();
        }

        if (!$task) {
            // \Log::info("PendingTasks: No task found.");
            return response()->json(['task' => null]);
        }

        \Log::info("PendingTasks: Found task " . $task->id . " Type: " . $task->type);

        // Mark as processing to avoid duplicate pickups (simple lock)
        // Force update timestamp to prevent immediate re-pickup by stale logic
        $task->update(['status' => 'processing']);
        $task->touch();

        return response()->json([
            'task' => [
                'req_id' => $task->id,
                'prompt' => $task->prompt,
                'type' => $task->type,
            ],
        ]);
    }

    // Agent: Submit Result (supports both final and intermediate updates)
    public function submitResult(Request $request): JsonResponse
    {
        $request->validate([
            'req_id' => 'required|exists:ai_requests,id',
            'result' => 'required|array',
            'status' => 'nullable|string|in:pending,processing,completed,failed,success,error',
        ]);

        $task = AiRequest::findOrFail($request->req_id);

        // Use provided status or default to 'completed' for backward compatibility
        $newStatus = $request->input('status', 'completed');

        $task->update([
            'result' => $request->result,
            'status' => $newStatus,
        ]);

        // Handle Session Video Completion
        if ($task->type === 'session_video_generation' && $newStatus === 'completed') {
            $videoPath = $request->input('result.video_path');
            $sessionId = $request->input('result.session_id');

            // Handle file upload if present (fixes remote hosting issue)
            if ($request->hasFile('video_file')) {
                $file = $request->file('video_file');
                // Ensure we use the session ID for the filename
                $filename = 'session_' . $sessionId . '.mp4';
                // Store in public/storage/videos
                $file->storeAs('videos', $filename, 'public');
                $videoPath = 'videos/' . $filename;

                // Update the result array with the verified path
                $existingResult = $request->input('result');
                if (is_array($existingResult)) {
                    $existingResult['video_path'] = $videoPath;
                    $task->update(['result' => $existingResult]);
                }
            }

            if ($videoPath && $sessionId) {
                \App\Domains\Platform\Models\SessionRecording::where('session_id', $sessionId)
                    ->update([
                        'video_path' => $videoPath,
                        'video_status' => 'completed'
                    ]);
            }
        }

        // Handle Code Review Reply
        if ($task->type === 'code_review_reply' && $newStatus === 'completed') {
            $response = $request->input('result.response');
            $reviewId = $task->prompt['review_id'] ?? null;

            if ($reviewId && $response) {
                \App\Domains\Dev\Models\CodeReview::where('id', $reviewId)
                    ->update(['ai_response' => $response]);
            }
        }

        return response()->json(['success' => true]);
    }

    // Agent: List Queue (for UI)
    public function listQueue(): JsonResponse
    {
        $tasks = AiRequest::whereIn('status', ['pending', 'processing'])
            ->whereIn('type', ['canvas_generation', 'agent_workflow_execution', 'chat_workflow_execution', 'video_clip_generation', 'video_render_project', 'session_video_generation'])
            ->orderBy('id', 'desc')
            ->get(['id', 'type', 'status', 'created_at', 'prompt']);

        return response()->json(['tasks' => $tasks]);
    }

    // Agent: Clear Queue (for UI)
    public function clearQueue(): JsonResponse
    {
        AiRequest::whereIn('status', ['pending', 'processing'])
            ->whereIn('type', ['canvas_generation', 'agent_workflow_execution', 'chat_workflow_execution', 'video_clip_generation', 'video_render_project', 'session_video_generation'])
            ->delete(); // Or update to 'cancelled' if soft deletes are preferred, but request was 'clean'

        return response()->json(['success' => true, 'message' => 'Queue cleared']);
    }

    // Agent: Internal Request (Sync Message)
    public function internalRequest(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required',
            // 'role' => 'required',
        ]);

        $userId = $request->input('user_id');
        $convId = $request->input('conversation_id');
        $role = $request->input('role', 'user');
        $content = $request->input('user_query') ?? $request->input('response');

        // 1. Find or Create Conversation
        $conversation = null;
        if ($convId) {
            $conversation = \App\Domains\Intelligence\Models\Conversation::find($convId);
        }

        if (!$conversation) {
            $conversation = \App\Domains\Intelligence\Models\Conversation::create([
                'user_id' => $userId,
                'title' => substr($content, 0, 50) ?? 'New Chat',
            ]);
        }

        // 2. Create Chat Message
        // We only create a message if there is content. 
        // The Python code sends `user_query` for role='user'.

        $message = \App\Domains\Intelligence\Models\ChatMessage::create([
            'conversation_id' => $conversation->id,
            'user_id' => $userId,
            'role' => $role, // Ensure model has 'role' or map it
            'user_query' => $role === 'user' ? $content : null,
            'response' => $role === 'assistant' ? $content : null,
            'sent' => 1,
        ]);

        return response()->json([
            'id_req' => $message->id,
            'id_conv' => $conversation->id,
            'status' => 'success'
        ]);
    }

    // Agent: Update Response (for legacy/python sync)
    public function updateInternalResponse(Request $request, $id): JsonResponse
    {
        $message = \App\Domains\Intelligence\Models\ChatMessage::findOrFail($id);

        $response = $request->input('response');
        if ($response) {
            $message->update([
                'response' => $response
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Update progress of an AI Request (from Python backend)
     */
    public function updateProgress(Request $request, $id): JsonResponse
    {
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::findOrFail($id);

        $data = $request->only(['status', 'progress', 'stage', 'total_chunks', 'completed_chunks']);
        
        // Merge with existing result data
        $result = $aiRequest->result ?? [];
        if (is_string($result)) {
            $result = json_decode($result, true) ?? [];
        }
        
        $newResult = array_merge($result, $data);
        
        $aiRequest->update([
            'status' => $request->input('status', $aiRequest->status),
            'result' => $newResult
        ]);

        $p = $data['progress'] ?? 0;
        \Log::info("Progress update for Request {$id}: {$p}%", $data);

        return response()->json(['success' => true]);
    }
}
