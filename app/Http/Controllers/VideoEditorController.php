<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\VideoProject;
use App\Domains\Intelligence\Models\AiRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VideoEditorController extends Controller
{
    /**
     * List user's video projects.
     */
    public function index()
    {
        $projects = VideoProject::where('user_id', Auth::id())
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'session_id' => $p->session_id,
                    'title' => $p->title,
                    'updated_at' => $p->updated_at->timestamp,
                ];
            });

        return view('editor.index', ['projects' => $projects]);
    }

    /**
     * Create a new video project.
     */
    public function create()
    {
        $sessionId = (string) Str::uuid();

        // Initialize default empty project
        $defaultState = [
            'id' => $sessionId,
            'title' => 'New Project',
            'duration' => 10,
            'currentTime' => 0,
            'isPlaying' => false,
            'tracks' => [
                'video' => [],
                'audio' => [],
                'overlay' => [],
                'music' => []
            ]
        ];

        VideoProject::create([
            'session_id' => $sessionId,
            'user_id' => Auth::id(),
            'title' => 'New Project',
            'state' => $defaultState,
        ]);

        return redirect()->route('video-editor.editor', ['sessionId' => $sessionId]);
    }

    /**
     * Show the editor view.
     */
    public function editor($sessionId)
    {
        $project = VideoProject::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->firstOrFail();

        return view('editor.video', [
            'sessionId' => $sessionId,
            'projectTitle' => $project->title
        ]);
    }

    /**
     * Load project state (JSON).
     */
    public function loadProject($sessionId)
    {
        $project = VideoProject::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->firstOrFail();

        return response()->json($project->state);
    }

    /**
     * Save project state.
     */
    public function saveProject(Request $request, $sessionId)
    {
        $project = VideoProject::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->firstOrFail();

        $state = $request->input('state');

        // Update DB
        $project->update([
            'state' => $state,
            'title' => $state['title'] ?? $project->title,
        ]);

        // Write to public file for Python worker compatibility
        // NOTE: We use the secure session_id (which is now a UUID).
        $path = "public/video_project_{$sessionId}.json";
        Storage::put($path, json_encode($state, JSON_PRETTY_PRINT));

        return response()->json(['success' => true]);
    }

    /**
     * Initiate render.
     */
    public function renderProject($sessionId)
    {
        $project = VideoProject::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->firstOrFail();

        // Ensure the file exists for the Python worker
        $jsonPath = "public/video_project_{$sessionId}.json";

        // Always refresh the file on render to ensure it matches DB state
        // (In case someone modified DB but file was deleted/out of sync)
        Storage::put($jsonPath, json_encode($project->state));

        // Create Async Task for Python Backend
        $aiRequest = AiRequest::create([
            'type' => 'video_render_project',
            'status' => 'pending',
            'prompt' => [
                'session_id' => $sessionId,
                'user_id' => Auth::id()
            ],
            'result' => ['progress' => 0]
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Render started',
            'requestId' => $aiRequest->id
        ]);
    }

    /**
     * Check render status.
     * Prevents leaking status of other users' requests.
     */
    public function statusRender($requestId)
    {
        $aiRequest = AiRequest::find($requestId);
        if (!$aiRequest) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        // Verify that the request belongs to the authenticated user
        $requestUserId = $aiRequest->prompt['user_id'] ?? null;
        if ($requestUserId && $requestUserId != Auth::id()) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;
            return response()->json([
                'status' => 'completed',
                'video_path' => $res['video_path'] ?? null
            ]);
        }

        if ($aiRequest->status === 'failed') {
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;
            return response()->json(['status' => 'failed', 'error' => $res['message'] ?? 'Render failed']);
        }

        return response()->json(['status' => 'processing', 'progress' => $aiRequest->result['progress'] ?? 0]);
    }

    public function generateTTS(Request $request)
    {
        $text = $request->input('text');
        if (!$text) {
            return response()->json(['error' => 'Text is required'], 400);
        }

        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Generate Article Audio')->first();
        if (!$workflow) {
            return response()->json(['error' => 'TTS Workflow not found'], 500);
        }

        $aiRequest = AiRequest::create([
            'type' => 'chat_workflow_execution',
            'status' => 'pending',
            'prompt' => [
                'workflow_id' => $workflow->id,
                'message' => 'Generate TTS',
                'conversation_id' => 'tts_' . uniqid(),
                'user_id' => Auth::id(), // Ensure user_id is here
                'content' => $text,
                'inputs' => [
                    'content' => $text,
                    'lang' => app()->getLocale()
                ]
            ],
            'result' => ['progress' => 0]
        ]);

        return response()->json(['requestId' => $aiRequest->id]);
    }

    public function statusTTS($requestId)
    {
        $aiRequest = AiRequest::find($requestId);
        if (!$aiRequest) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        $requestUserId = $aiRequest->prompt['user_id'] ?? null;
        if ($requestUserId && $requestUserId != Auth::id()) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;
            $url = $res['audio_url'] ?? $res['output_file'] ?? ($res['audio_path'] ?? null);

            return response()->json([
                'status' => 'completed',
                'url' => $url
            ]);
        }

        if ($aiRequest->status === 'failed') {
            return response()->json(['status' => 'failed', 'error' => 'Generation failed']);
        }

        return response()->json(['status' => 'processing', 'progress' => $aiRequest->result['progress'] ?? 0]);
    }

    public function regenerateClip(Request $request)
    {
        $clipData = $request->input('clip');
        $sessionId = $request->input('sessionId');

        if (!$clipData || !$sessionId) {
            return response()->json(['error' => 'Missing data'], 400);
        }

        // Verify ownership
        $project = VideoProject::where('user_id', Auth::id())
            ->where('session_id', $sessionId)
            ->firstOrFail();

        $aiRequest = AiRequest::create([
            'type' => 'video_clip_generation',
            'status' => 'pending',
            'prompt' => [
                'clip' => $clipData,
                'session_id' => $sessionId,
                'user_id' => Auth::id()
            ],
            'result' => ['progress' => 0]
        ]);

        return response()->json(['requestId' => $aiRequest->id]);
    }

    public function statusClip($requestId)
    {
        $aiRequest = AiRequest::find($requestId);
        if (!$aiRequest) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        $requestUserId = $aiRequest->prompt['user_id'] ?? null;
        if ($requestUserId && $requestUserId != Auth::id()) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;
            return response()->json([
                'status' => 'completed',
                'clip' => $res['clip'] ?? null
            ]);
        }

        if ($aiRequest->status === 'failed') {
            return response()->json(['status' => 'failed', 'error' => 'Generation failed']);
        }

        return response()->json(['status' => 'processing']);
    }
}
