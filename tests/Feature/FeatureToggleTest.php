<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\SiteSetting;
use App\Domains\Publishing\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_commerce_routes_are_accessible_when_feature_enabled()
    {
        SiteSetting::set('feature_commerce', true, 'boolean');
        $user = User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'name' => 'Test Site',
            'slug' => 'test-site',
            'template_type' => 'default',
        ]);

        $response = $this->actingAs($user)->get(route('sites.orders.index', $website->id));

        // Should be 200 (OK)
        $response->assertStatus(200);
    }

    public function test_commerce_routes_are_404_when_feature_disabled()
    {
        SiteSetting::set('feature_commerce', false, 'boolean');
        $user = User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'name' => 'Test Site',
            'slug' => 'test-site',
            'template_type' => 'default',
        ]);

        $response = $this->actingAs($user)->get(route('sites.orders.index', $website->id));

        // Application handles 404 by redirecting to /
        $response->assertRedirect('/');
    }

    public function test_auth_routes_are_accessible_when_feature_enabled()
    {
        SiteSetting::set('feature_auth', true, 'boolean');

        $response = $this->get(route('login'));
        $response->assertStatus(200);
    }

    public function test_auth_routes_are_404_when_feature_disabled()
    {
        SiteSetting::set('feature_auth', false, 'boolean');

        $response = $this->get(route('login'));
        // Application handles 404 by redirecting to /
        $response->assertRedirect('/');
    }
}
