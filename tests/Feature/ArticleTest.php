<?php

namespace Tests\Feature;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateUser()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function createArticleWithTranslation($overrides = [])
    {
        $article = Article::factory()->create(array_merge(['is_public' => true], $overrides));
        ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'en',
            'slug' => 'test-article-'.$article->id,
            'title' => 'Test Article',
            'body' => '<p>Test body</p>',
            'content' => json_encode([]), // Ensure content is valid JSON
        ]);

        return $article;
    }

    public function test_user_can_view_article()
    {
        $user = $this->authenticateUser();
        // Create article WITH translation so it has a slug to resolve
        $article = $this->createArticleWithTranslation(['user_id' => $user->id]);

        // Use the proper slug from the translation
        $slug = $article->translation('en')->slug;

        $response = $this->get("/articles/{$slug}");

        $response->assertStatus(200);
        $response->assertViewIs('articles.detail');
        $response->assertViewHas('article');
    }

    public function test_user_can_favorite_article()
    {
        $user = $this->authenticateUser();
        $article = $this->createArticleWithTranslation();

        $response = $this->post("/htmx/articles/{$article->id}/favorite");

        $response->assertStatus(200);
        $this->assertDatabaseHas('article_favorite', [
            'user_id' => $user->id,
            'article_id' => $article->id,
        ]);
    }

    public function test_user_can_unfavorite_article()
    {
        $user = $this->authenticateUser();
        $article = $this->createArticleWithTranslation();
        $user->favorites()->attach($article);

        $response = $this->post("/htmx/articles/{$article->id}/favorite");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('article_favorite', [
            'user_id' => $user->id,
            'article_id' => $article->id,
        ]);
    }

    public function test_articles_can_be_filtered_by_tag()
    {
        $this->authenticateUser();
        $tag = Tag::factory()->create();
        $article = $this->createArticleWithTranslation();
        $article->tags()->attach($tag);

        $response = $this->get("/htmx/home/tag-feed/{$tag->name}");

        $response->assertStatus(200);

        // Use the title from the translation we created
        $response->assertSee('Test Article');
    }

    public function test_user_can_delete_own_article()
    {
        $user = $this->authenticateUser();
        $article = $this->createArticleWithTranslation(['user_id' => $user->id]);

        $response = $this->delete("/htmx/articles/{$article->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('articles', [
            'id' => $article->id,
        ]);
    }
}
