<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateAdmin()
    {
        $user = User::factory()->create(['role' => 3]);
        $this->actingAs($user);

        return $user;
    }

    public function test_admin_can_access_dashboard()
    {
        $this->authenticateAdmin();

        $response = $this->get(route('admin.index'));

        $response->assertStatus(200);
        $response->assertViewIs('administration.index');
    }

    public function test_admin_can_view_model_list()
    {
        $this->authenticateAdmin();
        Tag::factory()->count(5)->create();

        $response = $this->get(route('admin.list', 'tags'));

        $response->assertStatus(200);
        $response->assertViewIs('administration.list');
        $response->assertViewHas('items');
    }

    public function test_admin_can_create_model()
    {
        $this->authenticateAdmin();

        $response = $this->get(route('admin.create', 'tags'));

        $response->assertStatus(200);
        $response->assertViewIs('administration.create');
    }

    public function test_admin_can_store_model()
    {
        $this->authenticateAdmin();

        $response = $this->post(route('admin.store', 'tags'), [
            'name' => 'test-tag',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tags', [
            'name' => 'test-tag',
        ]);
    }

    public function test_admin_can_edit_model()
    {
        $this->authenticateAdmin();
        $tag = Tag::factory()->create();

        $response = $this->get(route('admin.edit', ['model' => 'tags', 'id' => $tag->id]));

        $response->assertStatus(200);
        $response->assertViewIs('administration.edit');
    }

    public function test_admin_can_update_model()
    {
        $this->authenticateAdmin();
        $tag = Tag::factory()->create(['name' => 'old-name']);

        $response = $this->put(route('admin.update', ['model' => 'tags', 'id' => $tag->id]), [
            'name' => 'new-name',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'new-name',
        ]);
    }

    public function test_admin_can_delete_model()
    {
        $this->authenticateAdmin();
        $tag = Tag::factory()->create();

        $response = $this->delete(route('admin.destroy', ['model' => 'tags', 'id' => $tag->id]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_admin_can_filter_model_list()
    {
        $this->authenticateAdmin();
        Tag::factory()->create(['name' => 'test-tag-1']);
        Tag::factory()->create(['name' => 'other-tag']);

        $response = $this->get(route('admin.list', 'tags').'?search=test');

        $response->assertStatus(200);
        $response->assertSee('test-tag-1');
        $response->assertDontSee('other-tag');
    }

    public function test_admin_can_sort_model_list()
    {
        $this->authenticateAdmin();
        Tag::factory()->create(['name' => 'z-tag']);
        Tag::factory()->create(['name' => 'a-tag']);

        $response = $this->get(route('admin.list', 'tags').'?sort=name&direction=asc');

        $response->assertStatus(200);
        $content = $response->getContent();
        $posA = strpos($content, 'a-tag');
        $posZ = strpos($content, 'z-tag');
        $this->assertLessThan($posZ, $posA);
    }
}
