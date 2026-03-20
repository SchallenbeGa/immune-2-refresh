<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Language;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use WebSocket\Client as WebSocketClient;

class GenerateArticleFromOllama extends Command
{
    protected $signature = 'article:generate 
                            {--prompt="Write a blog article about Laravel"} 
                            {--user=1}';

    protected $description = 'Generate a multilingual article using WebSocket-based LLM system and save translations to DB';

    public function handle(): int
    {
        $userId = (int) $this->option('user');
        $prompt = $this->option('prompt');
        $langs = Language::pluck('code')->toArray();

        $conversationId = (string) Str::uuid();
        $this->info('🌐 Connecting to WebSocket Master...');

        try {
            $client = new WebSocketClient('wss://wss.gabriel0.com/laravel', [
                'timeout' => 60,
            ]);
        } catch (\Exception $e) {
            $this->error('❌ Connection failed: '.$e->getMessage());

            return 1;
        }

        // --- Step 1: Generate original article ---
        $this->info('📝 Generating original article...');

        $fullResponse = $this->sendPromptAndCollect($client, $prompt, $conversationId, $userId);

        if (empty($fullResponse)) {
            $this->error('⚠️ No response received from LLM.');

            return 1;
        }

        [$title, $description, $body] = $this->parseLLMResponse($fullResponse);
        $this->info("✅ Original article generated: {$title},{$description},{$body}");

        // --- Step 2: Save main article ---
        $article = Article::create([
            'user_id' => $userId,
            'is_public' => true,
        ]);

        $this->info("✅ Original article created: {$title}");

        // // --- Step 3: Generate translations ---
        // foreach ($langs as $lang) {
        //     $lang = trim($lang);

        //     if ($lang === 'en') {
        //         // Original language, no translation needed
        //         $translatedTitle = $title;
        //         $translatedDescription = $description;
        //         $translatedBody = $body;
        //     } else {
        //         $this->info("🌍 Generating translation for [{$lang}]...");

        //         $translationPrompt = "Translate the following article into {$lang}:\n\nTitle: {$title}\nDescription: {$description}\nBody: {$body}";

        //         $translatedResponse = $this->sendPromptAndCollect($client, $translationPrompt, $conversationId, $userId);

        //         [$translatedTitle, $translatedDescription, $translatedBody] = $this->parseLLMResponse($translatedResponse, $title, $description, $body);
        //     }

        //     ArticleTranslation::create([
        //         'article_id' => $article->id,
        //         'lang' => $lang,
        //         'slug' => Str::slug($translatedTitle) . '-' . $lang . '-' . Str::random(5),
        //         'title' => $translatedTitle,
        //         'description' => $translatedDescription,
        //         'body' => $translatedBody,
        //     ]);

        //     $this->info("✅ Translation saved for [{$lang}]");
        // }

        // $this->info("🎉 Article successfully created with translations!");
        // $this->info("🆔 Article ID: {$article->id}");

        return 0;
    }

    /**
     * Send a prompt to the WebSocket LLM and collect full response.
     */
    protected function sendPromptAndCollect($client, $prompt, $conversationId, $userId)
    {
        $structuredPrompt = <<<PROMPT
        You are a content generator. Respond ONLY in the following JSON format without extra text:
        
        {
          "title": "...",
          "description": "...",
          "body": "..."
        }
        
        User prompt: {$prompt}
        PROMPT;
        $client->send(json_encode([
            'event' => 'user_message',
            'data' => [
                'user_query' => $structuredPrompt,
                'conversation_id' => $conversationId,
                'req_id' => (string) Str::uuid(),
                'user_id' => (string) $userId,
                'duration_minutes' => 5,
                'iteration' => 1,
            ],
        ]));

        $fullResponse = '';
        while (true) {
            try {
                $message = $client->receive();
            } catch (\Exception $e) {
                $this->error('⏰ Timed out waiting for response: '.$e->getMessage());
                break;
            }

            if (! $message) {
                break;
            }

            $data = json_decode($message, true);

            if ($data && isset($data['event'])) {
                $event = $data['event'];
                $payload = $data['data'] ?? [];

                switch ($event) {
                    case 'requestQueued':
                        $this->info('🔁 Request queued...');
                        break;
                    case 'responseReady':
                        $fullResponse .= $payload['response'] ?? '';
                        $this->info($payload['response']);
                        break;
                    case 'responseEnd':
                        break;
                    case 'error':
                        $this->error('❌ LLM Error: '.($payload['response'] ?? 'Unknown error'));

                        return '';
                }
            } else {
                $fullResponse .= $message;
            }
        }

        return $fullResponse;
    }

    /**
     * Parse LLM response as structured JSON, fallback to plain text.
     */
    protected function parseLLMResponse($response, $fallbackTitle = 'Generated Article', $fallbackDescription = 'Generated article based on prompt.', $fallbackBody = '')
    {
        $parsed = json_decode($response, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
            $title = $parsed['title'] ?? $fallbackTitle;
            $description = $parsed['description'] ?? $fallbackDescription;
            $body = $parsed['body'] ?? $fallbackBody;
        } else {
            $title = Str::limit(strip_tags($response), 50, '...');
            $description = $fallbackDescription;
            $body = nl2br(e($response));
        }

        return [$title, $description, $body];
    }
}
