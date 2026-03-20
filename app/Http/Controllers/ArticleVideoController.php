<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\AiRequest;
use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Publishing\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class ArticleVideoController extends Controller
{
    /**
     * Generate a highlight video for an article using the workflow system
     */
    public function generate(Request $request, Article $article)
    {
        $locale = App::getLocale();
        $translation = $article->translation($locale);
        $force = $request->query('force') === 'true';

        if (!$translation) {
            return response()->json(['error' => 'Translation not found for current locale.'], 404);
        }

        // Check if video already exists
        if ($translation->video_path && !$force) {
            if ($request->header('HX-Request')) {
                return $this->renderVideoPlayer($translation->video_path);
            }

            return response()->json(['success' => true, 'video_path' => $translation->video_path]);
        }

        // Check for existing active request for this article/language
        $existingRequest = AiRequest::where('type', 'chat_workflow_execution')
            ->whereIn('status', ['pending', 'processing'])
            ->whereRaw("JSON_EXTRACT(prompt, '$.workflow.name') = ?", ['Article Video Generator'])
            ->whereRaw("JSON_EXTRACT(prompt, '$.article_id') = ?", [$article->id])
            ->whereRaw("JSON_EXTRACT(prompt, '$.lang') = ?", [$locale])
            ->first();

        if ($existingRequest) {
            // Check for stale request (older than 30 minutes)
            if ($existingRequest->created_at->lt(now()->subMinutes(30))) {
                $existingRequest->update([
                    'status' => 'failed',
                    'result' => json_encode(['message' => 'Request timed out (stale > 30m).']),
                ]);
                // Proceed to create a new request (fall through)
            } else {
                return $this->renderProgress($request, $article, $existingRequest);
            }
        }

        // Find the workflow
        $workflow = Workflow::where('name', 'Article Video Generator')
            ->where('is_active', true)
            ->first();

        if (!$workflow) {
            if ($request->header('HX-Request')) {
                return '<div class="text-warning"><i class="bi bi-exclamation-triangle"></i> Video workflow not found. Run: <code>php artisan db:seed --class=ArticleVideoWorkflowSeeder</code></div>';
            }

            return response()->json(['error' => 'Video generation workflow not found. Please seed the ArticleVideoWorkflowSeeder.'], 404);
        }

        // Create AI Request to trigger the workflow
        $aiRequest = AiRequest::create([
            'type' => 'chat_workflow_execution',
            'status' => 'pending',
            'prompt' => [
                'workflow' => ['name' => 'Article Video Generator', 'id' => $workflow->id],
                'workflow_id' => $workflow->id, // Add top-level ID for slv compatibility
                'message' => 'Generate Video for Article ' . $article->id,
                'conversation_id' => 'video_gen_' . $article->id . '_' . uniqid(),
                'user_id' => Auth::id() ?: 1,
                'article_id' => $article->id,
                'lang' => $locale,
                'inputs' => [
                    'article_id' => $article->id,
                    'lang' => $locale,
                ],
            ],
            'result' => [
                'progress' => 0,
                'stage' => 'Initializing...',
                'started_at' => now()->toIso8601String(),
            ],
        ]);

        // Wait briefly to see if it completes quickly
        $maxWait = 5;
        $waited = 0;
        while ($waited < $maxWait) {
            sleep(2);
            $waited += 2;
            $aiRequest->refresh();

            if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
                $translation->refresh();
                if ($translation->video_path) {
                    if ($request->header('HX-Request')) {
                        return $this->renderVideoPlayer($translation->video_path);
                    }

                    return response()->json(['success' => true, 'video_path' => $translation->video_path]);
                }
            }

            if ($aiRequest->status === 'failed') {
                $errorMsg = $this->getErrorMessage($aiRequest);
                if ($request->header('HX-Request')) {
                    return '<div class="text-danger"><i class="bi bi-exclamation-triangle"></i> ' . e($errorMsg) . '</div>';
                }

                return response()->json(['error' => $errorMsg], 500);
            }
        }

        // Still processing - show progress
        return $this->renderProgress($request, $article, $aiRequest);
    }

    /**
     * Check the status of an ongoing video generation request
     */
    public function status(Request $request, Article $article, int $reqId)
    {
        $locale = App::getLocale();
        $translation = $article->translation($locale);
        $aiRequest = AiRequest::find($reqId);

        if (!$aiRequest) {
            return '<div class="text-danger"><i class="bi bi-exclamation-triangle"></i> Request not found.</div>';
        }

        // Check if video was generated
        if ($translation && $translation->video_path) {
            return $this->renderVideoPlayer($translation->video_path);
        }

        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $translation?->refresh();

            // Try to get session ID from result first
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;
            $sessionId = $res['session_id'] ?? null;

            // If session ID is present, direct to editor even if translation path isn't set (though it should be)
            if ($sessionId) {
                $videoPath = $res['video_path'] ?? ($translation->video_path ?? '#');
                // We need a way to pass this specific session ID to renderVideoPlayer if extraction fails
                // But renderVideoPlayer extracts from path.
                // Let's modify renderVideoPlayer to accept optional session ID
                return $this->renderVideoPlayer($videoPath, $sessionId);
            }

            if ($translation && $translation->video_path) {
                return $this->renderVideoPlayer($translation->video_path);
            }

            return '<div class="text-warning"><i class="bi bi-exclamation-circle"></i> Video generation completed but no video file was created.</div>';
        }

        if ($aiRequest->status === 'failed') {
            $errorMsg = $this->getErrorMessage($aiRequest);

            return '<div class="text-danger"><i class="bi bi-exclamation-triangle"></i> ' . e($errorMsg) . '</div>';
        }

        // Still processing - continue polling
        $statusRoute = route('article.video.status', ['article' => $article->id, 'reqId' => $reqId]);
        // Parse result safely
        $rawResult = $aiRequest->result;
        $result = is_string($rawResult) ? json_decode($rawResult, true) : $rawResult;
        if (!is_array($result)) {
            $result = [];
        }
        $stage = $result['stage'] ?? 'Processing...';
        $progress = $result['progress'] ?? 0;

        return '<div id="video-poll-container" class="text-center text-muted p-3" 
                    hx-get="' . $statusRoute . '" 
                    hx-trigger="load delay:3s" 
                    hx-swap="outerHTML">
                    <i class="bi bi-arrow-repeat spin"></i> ' . e($stage) . '
                    <div class="progress mt-2" style="height: 20px; background-color: #e9ecef; border-radius: 10px; overflow: hidden; border: 1px solid #ced4da; box-shadow: inset 0 1px 2px rgba(0,0,0,.1);">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" 
                             style="width: ' . $progress . '%; background-color: #0d6efd; min-width: 2em; transition: width 0.5s ease;">
                             <span class="font-weight-bold text-white small" style="text-shadow: 0 1px 1px rgba(0,0,0,0.2);">' . $progress . '%</span>
                        </div>
                    </div>
                    <small class="d-block mt-2">' . $progress . '% complete</small>
                    <style>.spin { animation: spin 1s linear infinite; } @keyframes spin { 100% { transform: rotate(360deg); } }</style>
                </div>';

    }

    /**
     * Render the video player HTML
     */
    private function renderVideoPlayer(string $videoPath, ?string $explicitSessionId = null): string
    {
        // Extract Session ID from filename (video_sessionId.mp4 or highlight_video_sessionId.mp4)
        // Format: .../highlights_video_12345678.mp4
        $basename = basename($videoPath); // e.g. highlight_video_1234abc.mp4
        $matches = [];
        // Support both old and new naming if needed, but mainly look for the ID at end
        // Allow hex and dashes for UUIDs
        preg_match('/_([a-f0-9\-]+)\.mp4$/', $basename, $matches);
        $sessionId = $explicitSessionId ?? $matches[1] ?? null;

        $editButton = '';
        if ($sessionId) {
            $editorUrl = route('video-editor.editor', ['sessionId' => $sessionId]);
            // If the user wants the editor first, we should prioritize the editor button or return a redirect view.
            // But since this is swapped HTML, we can return a big button.

            return '<div class="text-center p-3 animate__animated animate__fadeIn">
                        <div class="mb-3 text-success">
                            <i class="bi bi-check-circle-fill display-4"></i>
                            <h5 class="mt-2">Video Generated!</h5>
                        </div>
                        <a href="' . e($editorUrl) . '" class="btn btn-primary btn-lg mb-3">
                            <i class="bi bi-pencil-square"></i> Open in Video Editor
                        </a>
                        <div class="text-muted small">
                            Session segments loaded.<br>
                            You can combine and export from the editor.
                        </div>
                        <div class="mt-3">
                             <a href="' . e($videoPath) . '" download class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i> Download Raw Preview
                            </a>
                        </div>
                    </div>';
        }

        // Fallback if no session found (shouldn't happen with new logic but safe to keep)
        return '<div class="video-player-container mt-3">
                    <video controls class="w-100 rounded" style="max-height: 400px;">
                        <source src="' . e($videoPath) . '" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <div>
                             <a href="' . e($videoPath) . '" download class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download"></i> Download
                            </a>
                        </div>
                        <small class="text-muted">Generated video</small>
                    </div>
                </div>';
    }

    /**
     * Render progress indicator
     */
    private function renderProgress(Request $request, Article $article, AiRequest $aiRequest): string
    {
        // Parse result safely
        $rawResult = $aiRequest->result;
        $result = is_string($rawResult) ? json_decode($rawResult, true) : $rawResult;
        if (!is_array($result)) {
            $result = [];
        }
        $progress = $result['progress'] ?? 0;
        $stage = $result['stage'] ?? 'Initializing video generation...';

        if ($request->header('HX-Request')) {
            $statusRoute = route('article.video.status', ['article' => $article->id, 'reqId' => $aiRequest->id]);

            return '<div id="video-poll-container" class="text-center text-muted p-3" 
                        hx-get="' . $statusRoute . '" 
                        hx-trigger="load delay:3s" 
                        hx-swap="outerHTML">
                        <i class="bi bi-arrow-repeat spin"></i> ' . e($stage) . '
                        <div class="progress mt-2" style="height: 20px; background-color: #e9ecef; border-radius: 10px; overflow: hidden; border: 1px solid #ced4da; box-shadow: inset 0 1px 2px rgba(0,0,0,.1);">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" 
                                style="width: ' . $progress . '%; background-color: #0d6efd; min-width: 2em; transition: width 0.5s ease;">
                                <span class="font-weight-bold text-white small" style="text-shadow: 0 1px 1px rgba(0,0,0,0.2);">' . $progress . '%</span>
                            </div>
                        </div>
                        <small class="d-block mt-2">This may take 1-2 minutes...</small>
                        <style>.spin { animation: spin 1s linear infinite; } @keyframes spin { 100% { transform: rotate(360deg); } }</style>
                    </div>';

        }

        return response()->json([
            'status' => 'processing',
            'progress' => $progress,
            'stage' => $stage,
        ]);
    }

    /**
     * Get error message from AiRequest
     */
    private function getErrorMessage(AiRequest $aiRequest): string
    {
        $result = $aiRequest->result;
        if (is_string($result)) {
            $result = json_decode($result, true);
        }

        return $result['message'] ?? $result['error'] ?? 'Video generation failed.';
    }
}
