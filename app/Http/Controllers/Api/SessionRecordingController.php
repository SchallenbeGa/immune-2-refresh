<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Domains\Platform\Models\SessionRecording;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SessionRecordingController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'required|string',
            'shop' => 'required|string',
            'events' => 'required|array',
            'device_type' => 'nullable|string',
            'country' => 'nullable|string',
        ]);

        $sessionId = $validated['session_id'];
        $events = $validated['events'];

        // Find existing recording or create new
        $recording = SessionRecording::firstOrNew([
            'session_id' => $sessionId
        ]);

        if (!$recording->exists) {
            $recording->shop_domain = $validated['shop'];
            $recording->events = [];
            $recording->duration = 0;
            $recording->device_type = $validated['device_type'] ?? 'desktop';

            // Country Detection logic (Priority: Request -> Header -> GeoIP)
            $country = $validated['country'] ?? null;

            if (!$country) {
                $country = $request->header('CF-IPCountry');
            }

            if (!$country && class_exists(\Stevebauman\Location\Facades\Location::class)) {
                try {
                    $position = \Stevebauman\Location\Facades\Location::get($request->ip());
                    if ($position) {
                        $country = $position->countryCode;
                    }
                } catch (\Exception $e) {
                    // GeoIP lookup failed
                }
            }

            $recording->country = $country;
            $recording->video_status = 'pending_record'; // Initial status
        }

        // Merge events
        // Optimization: Handle large JSONs carefully. 
        // For now, simpler array_merge is fine for typical session sizes.
        $currentEvents = $recording->events ?? [];
        $recording->events = array_merge($currentEvents, $events);

        // Update metadata
        $recording->last_activity_at = now();

        // Update duration (simple approx based on last event timestamp - first event timestamp)
        $allEvents = $recording->events; // Assign to temp var
        if (!empty($allEvents)) {
            $first = $allEvents[0]['timestamp'] ?? 0;
            // Use end() on the temp array
            $lastItem = end($allEvents);
            $last = $lastItem['timestamp'] ?? $first;

            if ($last > $first) {
                $recording->duration = ($last - $first) / 1000;
            }
        }

        // --- Notifications (ntfy.sh) ---
        $notifLevel = $recording->notification_level ?? 0;
        $country = $recording->country ?? 'Unknown';

        $ntfyEnabled = filter_var(\App\Domains\Publishing\Models\SiteSetting::val('ntfy_enabled', config('services.ntfy.enabled', false)), FILTER_VALIDATE_BOOLEAN);
        $ntfyChannel = \App\Domains\Publishing\Models\SiteSetting::val('ntfy_channel', config('services.ntfy.channel'));

        // Level 1: > 30s
        if ($recording->duration > 30 && $notifLevel < 1 && $ntfyEnabled && $ntfyChannel) {
            try {
                \Illuminate\Support\Facades\Http::withHeaders([
                    'Title' => "New Session ({$country})",
                    'Tags' => 'eyes',
                    'Click' => route('admin.visits.replay', $recording->session_id)
                ])->withBody("New visit from {$country}", 'text/plain')
                    ->post('https://ntfy.sh/' . $ntfyChannel);

                $recording->notification_level = 1;
            } catch (\Exception $e) {
                // ignore errors
            }
        }

        // Level 2: > 100s
        if ($recording->duration > 100 && $notifLevel < 2 && $ntfyEnabled && $ntfyChannel) {
            try {
                \Illuminate\Support\Facades\Http::withHeaders([
                    'Title' => "Session Update ({$country})",
                    'Tags' => 'fire',
                    'Click' => route('admin.visits.replay', $recording->session_id)
                ])->withBody("Visitor from {$country} is still active (>1m)", 'text/plain')
                    ->post('https://ntfy.sh/' . $ntfyChannel);

                $recording->notification_level = 2;
            } catch (\Exception $e) {
                // ignore
            }
        }

        $recording->save();

        return response()->json(['status' => 'success']);
    }
}
