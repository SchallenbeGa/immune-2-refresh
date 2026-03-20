<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\SiteSetting;
use App\Domains\Publishing\Models\SiteText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateAdmin()
    {
        $user = User::factory()->create(['role' => 3]);
        $this->actingAs($user);

        return $user;
    }

    public function test_admin_can_view_site_settings()
    {
        $this->authenticateAdmin();

        $response = $this->get(route('site-settings.index'));

        $response->assertStatus(200);
        $response->assertViewIs('site_settings.partials.index');
    }

    public function test_site_setting_model_methods_work()
    {
        // Test that SiteSetting::put creates both setting and version
        $setting = SiteSetting::put('test_key', 'test_value');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'test_key',
            'value' => 'test_value',
        ]);

        // Test that SiteSetting::val retrieves the value
        $value = SiteSetting::val('test_key');
        $this->assertEquals('test_value', $value);
    }

    public function test_site_setting_get_method_works()
    {
        SiteSetting::create([
            'key' => 'test_key',
            'type' => 'text',
            'value' => 'test_value',
        ]);

        $value = SiteSetting::val('test_key');

        $this->assertEquals('test_value', $value);
    }

    public function test_site_setting_set_method_creates_version()
    {
        $user = $this->authenticateAdmin();

        SiteSetting::put('test_key', 'test_value', 'text', null, $user->id, 'Test note');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'test_key',
            'value' => 'test_value',
        ]);

        $this->assertDatabaseHas('site_setting_versions', [
            'key' => 'test_key',
            'value' => 'test_value',
            'user_id' => $user->id,
        ]);
    }

    public function test_admin_can_export_site_settings()
    {
        $this->authenticateAdmin();
        SiteSetting::factory()->count(3)->create();

        $response = $this->get(route('site-settings.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
    }

    public function test_admin_can_view_site_texts()
    {
        $this->authenticateAdmin();

        $response = $this->get(route('site-texts.index'));

        $response->assertStatus(200);
        $response->assertViewIs('site_texts.index');
    }

    public function test_admin_can_export_translations()
    {
        $this->authenticateAdmin();
        SiteText::factory()->count(5)->create();

        $response = $this->get(route('site-texts.export-translations'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
    }
}
