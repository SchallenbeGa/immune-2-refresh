<?php

namespace Tests\Feature;

use App\Domains\Platform\Models\SessionRecording;
use App\Domains\Intelligence\Models\AiRequest;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

use Illuminate\Foundation\Testing\RefreshDatabase;

class ExportVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_video_route_and_logic()
    {
        // 1. Check if route exists
        $route = Route::getRoutes()->getByName('admin.sessions.video');
        if (!$route) {
            echo "❌ Route 'admin.sessions.video' not found!\n";
            return;
        }
        echo "✅ Route 'admin.sessions.video' found.\n";

        // 2. Create a dummy session recording
        $sessionId = 'test_session_' . uniqid();
        $recording = SessionRecording::create([
            'session_id' => $sessionId,
            'shop_domain' => 'test.com',
            'events' => [],
            'duration' => 10,
            'device_type' => 'desktop',
            'video_status' => null
        ]);
        echo "✅ Created dummy session recording: $sessionId\n";

        // 3. Simulate calling the controller method acting as admin
        $admin = \App\Domains\Identity\Models\User::factory()->create(['role' => 3]);
        $this->actingAs($admin);

        try {
            $response = $this->get(route('admin.sessions.video', $sessionId));

            // 4. Verify Redirect
            if ($response->status() == 302) {
                echo "✅ Response is a redirect (302) to: " . $response->headers->get('Location') . "\n";
            } else {
                echo "❌ Unexpected response status: " . $response->status() . "\n";
            }

            // 5. Verify Database State
            $updatedRecording = SessionRecording::where('session_id', $sessionId)->first();
            if ($updatedRecording->video_status === 'pending') {
                echo "✅ SessionRecording status updated to 'pending'.\n";
            } else {
                echo "❌ SessionRecording status NOT updated: " . $updatedRecording->video_status . "\n";
            }

            $aiRequest = AiRequest::where('type', 'session_video_generation')
                ->whereJsonContains('prompt->session_id', $sessionId)
                ->first();

            if ($aiRequest) {
                echo "✅ AiRequest created successfully.\n";
            } else {
                echo "❌ AiRequest NOT found.\n";
            }

        } catch (\Exception $e) {
            echo "❌ Exception: " . $e->getMessage() . "\n";
        }

        echo "\n--- DEBUG DUMP ---\n";
        $all = SessionRecording::all();
        echo "SessionRecordings count: " . $all->count() . "\n";
        foreach ($all as $r) {
            echo "ID: {$r->id}, SessionID: {$r->session_id}, Status: [{$r->video_status}]\n";
        }

        $reqs = AiRequest::all();
        echo "AiRequests count: " . $reqs->count() . "\n";
        foreach ($reqs as $req) {
            echo "ID: {$req->id}, Type: {$req->type}, Prompt: " . json_encode($req->prompt) . "\n";
        }

        // Cleanup
        // $recording->delete(); // cleanup automatically handled by RefreshDatabase usually
    }
}
