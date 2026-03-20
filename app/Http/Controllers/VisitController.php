<?php

namespace App\Http\Controllers;

use App\Domains\Platform\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Domains\Intelligence\Models\AiRequest;
use App\Domains\Platform\Models\SessionRecording;

class VisitController extends Controller
{
    /**
     * Affiche le replay d'une session.
     */
    public function show($sessionId)
    {
        // memory limit managed by system


        $recording = SessionRecording::where('session_id', $sessionId)->firstOrFail();

        // Optimization: Get raw JSON string to avoid array casting overhead
        // This prevents the "Allocated memory exhausted" error on large sessions
        $legacyEventsJson = $recording->getRawOriginal('events');

        // Fetch chunks
        $chunks = $recording->chunks()
            ->orderBy('chunk_index')
            ->select('events') // only select events column
            ->toBase() // skip model hydration for speed/memory
            ->get();

        // Construct the full JSON string manually
        // Format: [ ...legacy, ...chunk1, ...chunk2 ]

        // Normalize legacy
        $legacyEventsJson = trim($legacyEventsJson ?? '');
        if ($legacyEventsJson === '' || $legacyEventsJson === 'null') {
            $legacyEventsJson = '[]';
        }
        // Sanitize to prevent script injection breakages
        $legacyEventsJson = str_replace('</script>', '<\/script>', $legacyEventsJson);

        // Start building
        // Use a temporary stream or just strict string concatenation? 
        // String concat is unsafe for memory if > 512MB. 
        // But we have to pass it to the view.
        // View expects $eventsJson string.

        $jsonParts = [];

        // Add legacy if it has content (length > 2 means more than "[]")
        if (strlen($legacyEventsJson) > 2) {
            // remove leading [ and trailing ]
            $inner = substr($legacyEventsJson, 1, -1);
            if (trim($inner) !== '') {
                $jsonParts[] = $inner;
            }
        }

        foreach ($chunks as $chunk) {
            $chunkJson = $chunk->events;
            if ($chunkJson && strlen($chunkJson) > 2) {
                // Sanitize chunk
                $chunkJson = str_replace('</script>', '<\/script>', $chunkJson);
                $inner = substr($chunkJson, 1, -1);
                if (trim($inner) !== '') {
                    $jsonParts[] = $inner;
                }
            }
        }

        // Join with commas and wrap in brackets
        $eventsJson = '[' . implode(',', $jsonParts) . ']';

        return view('visits.replay', compact('recording', 'eventsJson'));
    }

    /**
     * Export session as MP4.
     */
    public function exportVideo($sessionId)
    {
        \Illuminate\Support\Facades\Log::info("Export video requested for session: $sessionId");
        $recording = SessionRecording::where('session_id', $sessionId)->firstOrFail();

        if ($recording->video_status == 'pending') {
            \Illuminate\Support\Facades\Log::info("Video status already pending");
            return redirect()->back()->with('error', 'Video generation is already in progress.');
        }

        if ($recording->video_status == 'completed' && $recording->video_path) {
            \Illuminate\Support\Facades\Log::info("Video status already completed");
            return redirect()->back()->with('success', 'Video is already generated.');
        }

        // Update status
        $updated = $recording->update(['video_status' => 'pending']);
        \Illuminate\Support\Facades\Log::info("Recording updated? " . ($updated ? 'Yes' : 'No'));

        // Create AI Request for Python Backend
        $request = AiRequest::create([
            'type' => 'session_video_generation',
            'status' => 'pending',
            'prompt' => [
                'session_id' => $sessionId,
                'user_id' => Auth::id() ?? 1, // Fallback to admin if not auth
            ],
            'result' => ['progress' => 0]
        ]);
        \Illuminate\Support\Facades\Log::info("AiRequest created: " . $request->id);

        return redirect()->back()->with('success', 'Video generation started. Please wait a few minutes.');
    }

    /**
     * Delete a session recording.
     */
    public function destroySession($id)
    {
        $recording = SessionRecording::findOrFail($id);
        $recording->delete();

        return redirect()->back()->with('success', 'Session recording deleted successfully.');
    }

    /**
     * Delete multiple session recordings.
     */
    public function bulkDestroy(\Illuminate\Http\Request $request)
    {
        $type = $request->input('type');

        if ($type === 'selected') {
            // Delete by selected IDs
            $validated = $request->validate([
                'ids' => 'required|string',
                'type' => 'required|in:selected',
            ]);

            $ids = array_filter(explode(',', $validated['ids']));

            if (empty($ids)) {
                return redirect()->back()->with('error', 'No sessions selected.');
            }

            SessionRecording::whereIn('id', $ids)->delete();

            return redirect()->back()->with('success', count($ids) . ' session recording(s) deleted successfully.');
        } elseif ($type === 'oldest') {
            // Delete oldest N records
            $validated = $request->validate([
                'count' => 'required|integer|min:1',
                'type' => 'required|in:oldest',
            ]);

            $count = $validated['count'];

            // Find the X oldest recordings
            $ids = SessionRecording::orderBy('created_at', 'asc')->limit($count)->pluck('id');

            if ($ids->isEmpty()) {
                return redirect()->back()->with('error', 'No recordings found to delete.');
            }

            SessionRecording::whereIn('id', $ids)->delete();

            return redirect()->back()->with('success', $ids->count() . ' oldest session recording(s) deleted successfully.');
        }

        return redirect()->back()->with('error', 'Invalid bulk delete type.');
    }

    /**
     * Proxy external assets to bypass CORS.
     */
    public function proxy(\Illuminate\Http\Request $request)
    {
        $url = $request->input('url');

        if (!$url) {
            return response('No URL provided', 400);
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Referer' => 'https://happymo.ch/',
                ])
                ->get($url);

