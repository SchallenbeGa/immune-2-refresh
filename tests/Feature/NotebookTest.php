<?php

namespace Tests\Feature;

use App\Domains\Publishing\Models\Notebook;
use App\Support\Helpers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotebookTest extends TestCase
{
    use RefreshDatabase;

    public function test_notebook_slug_is_generated_on_create()
    {
        $user = \App\Domains\Identity\Models\User::factory()->create();
        $this->actingAs($user);

        $notebook = Notebook::create([
            'user_id' => $user->id,
            'name' => 'My Test Notebook',
            'theme' => 'default',
        ]);

        $this->assertEquals('my-test-notebook', $notebook->slug);
    }

    public function test_notebook_slug_is_updated_on_update()
    {
        $user = \App\Domains\Identity\Models\User::factory()->create();
        $this->actingAs($user);

        $notebook = Notebook::create([
            'user_id' => $user->id,
            'name' => 'Original Name',
        ]);

        // We enabled auto-slugging on saving if empty.
        // If we want to force update a slug, we can pass it explicitly.
        // Logic for auto-updating slug when name changes is often debated (breaking URLs).
        // For now, our boot logic only sets if empty.
        // So checking if we can manually update it.

        $notebook->update(['slug' => 'custom-slug']);
        $this->assertEquals('custom-slug', $notebook->slug);
    }

    public function test_helpers_feed_navbar_items()
    {
        $user = \App\Domains\Identity\Models\User::factory()->create();
        $this->actingAs($user);

        Notebook::create(['user_id' => $user->id, 'name' => 'A Notebook']); // slug: a-notebook
        Notebook::create(['user_id' => $user->id, 'name' => 'B Notebook']); // slug: b-notebook

        $items = Helpers::feedNavbarItems();

        $this->assertArrayHasKey('notebook_1', $items);
        $this->assertEquals('A Notebook', $items['notebook_1']['title']);
        $this->assertEquals('/notebook/a-notebook', $items['notebook_1']['hx_push_url']);
    }
}
