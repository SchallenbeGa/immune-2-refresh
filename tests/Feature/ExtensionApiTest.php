<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Domains\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

class ExtensionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_config_returns_reverb_settings()
    {
        $response = $this->getJson(route('api.extension.config'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'reverb' => ['key', 'host', 'port', 'scheme'],
                'user'
            ]);
    }

    public function test_check_auth_returns_unauthenticated_status_for_guests()
    {
        $response = $this->getJson(route('api.extension.auth'));

        // Since it's protected by auth:sanctum, it might return 401 (Unauthorized) from middleware
        // or if we handle it in controller, checking logic.
        // Route definition: Route::middleware('auth:sanctum')->group(...) so expect 401
        $response->assertStatus(401);
    }

    public function test_check_auth_returns_user_data_for_authenticated_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson(route('api.extension.auth'));

        $response->assertStatus(200)
            ->assertJson([
                'authenticated' => true,
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ]
            ]);
    }

    public function test_save_content_stores_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'url' => 'https://example.com/article',
            'title' => 'Test Article',
            'content' => 'This is some extracted content.',
            'metadata' => ['author' => 'John Doe']
        ];

        $response = $this->postJson(route('api.extension.save'), $payload);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_chat_creation()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'message' => 'Hello, agent!',
            'context' => ['url' => 'https://example.com']
        ];

        $response = $this->postJson(route('api.extension.chat'), $payload);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'req_id', 'status']);

        $this->assertDatabaseHas('ai_requests', [
            'type' => 'chat_workflow_execution',
            'prompt' => json_encode('Hello, agent!'),
        ]);
    }
}
