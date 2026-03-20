<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Tag;
use App\Domains\Publishing\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBulkActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateAdmin()
    {
        $user = User::factory()->create([
            'role' => 3, // Admin role
        ]);
        $this->actingAs($user);

        return $user;
    }

    public function test_bulk_destroy_deletes_records()
    {
        $this->authenticateAdmin();

        $tags = Tag::factory()->count(3)->create();
        $ids = $tags->pluck('id')->implode(',');

        $response = $this->post(route('admin.bulk-destroy', 'tags'), [
            'ids' => $ids,
        ]);

        $response->assertRedirect(route('admin.list', 'tags'));
        $response->assertSessionHas('success');

        foreach ($tags as $tag) {
            $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        }
    }

    public function test_bulk_destroy_pages()
    {
        $this->authenticateAdmin();

        $pages = Article::factory()->count(3)->create(['type' => 'page', 'is_public' => true]);
        $ids = $pages->pluck('id')->implode(',');

        $count = Article::where('type', 'page')->count();

        $response = $this->post(route('admin.pages.bulk-destroy'), [
            'ids' => $ids,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify the pages were deleted
        $this->assertEquals($count - 3, Article::where('type', 'page')->count());
    }

    public function test_bulk_destroy_products()
    {
        $this->authenticateAdmin();

        $products = Article::factory()->count(3)->create(['type' => 'product', 'is_public' => true]);
        $ids = $products->pluck('id')->implode(',');

        $count = Article::where('type', 'product')->count();

        $response = $this->post(route('admin.products.bulk-destroy'), [
            'ids' => $ids,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify the products were deleted
        $this->assertEquals($count - 3, Article::where('type', 'product')->count());
    }

    public function test_bulk_delete_storage_files()
    {
        $this->authenticateAdmin();

        Storage::fake('public');
        Storage::disk('public')->put('videos/test1.mp4', 'content');
        Storage::disk('public')->put('videos/test2.mp4', 'content');

        $response = $this->delete(route('admin.storage.delete'), [
            'files' => 'test1.mp4,test2.mp4',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Storage::disk('public')->assertMissing('videos/test1.mp4');
        Storage::disk('public')->assertMissing('videos/test2.mp4');
    }

    public function test_export_returns_csv()
    {
        $this->authenticateAdmin();

        Tag::factory()->count(5)->create();

        $response = $this->get(route('admin.export', 'tags'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename=tags-' . date('Y-m-d') . '.csv');
    }

    public function test_site_texts_routes_are_accessible()
    {
        $this->authenticateAdmin();

        $response = $this->get(route('site-texts.index'));
        $response->assertStatus(200);

        $response = $this->get(route('site-texts.export-translations'));
        $response->assertStatus(200);
    }

    public function test_chat_clear_route_exists()
    {
        $this->authenticateAdmin();

        // Just checking if the route exists and doesn't throw 500 or 404 (method not allowed is fine for GET on POST route, or we can mock POST)
        // The route is POST /requests/empty -> chat.messages.clear

        $response = $this->post(route('chat.messages.clear'));

        // It might redirect back or return something specific.
        // Based on ChatMessageController::empty, let's assume it redirects or returns success.
        // We just want to ensure "Route not defined" is gone.
        $this->assertNotEquals(404, $response->status());
        $this->assertNotEquals(500, $response->status());
    }
}
