<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatWorkflowController extends Controller
{
    /**
     * Get all available workflows for chat (standalone workflows).
     */
    public function index()
    {
        $workflows = Workflow::whereNull('website_id')
            ->where('is_active', true)
            ->select('id', 'name', 'trigger_type')
            ->get();

        return response()->json(['workflows' => $workflows]);
    }

    /**
     * Set user's default chat workflow.
     */
    public function setDefault(Request $request)
    {
        $validated = $request->validate([
            'workflow_id' => 'required|exists:workflows,id',
        ]);

        $user = Auth::user();
        $user->chat_workflow_id = $validated['workflow_id'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Default chat workflow updated',
        ]);
    }

    /**
     * Get user's default workflow.
     */
    public function getDefault()
    {
        $user = Auth::user();

        if ($user->chat_workflow_id) {
            $workflow = Workflow::find($user->chat_workflow_id);

            return response()->json(['workflow' => $workflow]);
        }

        return response()->json(['workflow' => null]);
    }

    /**
     * Get workflow details by ID for execution.
     */
    public function getWorkflow($id)
    {
        $workflow = Workflow::findOrFail($id);

        // Only allow access to standalone workflows or user's own workflows
        // if ($workflow->website_id !== null && $workflow->user_id !== Auth::id()) {
        //     abort(403);
        // }

        return response()->json(['workflow' => $workflow]);
    }

    /**
     * Execute a chat workflow with a message.
     * This endpoint is called by the chat bubble widget.
     */
    public function execute(Request $request, $id)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
            'conversation_id' => 'nullable|string',
        ]);

        // Find the workflow
        if ($id === 'default') {
            // Use Website Chat Triage workflow or first active chat workflow
            $workflow = Workflow::where('name', 'Website Chat Triage')
                ->where('is_active', true)
                ->first();

            if (! $workflow) {
                $workflow = Workflow::where('trigger_type', 'chat')
                    ->where('is_active', true)
                    ->first();
            }

            if (! $workflow) {
                return response()->json([
                    'success' => false,
                    'error' => 'No chat workflow configured',
                    'response' => 'Sorry, chat is not available at the moment.',
                ], 404);
            }
        } else {
            $workflow = Workflow::findOrFail($id);
        }

        // Create an AI request to queue the workflow execution
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'chat_workflow_execution',
            'status' => 'pending',
            'prompt' => json_encode([
                'workflow_id' => $workflow->id,
                'message' => $validated['message'],
                'conversation_id' => $validated['conversation_id'] ?? uniqid('chat_'),
                'user_id' => Auth::id(),
            ]),
        ]);

        // For now, we'll wait briefly for the response (polling would be better for production)
        // In a real implementation, this would be handled by WebSocket or long-polling
        $maxWait = 30; // seconds
        $waited = 0;

        while ($waited < $maxWait) {
            sleep(1);
            $waited++;

            $aiRequest->refresh();

            if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
                $result = $aiRequest->result;
                $response = '';

                if (is_array($result)) {
                    $response = $result['response'] ?? $result['message'] ?? json_encode($result);
                } elseif (is_string($result)) {
                    $response = $result;
                }

                return response()->json([
                    'success' => true,
                    'response' => $response,
                    'conversation_id' => $validated['conversation_id'] ?? null,
                ]);
            }

            if ($aiRequest->status === 'failed' || $aiRequest->status === 'error') {
                return response()->json([
                    'success' => false,
                    'error' => 'Workflow execution failed',
                    'response' => 'Sorry, I encountered an error. Please try again.',
                ], 500);
            }
        }

        // Timeout - return a pending response
        return response()->json([
            'success' => false,
            'error' => 'timeout',
            'response' => 'The response is taking longer than expected. Please try again.',
            'request_id' => $aiRequest->id,
        ], 408);
    }
}
