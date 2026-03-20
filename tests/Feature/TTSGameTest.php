<?php

namespace Tests\Feature;

use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Publishing\Models\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TTSGameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed languages
        Language::create(['code' => 'en', 'label' => 'English']);
        Language::create(['code' => 'fr', 'label' => 'French']);

        // Seed Workflow
        Workflow::create([
            'name' => 'Generic TTS',
            'is_active' => true,
            'description' => 'Test workflow',
            'trigger_type' => 'manual',
            'trigger_config' => [],
            'schema' => [
                "nodes" => [
                    ["id" => "trigger", "type" => "trigger", "label" => "Trigger", "x" => 50, "y" => 200, "data" => []],
                    ["id" => "generate_audio", "type" => "action", "label" => "Audio Generate", "x" => 300, "y" => 200, "data" => ["audio_lang" => "{{lang}}"]]
                ],
                "connections" => [
                    ["from" => "trigger", "to" => "generate_audio", "mapping" => ["lang" => "lang", "content" => "text"]]
                ]
            ]
        ]);

        $this->withoutMiddleware([\App\Http\Middleware\LogVisit::class]);
    }

    public function test_can_trigger_tts_generation()
    {
        $response = $this->postJson(route('writing-game.tts'), [
            'text' => 'Hello',
            'lang' => 'en'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['requestId']);
    }

    public function test_fails_tts_without_text()
    {
        $response = $this->postJson(route('writing-game.tts'), [
            'lang' => 'en'
        ]);

        $response->assertStatus(400);
    }

    public function test_can_check_tts_status()
    {
        // Mock a request first
        $response = $this->postJson(route('writing-game.tts'), [
            'text' => 'Hello',
            'lang' => 'en'
        ]);

        $id = $response->json('requestId');

        $statusResponse = $this->getJson(route('writing-game.tts.status', ['requestId' => $id]));

        $statusResponse->assertStatus(200);
        // It should be processing or pending initially
        $statusResponse->assertJson(['status' => 'processing']);
    }
}
