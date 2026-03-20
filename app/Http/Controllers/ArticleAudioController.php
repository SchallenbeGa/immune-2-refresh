<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\AiRequest;
use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Publishing\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class ArticleAudioController extends Controller
{
    public function generate(Request $request, Article $article)
    {
        $locale = App::getLocale();
        $translation = $article->translation($locale);

        if (!$translation) {
            return response()->json(['error' => 'Translation not found for current locale.'], 404);
        }

        // Check for existing active request for this article/language
        $existingRequest = AiRequest::where('type', 'chat_workflow_execution')
            ->whereIn('status', ['pending', 'processing'])
            ->whereRaw("JSON_EXTRACT(prompt, '$.article_id') = ?", [$article->id])
            ->whereRaw("JSON_EXTRACT(prompt, '$.lang') = ?", [$locale])
            ->first();

        if ($existingRequest) {
            // Check for stale request (older than 10 minutes)
            if ($existingRequest->created_at->lt(now()->subMinutes(10))) {
                $existingRequest->update([
                    'status' => 'failed',
                    'result' => json_encode(['message' => 'Request timed out (stale > 10m).']),
                ]);
                // Proceed to create a new request (fall through)
            } else {
                // Return progress status instead of creating duplicate
                return $this->renderProgress($request, $article, $existingRequest);
            }
        }

        $workflow = Workflow::where('name', 'Generate Article Audio')
            ->where('is_active', true)
            ->first();

        if (!$workflow) {
            return response()->json(['error' => 'Audio generation workflow not found.'], 404);
        }

        // Create AI Request with tracking info
        $aiRequest = AiRequest::create([
            'type' => 'chat_workflow_execution',
            'status' => 'pending',
            'prompt' => [
                'workflow_id' => $workflow->id,
                'message' => 'Generate Audio for Article ' . $article->id,
                'conversation_id' => 'audio_gen_' . $article->id . '_' . uniqid(),
                'user_id' => Auth::id() ?: 1,
                'article_id' => $article->id,
                'lang' => $locale,
                'content' => $translation->body ?? '',
                'inputs' => [
                    'article_id' => $article->id,
                    'lang' => $locale,
                    'content' => $translation->body ?? '',
                ],
            ],
            'result' => [
                'progress' => 0,
                'total_chunks' => 0,
                'completed_chunks' => 0,
                'started_at' => now()->toIso8601String(),
            ],
        ]);

        // Poll for completion (Return early to use HTMX polling if taking too long)
        $maxWait = 5;
        $waited = 0;
        while ($waited < $maxWait) {
            sleep(2);
            $waited += 2;
            $aiRequest->refresh();

            if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
                $translation->refresh();
                if ($translation->audio_path) {
                    if ($request->header('HX-Request')) {
                        return '<audio controls src="' . $translation->audio_path . '" class="w-100 mt-3"></audio>';
                    }

                    return response()->json([
                        'success' => true,
                        'audio_path' => $translation->audio_path,
                    ]);
                }
            }

            if ($aiRequest->status === 'failed') {
                $errorMsg = 'Generation failed.';
                $result = $aiRequest->result;
                if (is_string($result)) {
                    $result = json_decode($result, true);
                }
                if (is_array($result) && isset($result['message'])) {
                    $errorMsg = $result['message'];
                }
                if ($request->header('HX-Request')) {
                    return '<div class="text-danger"><i class="bi bi-exclamation-triangle"></i> ' . e($errorMsg) . '</div>';
                }

                return response()->json(['error' => $errorMsg], 500);
            }
        }

        // Still processing - show polling status with progress
        return $this->renderProgress($request, $article, $aiRequest);
    }

    /**
     * Render progress indicator for an active TTS job
     */
    private function renderProgress(Request $request, Article $article, AiRequest $aiRequest)
    {
        $result = $aiRequest->result;
        if (is_string($result)) {
            $result = json_decode($result, true) ?? [];
        }

        $progress = $result['progress'] ?? 0;
        $totalChunks = $result['total_chunks'] ?? 0;
        $completedChunks = $result['completed_chunks'] ?? 0;
        $startedAt = isset($result['started_at']) ? \Carbon\Carbon::parse($result['started_at']) : now();

        // Estimate time remaining (rough: ~15 seconds per chunk)
        $elapsedSeconds = $startedAt->diffInSeconds(now());
        $estimatedTotal = $totalChunks > 0 && $completedChunks > 0
            ? ($elapsedSeconds / $completedChunks) * $totalChunks
            : $totalChunks * 15;
        $estimatedRemaining = max(0, $estimatedTotal - $elapsedSeconds);

        $timeEstimate = '';
        if ($estimatedRemaining > 0) {
            if ($estimatedRemaining < 60) {
                $timeEstimate = ceil($estimatedRemaining) . ' seconds';
            } else {
                $timeEstimate = ceil($estimatedRemaining / 60) . ' minutes';
            }
        }

        if ($request->header('HX-Request')) {
            $statusRoute = route('article.audio.status', ['article' => $article->id, 'reqId' => $aiRequest->id]);
            $progressBar = $progress > 0
                ? '<div class="progress mb-2 mt-2" style="height: 20px;border-radius: 10px; overflow: hidden; border: 1px solid #ced4da; box-shadow: inset 0 1px 2px rgba(0,0,0,.1);">
                     <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" 
                          style="width: ' . $progress . '%; background-color: #0d6efd; min-width: 2em; transition: width 0.5s ease;">
                          <span class="font-weight-bold text-white small" style="text-shadow: 0 1px 1px rgba(0,0,0,0.2);">' . $progress . '%</span>
                     </div>
                   </div>'
                : '<div class="progress mb-2 mt-2" style="height: 20px;border-radius: 10px; border: 1px solid #ced4da;">
                     <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" 
                          style="width: 100%; background-color: #ced4da; opacity: 0.5;">
                          <span class="text-muted small pl-2">Initializing...</span>
                     </div>
                   </div>';

            $chunkInfo = $totalChunks > 0
                ? "<span class='badge badge-light border'>Chunks: {$completedChunks}/{$totalChunks}</span>"
                : '';

            // Calculate initial start timestamp for JS
            $startedTimestamp = $startedAt->timestamp * 1000;

            return '<div id="audio-poll-container" class="text-center p-3 border rounded bg-light" 
                        hx-get="' . $statusRoute . '" 
                        hx-trigger="load delay:3s" 
                        hx-swap="outerHTML">
                        
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small"><i class="bi bi-gear-wide-connected spin"></i> Generating Audio...</span>
                            <span class="text-muted small" id="timer-' . $aiRequest->id . '">0s</span>
                        </div>
                        
                        ' . $progressBar . '

                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-info font-weight-bold">' . $progress . '%</small>
                            ' . $chunkInfo . '
                        </div>

                        <script>
                            (function() {
                                var startTime = ' . $startedTimestamp . ';
                                var timerEl = document.getElementById("timer-' . $aiRequest->id . '");
                                function updateTimer() {
                                    if(!timerEl) return;
                                    var now = new Date().getTime();
                                    var diff = Math.floor((now - startTime) / 1000);
                                    var min = Math.floor(diff / 60);
                                    var sec = diff % 60;
                                    timerEl.innerText = (min > 0 ? min + "m " : "") + sec + "s";
                                }
                                updateTimer();
                                // simple interval that clears itself if element is gone
                                var interval = setInterval(function() {
                                    if(!document.getElementById("timer-' . $aiRequest->id . '")) {
                                        clearInterval(interval);
                                        return;
                                    }
                                    updateTimer();
                                }, 1000);
                            })();
                        </script>
                        <style>.spin { animation: spin 2s linear infinite; } @keyframes spin { 100% { transform: rotate(360deg); } }</style>
                    </div>';
        }

        return response()->json([
            'status' => 'processing',
            'progress' => $progress,
            'total_chunks' => $totalChunks,
            'completed_chunks' => $completedChunks,
            'estimated_remaining' => $timeEstimate,
        ]);
    }

    /**
     * Check the status of an ongoing audio generation request (for HTMX polling)
     */
    public function status(Request $request, Article $article, int $reqId)
    {
        $locale = App::getLocale();
        $translation = $article->translation($locale);
        $aiRequest = AiRequest::find($reqId);

        if (!$aiRequest) {
            return '<div class="text-danger"><i class="bi bi-exclamation-triangle"></i> Request not found.</div>';
        }

        // Check if audio was generated
        if ($translation && $translation->audio_path) {
            return '<audio controls src="' . $translation->audio_path . '" class="w-100 mt-3"></audio>';
        }

        // Check status
        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $translation?->refresh();
            if ($translation && $translation->audio_path) {
                return '<audio controls src="' . $translation->audio_path . '" class="w-100 mt-3"></audio>';
            }

            // Completed but no audio path - might be an error in the workflow
            return '<div class="text-warning"><i class="bi bi-exclamation-circle"></i> Audio generation completed but no audio file was created. The TTS service may require a voice sample file.</div>';
        }

        if ($aiRequest->status === 'failed') {
            $errorMsg = 'Generation failed.';
            $result = $aiRequest->result;
            if (is_string($result)) {
                $result = json_decode($result, true);
            }
            if (is_array($result) && isset($result['message'])) {
                $errorMsg = $result['message'];
            }

            // Allow retry by showing error and the retry button logic (client-side or htmx)
            return '<div class="text-danger">
                        <i class="bi bi-exclamation-triangle"></i> ' . e($errorMsg) . '
                        <br>
                        <button class="btn btn-sm btn-outline-danger mt-2" onclick="location.reload()">
                            <i class="bi bi-arrow-clockwise"></i> Retry
                        </button>
                    </div>';
        }

        // Still processing - continue polling via renderProgress
        return $this->renderProgress($request, $article, $aiRequest);
    }
}
