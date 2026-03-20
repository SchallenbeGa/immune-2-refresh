<?php

namespace Tests\Feature;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_feed_page_is_accessible()
    {
        $tag = Tag::factory()->create(['name' => 'tech']);

        // Create an article with this tag so the view has something to render (optional but good)
        $article = Article::factory()->create(['is_public' => true]);
        ArticleTranslation::factory()->create(['article_id' => $article->id, 'lang' => 'en']);
        $article->tags()->attach($tag);

        // Access the new route
        $response = $this->get('/tag-feed/tech'); // Now at root level

        $response->assertStatus(200);
        $response->assertViewIs('home.index');
        $response->assertSee('tech');
    }

    public function test_sitemap_contains_tag_feed()
    {
        $tag = Tag::factory()->create(['name' => 'sitemap-tag']);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertSee('tag-feed/sitemap-tag');
    }
}
