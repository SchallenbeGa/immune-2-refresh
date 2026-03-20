<?php

namespace Tests\Feature;

use App\Domains\Publishing\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiWordTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_word_tag_routing_fails_by_default()
    {
        // Create a tag with spaces
        $tag = Tag::factory()->create(['name' => 'Under The Hood']);

        // Access via dashed slug
        $response = $this->get('/tag-feed/under-the-hood');

        // This usually 404s or redirects to home (302) if not handled
        // We expect it to FAIL ideally (200 OK) if we had the fix,
        // but for reproduction we just want to see what it does.
        // The user says 302.

        $response->assertStatus(200); // This should FAIL
    }
}
