<?php

namespace Tests\Feature\Api;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_article_data_via_api()
    {
        $user = User::factory()->create();
        $article = Article::factory()->create(['user_id' => $user->id]);
        
        ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'en',
            'title' => 'Test Article',
            'body' => 'Test Body Content',
            'content' => json_encode(['blocks' => []])
        ]);

        $response = $this->getJson("/api/articles/{$article->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'article' => [
                'id',
                'title',
                'content',
                'translations' => [
                    '*' => [
                        'lang',
                        'title',
                        'content'
                    ]
                ]
            ]
        ]);
        
        $response->assertJsonPath('article.title', 'Test Article');
    }

    public function test_returns_404_for_non_existent_article()
    {
        $response = $this->getJson("/api/articles/9999");
        $response->assertStatus(404);
    }

    public function test_can_update_video_path()
    {
        $user = User::factory()->create();
        $article = Article::factory()->create(['user_id' => $user->id]);
        
        $translation = ArticleTranslation::factory()->create([
            'article_id' => $article->id,
            'lang' => 'fr',
            'title' => 'Titre FR',
            'body' => 'Corps FR',
            'content' => json_encode(['blocks' => []])
        ]);

        $response = $this->putJson("/api/articles/{$article->id}/video-path", [
            'video_path' => '/storage/videos/test_video.mp4',
            'lang' => 'fr'
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
        
        $this->assertEquals('/storage/videos/test_video.mp4', $translation->fresh()->video_path);
    }
}
