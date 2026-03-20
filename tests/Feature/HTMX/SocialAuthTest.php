<?php

namespace Tests\Feature\HTMX;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;
use App\Domains\Identity\Models\SSOProvider;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_to_login_when_driver_is_not_supported()
    {
        // Arrange
        $providerName = 'unsupported_driver';

        // Ensure the SSO provider exists in DB so we get past the first check
        SSOProvider::create([
            'key' => $providerName,
            'client_id' => 'test_id',
            'client_secret' => 'test_secret',
            'name' => 'Unsupported Driver',
            'enabled' => 1,
        ]);

        // Mock Socialite to throw InvalidArgumentException
        Socialite::shouldReceive('driver')
            ->with($providerName)
            ->andThrow(new \InvalidArgumentException("Driver [$providerName] not supported."));

        // Act
        $response = $this->get("/auth/$providerName");

        // Assert
        $response->assertRedirect('/sign-in');
        $response->assertSessionHasErrors(['login' => "Driver [$providerName] not supported."]);
    }
}
