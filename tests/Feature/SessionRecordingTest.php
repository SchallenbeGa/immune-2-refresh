<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Domains\Platform\Models\SessionRecording;
use Illuminate\Support\Str;

class SessionRecordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_recording_splits_into_chunks()
    {
        // 1. Setup
        $sessionId = (string) Str::uuid();
        $shop = 'test-shop.myshopify.com';

        // chunk threshold is hardcoded to 200 in Controller.

        // 2. First batch: 100 events
        $events1 = [];
        for ($i = 0; $i < 100; $i++) {
            $events1[] = ['timestamp' => 1000 + $i, 'type' => 'test'];
        }

        $response = $this->postJson(route('api.shopify.record'), [
            'session_id' => $sessionId,
            'shop' => $shop,
            'events' => $events1,
        ]);

        $response->assertStatus(200);

        // Verify Chunk 0 exists and has 100 events
        $recording = SessionRecording::where('session_id', $sessionId)->first();
        $this->assertNotNull($recording);
        $this->assertCount(1, $recording->chunks);
        $this->assertCount(100, $recording->chunks->first()->events);

        // 3. Second batch: 150 events
        // 100 + 150 = 250. This should be appended to Chunk 0 because 100 < 200.
        $events2 = [];
        for ($i = 0; $i < 150; $i++) {
            $events2[] = ['timestamp' => 2000 + $i, 'type' => 'test'];
        }

        $response = $this->postJson(route('api.shopify.record'), [
            'session_id' => $sessionId,
            'shop' => $shop,
            'events' => $events2,
        ]);
        $response->assertStatus(200);

        $recording->refresh();
        $this->assertCount(1, $recording->chunks);
        $this->assertCount(250, $recording->chunks->first()->events);

        // 4. Third batch: 50 events
        // Last chunk size is 250. >= 200.
        // Should create Chunk 1.
        $events3 = [];
        for ($i = 0; $i < 50; $i++) {
            $events3[] = ['timestamp' => 3000 + $i, 'type' => 'test'];
        }

        $response = $this->postJson(route('api.shopify.record'), [
            'session_id' => $sessionId,
            'shop' => $shop,
            'events' => $events3,
        ]);
        $response->assertStatus(200);

        $recording->refresh();
        $this->assertCount(2, $recording->chunks);
        $this->assertEquals(250, count($recording->chunks->get(0)->events));
        $this->assertEquals(50, count($recording->chunks->get(1)->events));

        // 5. Cleanup (optional as RefreshDatabase handles it if used, but manual if not)
        $recording->delete();
    }

    public function test_session_recording_retrieval_reconstructs_chunks()
    {
        // 1. Setup with Legacy Events
        $sessionId = (string) Str::uuid();
        $legacyEvents = [['timestamp' => 100, 'type' => 'legacy']];

        $recording = SessionRecording::create([
            'session_id' => $sessionId,
            'shop_domain' => 'legacy-shop.myshopify.com',
            'events' => $legacyEvents, // Simulating legacy data in main table
        ]);

        // 2. Create Chunks
        // Chunk 0
        $recording->chunks()->create([
            'chunk_index' => 0,
            'events' => [['timestamp' => 200, 'type' => 'chunk0']]
        ]);

        // Chunk 1
        $recording->chunks()->create([
            'chunk_index' => 1,
            'events' => [['timestamp' => 300, 'type' => 'chunk1']]
        ]);

        // 3. Simulate Retrieval Logic (mimic VisitController)
        // We use fresh retrieval to ensure we get raw attributes as they would be in controller
        $retrievedRecording = SessionRecording::where('session_id', $sessionId)->first();

        // Logic from VisitController::show
        $eventsJson = $retrievedRecording->getRawOriginal('events');
        if (!$eventsJson || $eventsJson === 'null') {
            $eventsJson = '[]';
        }

        $chunks = $retrievedRecording->chunks()->orderBy('chunk_index')->toBase()->get(['events']);

        if ($chunks->isNotEmpty()) {
            // Trim the closing ']' from the main/legacy JSON
            $eventsJson = rtrim($eventsJson, ']');

            foreach ($chunks as $chunk) {
                // Determine if we need a comma
                if (strlen($eventsJson) > 1) { // If it's not just '['
                    $eventsJson .= ',';
                }

                // Chunk events are stored as JSON strings in the DB (longText)
                // When using toBase(), we get the raw string value from the DB column.

                $chunkEvents = $chunk->events;

                // Trim brackets from chunk
                $chunkEvents = ltrim($chunkEvents, '[');
                $chunkEvents = rtrim($chunkEvents, ']');

                $eventsJson .= $chunkEvents;
            }

            // Close the array
            $eventsJson .= ']';
        }

        // 4. Verification
        $finalEvents = json_decode($eventsJson, true);

        $this->assertCount(3, $finalEvents);
        $this->assertEquals('legacy', $finalEvents[0]['type']);
        $this->assertEquals('chunk0', $finalEvents[1]['type']);
        $this->assertEquals('chunk1', $finalEvents[2]['type']);
    }
}
