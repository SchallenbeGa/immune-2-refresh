<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Client;

class ClientSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_update_settings()
    {
        $client = Client::create([
            'shop_domain' => 'test-shop.myshopify.com',
            'email' => 'test@example.com',
            'name' => 'Test Shop',
            'password' => 'password',
        ]);

        $this->actingAs($client, 'client');

        $response = $this->post(route('client.settings.update'), [
            'recording_enabled' => 'on',
            'sample_rate' => 50,
            'mask_text_inputs' => 'on',
        ]);

        $response->assertRedirect(route('client.settings'));
        $response->assertSessionHas('success');

        $client->refresh();

        $this->assertTrue($client->settings['recording_enabled']);
        $this->assertEquals(50, $client->settings['sample_rate']);
        $this->assertTrue($client->settings['mask_text_inputs']);
        $this->assertFalse($client->settings['mask_all_inputs']); // Default false
    }

    public function test_public_config_endpoint_returns_settings()
    {
        $client = Client::create([
            'shop_domain' => 'test-shop.myshopify.com',
            'email' => 'test@example.com',
            'name' => 'Test Shop',
            'password' => 'password',
            'settings' => [
                'recording_enabled' => true,
                'sample_rate' => 75,
                'mask_text_inputs' => true,
            ]
        ]);

        $response = $this->getJson(route('api.shopify.config', ['shop' => 'test-shop.myshopify.com']));

        $response->assertStatus(200);
        $response->assertJson([
            'recording_enabled' => true,
            'sample_rate' => 75,
            'mask_text_inputs' => true,
            'mask_all_inputs' => false, // Default
            'recording_devices' => ['desktop', 'mobile', 'tablet'], // Default
            'recording_url_rules' => [], // Default
        ]);
    }

    public function test_client_can_update_advanced_settings()
    {
        $client = Client::create([
            'shop_domain' => 'advanced-shop.myshopify.com',
            'email' => 'advanced@example.com',
            'name' => 'Advanced Shop',
            'password' => 'password',
        ]);

        $this->actingAs($client, 'client');

        $response = $this->post(route('client.settings.update'), [
            'recording_enabled' => 'on',
            'sample_rate' => 100,
            'recording_devices' => ['desktop', 'mobile'], // No tablet
            'recording_url_rules' => [
                ['type' => 'block', 'pattern' => '/cart'],
                ['type' => 'allow', 'pattern' => '/products/*'],
            ],
        ]);

        $response->assertRedirect(route('client.settings'));
        $client->refresh();

        $this->assertEquals(['desktop', 'mobile'], $client->settings['recording_devices']);
        $this->assertCount(2, $client->settings['recording_url_rules']);
        $this->assertEquals('/cart', $client->settings['recording_url_rules'][0]['pattern']);
    }

    public function test_public_config_endpoint_returns_defaults_for_unknown_shop()
    {
        $response = $this->getJson(route('api.shopify.config', ['shop' => 'unknown.myshopify.com']));

        $response->assertStatus(200);
        $response->assertJson([
            'recording_enabled' => true,
            'sample_rate' => 100,
        ]);
    }
}