            return response($response->body())
                ->header('Content-Type', $response->header('Content-Type'))
                ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response("Proxy Error: " . $e->getMessage(), 404);
        }
    }

    /**
     * Affiche le dashboard des visites avec statistiques.
     */
    public function index()
    {
        $visitsToday = Visit::whereDate('created_at', today())->count();
        $visitsThisWeek = Visit::whereBetween('created_at', [now()->startOfWeek(), now()])->count();
        $visitsThisMonth = Visit::whereMonth('created_at', now()->month)->count();

        $visitsPerDay = Visit::selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $chartData['visits_per_day'] = [
            'labels' => $visitsPerDay->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'datasets' => [
                [
                    'label' => 'Visites',
                    'data' => $visitsPerDay->pluck('total')->toArray(),
                    'borderColor' => '#007bff',
                    'backgroundColor' => 'rgba(0,123,255,0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ]
            ],
        ];

        $httpMethods = Visit::select('http_method', DB::raw('count(*) as total'))
            ->groupBy('http_method')
            ->get();

        $chartData['http_methods'] = [
            'labels' => $httpMethods->pluck('http_method')->toArray(),
            'datasets' => [
                [
                    'data' => $httpMethods->pluck('total')->toArray(),
                    'backgroundColor' => ['#0d6efd', '#ffc107', '#dc3545', '#198754'],
                ]
            ],
        ];

        $topUrls = Visit::select('url', DB::raw('count(*) as total'))
            ->groupBy('url')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $chartData['top_urls'] = [
            'labels' => $topUrls->pluck('url')->toArray(),
            'datasets' => [
                [
                    'label' => 'Visites',
                    'data' => $topUrls->pluck('total')->toArray(),
                    'backgroundColor' => '#6f42c1',
                ]
            ],
        ];

        $userAgents = Visit::select('user_agent')->get();
        $browsers = [];

        foreach ($userAgents as $ua) {
            $agent = strtolower($ua->user_agent);
            if (str_contains($agent, 'chrome') && !str_contains($agent, 'edg')) {
                $browsers['Chrome'] = ($browsers['Chrome'] ?? 0) + 1;
            } elseif (str_contains($agent, 'firefox')) {
                $browsers['Firefox'] = ($browsers['Firefox'] ?? 0) + 1;
            } elseif (str_contains($agent, 'safari') && !str_contains($agent, 'chrome')) {
                $browsers['Safari'] = ($browsers['Safari'] ?? 0) + 1;
            } elseif (str_contains($agent, 'edg')) {
                $browsers['Edge'] = ($browsers['Edge'] ?? 0) + 1;
            } else {
                $browsers['Autres'] = ($browsers['Autres'] ?? 0) + 1;
            }
        }

        $chartData['user_agents'] = [
            'labels' => array_keys($browsers),
            'datasets' => [
                [
                    'data' => array_values($browsers),
                    'backgroundColor' => ['#0d6efd', '#fd7e14', '#198754', '#6f42c1', '#adb5bd'],
                ]
            ],
        ];

        $geo = Visit::select('country', DB::raw('count(*) as total'))
            ->whereNotNull('country')
            ->groupBy('country')
            ->orderByDesc('total')
            ->get();

        $chartData['geo_data'] = [
            'labels' => $geo->pluck('country')->toArray(),
            'datasets' => [
                [
                    'label' => 'Visites par pays',
                    'data' => $geo->pluck('total')->toArray(),
                    'backgroundColor' => '#20c997',
                ]
            ],
        ];

        return view('visits.index', compact(
            'visitsToday',
            'visitsThisWeek',
            'visitsThisMonth',
            'chartData'
        ));
    }

    // --- Recorder Internal Routes ---

    public function showPublic($sessionId, \Illuminate\Http\Request $request)
    {
        // memory limit managed by system


        if ($request->query('token') !== config('services.immune.internal_token')) {
            abort(403, 'Unauthorized');
        }

        $recording = SessionRecording::where('session_id', $sessionId)->firstOrFail();

        // Use raw JSON to prevent memory exhaustion
        $legacyEventsJson = $recording->getRawOriginal('events');

        // Fetch chunks
        $chunks = $recording->chunks()
            ->orderBy('chunk_index')
            ->select('events')
            ->toBase()
            ->get();

        $legacyEventsJson = trim($legacyEventsJson ?? '');
        if ($legacyEventsJson === '' || $legacyEventsJson === 'null') {
            $legacyEventsJson = '[]';
        }
        // Sanitize to prevent script injection breakages
        $legacyEventsJson = str_replace('</script>', '<\/script>', $legacyEventsJson);

        $jsonParts = [];
        if (strlen($legacyEventsJson) > 2) {
            $inner = substr($legacyEventsJson, 1, -1);
            if (trim($inner) !== '') {
                $jsonParts[] = $inner;
            }
        }

        foreach ($chunks as $chunk) {
            $chunkJson = $chunk->events;
            if ($chunkJson && strlen($chunkJson) > 2) {
                // Sanitize chunk
                $chunkJson = str_replace('</script>', '<\/script>', $chunkJson);
                $inner = substr($chunkJson, 1, -1);
                if (trim($inner) !== '') {
                    $jsonParts[] = $inner;
                }
            }
        }

        $eventsJson = '[' . implode(',', $jsonParts) . ']';

        return view('visits.replay_frame', compact('recording', 'eventsJson'));
    }

    public function proxyPublic(\Illuminate\Http\Request $request)
    {
        if ($request->query('token') !== config('services.immune.internal_token')) {
            abort(403, 'Unauthorized');
        }
        return $this->proxy($request);
    }
}
