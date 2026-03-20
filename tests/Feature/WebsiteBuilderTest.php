<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Website;
use App\Domains\Publishing\Models\WebsitePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Website $website;

    protected WebsitePage $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 3]); // Admin role
        $this->website = Website::factory()->create(['user_id' => $this->user->id]);
        $this->page = WebsitePage::factory()->homepage()->create([
            'website_id' => $this->website->id,
        ]);
    }

    // =====================
    // PAGE ACCESS TESTS
    // =====================

    public function test_builder_edit_page_requires_authentication(): void
    {
        $response = $this->get(route('builder.edit', $this->website));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_builder_edit(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('builder.edit', $this->website));

        $response->assertOk();
        $response->assertViewIs('builder.edit');
    }

    public function test_builder_flow_view_loads(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('builder.flow', $this->website));

        $response->assertOk();
        $response->assertViewIs('builder.flow');
        $response->assertViewHas('website');
        $response->assertViewHas('pages');
    }

    // =====================
    // CANVAS TESTS
    // =====================

    public function test_canvas_endpoint_returns_html(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('builder.canvas', $this->website).'?page_id='.$this->page->id);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    // =====================
    // BLOCK CRUD TESTS
    // =====================

    public function test_add_block_via_post(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('builder.block.add', $this->website), [
                'type' => 'heading',
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();

        $this->page->refresh();
        $this->assertCount(1, $this->page->content);
        $this->assertEquals('heading', $this->page->content[0]['type']);
    }

    public function test_add_block_with_parent_id(): void
    {
        // First add a container
        $this->page->update([
            'content' => [
                [
                    'id' => 'container-test',
                    'type' => 'container',
                    'settings' => [],
                    'children' => [],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('builder.block.add', $this->website), [
                'type' => 'paragraph',
                'page_id' => $this->page->id,
                'parent_id' => 'container-test',
            ]);

        $response->assertOk();

        $this->page->refresh();
        $this->assertCount(1, $this->page->content[0]['children']);
    }

    public function test_update_block_settings(): void
    {
        $blockId = 'test-block-id';
        $this->page->update([
            'content' => [
                [
                    'id' => $blockId,
                    'type' => 'heading',
                    'settings' => ['text' => 'Original'],
                    'children' => [],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('builder.block.update', [$this->website, $blockId]), [
                'settings' => ['text' => 'Updated Text'],
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();

        $this->page->refresh();
        $this->assertEquals('Updated Text', $this->page->content[0]['settings']['text']);
    }

    public function test_delete_block(): void
    {
        $blockId = 'delete-test';
        $this->page->update([
            'content' => [
                ['id' => $blockId, 'type' => 'heading', 'settings' => ['text' => 'Test Heading', 'tag' => 'h2'], 'children' => []],
                ['id' => 'keep-block', 'type' => 'heading', 'settings' => ['text' => 'Keep Heading', 'tag' => 'h2'], 'children' => []],
            ],
        ]);

        // Route uses POST to /builder/{id}/block/{blockId}/delete
        $response = $this->actingAs($this->user)
            ->post("/builder/{$this->website->id}/block/{$blockId}/delete", [
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();

        $this->page->refresh();
        $this->assertCount(1, $this->page->content);
        $this->assertEquals('keep-block', $this->page->content[0]['id']);
    }

    public function test_move_block(): void
    {
        $this->page->update([
            'content' => [
                ['id' => 'block-a', 'type' => 'heading', 'settings' => ['text' => 'Block A', 'tag' => 'h2'], 'children' => []],
                ['id' => 'block-b', 'type' => 'heading', 'settings' => ['text' => 'Block B', 'tag' => 'h2'], 'children' => []],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('builder.block.move', $this->website), [
                'block_id' => 'block-b',
                'new_index' => 0,
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();

        $this->page->refresh();
        $this->assertEquals('block-b', $this->page->content[0]['id']);
    }

    // =====================
    // PAGE MANAGEMENT TESTS
    // =====================

    public function test_create_new_page(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('builder.pages.store', $this->website), [
                'name' => 'About Us',
                'template' => 'basic',
            ]);

        $response->assertSuccessful();

        $this->assertDatabaseHas('website_pages', [
            'website_id' => $this->website->id,
            'name' => 'About Us',
            'slug' => 'about-us',
        ]);
    }

    public function test_update_page_settings(): void
    {
        $response = $this->actingAs($this->user)
            ->put(route('builder.pages.update', [$this->website, $this->page]), [
                'name' => 'Updated Home',
                'slug' => 'updated-home',
                'seo_title' => 'My SEO Title',
                'seo_description' => 'My SEO Desc',
            ]);

        $response->assertSuccessful();

        $this->page->refresh();
        $this->assertEquals('Updated Home', $this->page->name);
        $this->assertEquals('updated-home', $this->page->slug);
        $this->assertEquals('My SEO Title', $this->page->seo_title);
        $this->assertEquals('My SEO Desc', $this->page->seo_description);
    }

    public function test_delete_page(): void
    {
        $pageToDelete = WebsitePage::factory()->create([
            'website_id' => $this->website->id,
            'name' => 'Delete Me',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('builder.pages.destroy', [$this->website, $pageToDelete]));

        $response->assertSuccessful();

        $this->assertDatabaseMissing('website_pages', [
            'id' => $pageToDelete->id,
        ]);
    }

    // =====================
    // SAVE & PUBLISH TESTS
    // =====================

    public function test_save_builder_changes(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('builder.save', $this->website));

        $response->assertOk();
    }

    public function test_publish_website(): void
    {
        $this->assertFalse($this->website->is_published);

        $response = $this->actingAs($this->user)
            ->post(route('builder.publish', $this->website));

        $response->assertSuccessful();

        $this->website->refresh();
        $this->assertTrue($this->website->is_published);
    }

    // =====================
    // UNDO/REDO TESTS
    // =====================

    public function test_undo_returns_ok(): void
    {
        // Prime the history by making a change
        session()->put("builder_history_{$this->website->id}_{$this->page->id}", [
            ['content' => []],
            ['content' => [['id' => '1', 'type' => 'heading', 'settings' => [], 'children' => []]]],
        ]);
        session()->put("builder_history_index_{$this->website->id}_{$this->page->id}", 1);

        $response = $this->actingAs($this->user)
            ->post(route('builder.undo', $this->website), [
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();
    }

    public function test_redo_returns_ok(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('builder.redo', $this->website), [
                'page_id' => $this->page->id,
            ]);

        $response->assertOk();
    }

    // =====================
    // PREVIEW TEST
    // =====================

    public function test_preview_shows_website(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('builder.preview', $this->website));

        $response->assertOk();
        $response->assertViewIs('builder.preview');
    }
}
