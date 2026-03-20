<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashcardDownloadTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_download_flashcards()
    {
        $response = $this->get('/flashcards/download?lang=en&target_lang=fr&theme=colors');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="flashcards_en_fr_colors.txt"');

        // Check content
        $content = $response->getContent();
        $this->assertStringContainsString('Source (EN) - Target (FR)', $content);
        $this->assertStringContainsString('RED                  - ROUGE', $content);
        $this->assertStringContainsString('BLUE                 - BLEU', $content);
        $this->assertStringContainsString('BLUE                 - BLEU', $content);
    }

    /** @test */
    public function it_can_download_new_themes()
    {
        // Test Emotions
        $response = $this->get('/flashcards/download?lang=en&target_lang=fr&theme=emotions');
        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('HAPPY', $content);
        $this->assertStringContainsString('HEUREUX', $content);

        // Test Phrases
        $response = $this->get('/flashcards/download?lang=en&target_lang=es&theme=phrases');
        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('HELLO HOW ARE YOU', $content);
        $this->assertStringContainsString('HOLA COMO ESTAS', $content);
    }

    /** @test */
    public function it_redirects_back_if_params_missing()
    {
        $response = $this->get('/flashcards/download');

        $response->assertStatus(302);
    }
}
