<?php

namespace Tests\Feature;

use App\Domains\Publishing\Models\Article;
use Database\Seeders\ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_seeder_creates_translations()
    {
        \App\Domains\Identity\Models\User::factory()->create(['id' => 1]);
        $this->seed(ArticleSeeder::class);

        $articles = Article::all();
        $this->assertCount(2, $articles);

        $langs = ['en', 'fr', 'es', 'de', 'it'];

        foreach ($articles as $article) {
            foreach ($langs as $lang) {
                $translation = $article->translation($lang);

                $this->assertNotNull($translation, "Translation for lang '{$lang}' not found for article {$article->id}");
                $this->assertEquals($lang, $translation->lang);
                $this->assertNotEmpty($translation->title);
                $this->assertNotEmpty($translation->description);
                $this->assertNotEmpty($translation->body);
                $this->assertNotEmpty($translation->content); // JSON content
            }
        }
    }

    public function test_api_v2_reference_has_specific_translations()
    {
        \App\Domains\Identity\Models\User::factory()->create(['id' => 1]);
        $this->seed(ArticleSeeder::class);

        // Find the Generative AI article
        $article = Article::whereHas('translations', function ($query) {
            $query->where('title', 'The Future of Generative AI');
        })->first();

        $this->assertNotNull($article);

        $fr = $article->translation('fr');
        $this->assertEquals("L'avenir de l'IA générative", $fr->title);

        $es = $article->translation('es');
        $this->assertEquals('El futuro de la IA generativa', $es->title);

        $de = $article->translation('de');
        $this->assertEquals('Die Zukunft der generativen KI', $de->title);

        $it = $article->translation('it');
        $this->assertEquals("Il futuro dell'IA generativa", $it->title);
    }
}
