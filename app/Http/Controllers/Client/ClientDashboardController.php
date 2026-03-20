<?php

namespace App\Http\Controllers\Client;

use App\Domains\Platform\Models\SessionRecording;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientDashboardController extends Controller
{
    /**
     * Display client dashboard with their sessions
     */
    public function index()
    {
        $client = Auth::guard('client')->user();

        $recordings = SessionRecording::where('shop_domain', $client->shop_domain)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('client.dashboard', compact('recordings', 'client'));
    }

    /**
     * Show replay viewer for a specific session
     */
    public function show($sessionId)
    {
        $client = Auth::guard('client')->user();

        $recording = SessionRecording::where('session_id', $sessionId)
            ->where('shop_domain', $client->shop_domain)
            ->firstOrFail();

        // Aggregate events from main recording and chunks
        $events = $recording->events ?? [];
        if (empty($events)) {
            $chunks = $recording->chunks()->orderBy('chunk_index')->get();
            foreach ($chunks as $chunk) {
                if ($chunk->events && is_array($chunk->events)) {
                    $events = array_merge($events, $chunk->events);
                }
            }
        }

        // Encode with flags to prevent script injection (like </script>)
        $eventsJson = json_encode($events, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        return view('client.replay', compact('recording', 'client', 'eventsJson'));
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

        // Limit proxy only to known safe domains if needed, or allow general for now to match Admin behavior
        // Admin behavior:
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
}
