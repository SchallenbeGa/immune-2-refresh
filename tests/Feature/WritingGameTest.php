<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WritingGameTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_loads_the_writing_game_page()
    {
        $this->withoutExceptionHandling();
        $this->withoutMiddleware([\App\Http\Middleware\LogVisit::class]);

        // Create languages needed for the controller
        \App\Domains\Publishing\Models\Language::create(['code' => 'en', 'label' => 'English', 'active' => true]);
        \App\Domains\Publishing\Models\Language::create(['code' => 'fr', 'label' => 'French', 'active' => true]);

        $response = $this->get('/writing-game');

        $response->assertStatus(200);
        $response->assertViewIs('components.writing-game');
        $response->assertSee('Writing Game');
        $response->assertSee('Type translation...');
    }
}
