<?php

namespace Tests\Feature\HTMX;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateUser()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function createArticle($overrides = [])
    {
        $article = Article::factory()->create(array_merge(['is_public' => true], $overrides));
        ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'en',
            'title' => 'Test Article',
            'description' => 'Test Desc',
        ]);

        return $article;
    }

    public function test_global_feed_renders()
    {
        // 1. Arrange: Create article first so it appears
        $this->createArticle();

        // 2. Act: hit the feed
        $response = $this->get('/htmx/home/global-feed');

        // 3. Assert
        $response->assertStatus(200);
        // It returns concatenated views, so assertViewIs won't work perfectly on the whole generic 'string'
        $response->assertSee('Test Article');
    }

    public function test_your_feed_requires_auth()
    {
        $response = $this->get('/htmx/home/your-feed');

        $response->assertOk();
        $response->assertSee('hx-get="/htmx/sign-in"', false);
    }

    public function test_your_feed_renders_for_auth_user()
    {
        $user = $this->authenticateUser();
        $article = $this->createArticle();

        $article->favoritedUsers()->attach($user->id);

        $response = $this->get('/htmx/home/your-feed');

        $response->assertStatus(200);
        $response->assertSee('Test Article');
    }

    public function test_tag_feed_renders()
    {
        $article = $this->createArticle();
        $tag = Tag::factory()->create(['name' => 'Technology']);
        $article->tags()->attach($tag->id);

        $response = $this->get("/htmx/home/tag-feed/{$tag->name}");

        $response->assertStatus(200);
        $response->assertSee('Test Article');
    }
}
