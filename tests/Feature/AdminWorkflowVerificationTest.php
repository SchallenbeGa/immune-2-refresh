<?php

namespace Tests\Feature;

use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminWorkflowVerificationTest extends TestCase
{
    // DO NOT use RefreshDatabase on a persistent dev env to avoid wiping data
    // use RefreshDatabase; 

    public function test_admin_utilities_are_displayed_and_can_run()
    {
        // 1. Get or Create Admin User
        $user = User::where('email', 'admin@example.com')->first();
        if (!$user) {
            $user = User::factory()->create([
                'email' => 'admin_debug_' . uniqid() . '@example.com',
                'role' => 3 // Admin role (integer column)
            ]);
        }

        // 2. Create a specific test utility workflow
        $workflow = Workflow::create([
            'name' => 'Verification Utility ' . uniqid(),
            'type' => 'utility',
            'user_id' => $user->id,
            'trigger_type' => 'manual',
            'description' => 'Verifying workflow system',
            'group' => 'System',
            'trigger_config' => ['command' => 'about'], // safe command
            'is_active' => true
        ]);

        // 3. Visit Admin Page
        $response = $this->actingAs($user)->get('/administration');

        $response->assertStatus(200);
        $response->assertSee($workflow->name);
        $response->assertSee('Run Utility');

        // 4. Test Execution Route
        // Mock Artisan to not actually run system commands, just verify call
        Artisan::shouldReceive('call')
            ->once()
            ->with('about', [])
            ->andReturn(0);

        $runResponse = $this->actingAs($user)
            ->postJson(route('admin.utilities.run', $workflow->id), [
                'source' => 'server'
            ]);

        $runResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        // Cleanup
        $workflow->delete();
    }
}
