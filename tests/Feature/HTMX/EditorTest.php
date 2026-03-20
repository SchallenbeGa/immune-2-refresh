<?php

namespace Tests\Feature\HTMX;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateUser()
    {
        $user = User::factory()->create(['role' => 1]); // Editor role check
        $this->actingAs($user);

        return $user;
    }

    public function test_user_can_access_editor()
    {
        $this->authenticateUser();

        $response = $this->get('/htmx/editor');

        $response->assertStatus(200);
        $response->assertViewIs('editor.partials.form');
    }

    public function test_user_can_create_article()
    {
        $user = $this->authenticateUser();

        $response = $this->post('/htmx/editor/create', [
            'title' => 'New Article',
            'slug' => 'new-article',
            'description' => 'Test Desc',
            'content' => '<p>Content</p>',
            'notebook_id' => null,
            'is_public' => true,
        ]);

        $response->assertStatus(200); // HTMX returns 200 with headers
        $response->assertHeader('HX-Redirect');

        $this->assertDatabaseHas('article_translations', [
            'title' => 'New Article',
            'lang' => 'en',
        ]);
    }

    public function test_user_can_update_article()
    {
        $user = $this->authenticateUser();

        // Setup existing article with translation
        $article = Article::factory()->create([
            'user_id' => $user->id,
            'is_public' => true,
        ]);
        ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'en',
            'title' => 'Old Title',
        ]);

        $response = $this->post("/htmx/editor/edit/{$article->id}", [
            'title' => 'Updated Title',
            'slug' => 'updated-title',
            'description' => 'Updated Desc',
            'content' => 'Updated Content',
            'lang' => 'en',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('article_translations', [
            'article_id' => $article->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_user_can_delete_article_via_htmx()
    {
        $user = $this->authenticateUser();
        $article = Article::factory()->create(['user_id' => $user->id]);
        ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'en',
            'title' => 'For Deletion',
        ]);

        $response = $this->delete("/htmx/article/{$article->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('articles', [
            'id' => $article->id,
        ]);
    }
}
