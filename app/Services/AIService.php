<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;

class AIService
{
    /**
     * Enhance the given text to improve clarity, grammar, and SEO.
     */
    public function enhanceArticle(string $title, string $content): array
    {
        $prompt = "You are an expert editor. Please enhance the following article content for better clarity, engagement, and SEO. \n\n" .
            'Title: ' . $title . "\n" .
            "Content:\n" . $content . "\n\n" .
            "Please return the result as a strict JSON object with 'title' (can be slightly tweaked if needed) and 'content' (HTML formatted) keys. Do NOT wrap the JSON in markdown code blocks.";

        $text = $this->generateContentWithFallback($prompt);

        // Clean up markdown code blocks if present
        $text = str_replace(['```json', '```'], '', $text);

        $data = json_decode($text, true);

        return [
            'title' => $data['title'] ?? $title,
            'content' => $data['content'] ?? $content,
        ];
    }

    /**
     * Generate a new article based on a topic.
     */
    public function generateArticle(string $topic, string $intent = 'informational'): array
    {
        $prompt = 'Act as a Senior SEO Copywriter. Write a comprehensive, highly engaging article about: ' . $topic . ".\n" .
            'Search Intent: ' . $intent . ".\n" .
            "Requirements:\n" .
            "- Catchy Title (H1 equivalent)\n" .
            "- Clear structure using HTML tags <h2> and <h3> for subheadings.\n" .
            "- Short, punchy paragraphs <p>.\n" .
            "- Bullet points <ul><li> where appropriate.\n" .
            "- Conclusion section.\n" .
            "- Optimize for Featured Snippets (clear answers near top).\n\n" .
            "Return STRICT JSON ONLY. No markdown, no conversational text, no filler. Format:\n" .
            "{\n" .
            "  \"title\": \"...\",\n" .
            "  \"description\": \"...\",\n" .
            "  \"content\": \"<p>...</p>\"\n" .
            '}';

        $text = $this->generateContentWithFallback($prompt);

        return $this->parseJson($text);
    }

    /**
     * Audit an article for SEO, E-E-A-T, and Search Intent.
     */
    public function auditArticle(string $title, string $content, ?string $keyword = null): array
    {
        $keywordContext = $keyword ? "Target Keyword: $keyword" : 'Target Keyword: Identify the most likely primary keyword.';

        $prompt = "You are an expert SEO Strategist & Content Auditor. Audit this article.\n" .
            "$keywordContext\n" .
            "Title: $title\n" .
            'Body Snippet (first 1000 chars): ' . substr($content, 0, 1000) . "...\n\n" .
            "Analyze and return a STRICT JSON object with:\n" .
            "- 'seo_score': (0-100)\n" .
            "- 'search_intent': ('informational', 'commercial', 'transactional', 'navigational')\n" .
            "- 'primary_keyword': (Detected or Validated)\n" .
            "- 'missing_topics': (List of sub-topics to cover for semantic completion)\n" .
            "- 'improvement_tips': (List of actionable content upgrades for E-E-A-T)\n" .
            "- 'monetization_potential': (0-100)\n" .
            "- 'suggested_monetization_type': ('none', 'ads', 'affiliate', 'lead_gen', 'product')\n" .
            'Do NOT wrap in markdown.';

        $text = $this->generateContentWithFallback($prompt);

        return $this->parseJson($text);
    }

    /**
     * Generate a content strategy based on a topic or trend.
     */
    public function generateContentStrategy(string $topic): array
    {
        $prompt = "You are an SEO Content Stategist. Create a content cluster plan for the topic: '$topic'.\n" .
            "Focus on 'Commercial' and 'Transactional' intent to drive revenue.\n" .
            "Return a strictly valid JSON array of objects. Each object must have:\n" .
            "- 'title': (Click-worthy, SEO optimized)\n" .
            "- 'intent': ('commercial' or 'transactional')\n" .
            "- 'target_keyword': (Primary keyword)\n" .
            "- 'target_persona': (e.g., 'Beginner Developer', 'CTO')\n" .
            'Generate at least 5 ideas. Do NOT wrap in markdown.';

        $text = $this->generateContentWithFallback($prompt);

        return $this->parseJson($text);
    }

    /**
     * Translate content to a target language.
     */
    public function translateContent(string $content, string $targetLang, string $sourceLang = 'en'): array
    {
        $prompt = "You are a professional translator. Translate the following content from $sourceLang to $targetLang.\n" .
            "IMPORTANT:\n" .
            "- Maintain ALL HTML tags (<p>, <h2>, <ul>, etc.) exactly as they are.\n" .
            "- Do not translate class names or IDs.\n" .
            "- Return a STRICT JSON object with:\n" .
            "  - 'title': (Translated Title)\n" .
            "  - 'content': (Translated HTML Body)\n" .
            "  - 'description': (Translated Meta Description)\n\n" .
            "CRITICAL: Properly escape all double quotes (\") within the HTML content as (\\\") to ensure valid JSON.\n" .
            "Content to Translate:\n" . $content . "\n\n" .
            'Do NOT wrap the JSON in markdown.';

        $text = $this->generateContentWithFallback($prompt);

        return $this->parseJson($text);
    }

    /**
     * Expand existing article content.
     */
    public function expandArticle(string $title, string $content): array
    {
        $prompt = "Act as a Senior Editor. Rewrite and EXPAND the following article. Your goal is to increase depth, add new sections, examples, and make the content significantly more comprehensive (approx 50-100% longer).\n" .
            "IMPORTANT:\n" .
            "- Maintain HTML structure (use <h2>, <h3>, <p>, <ul>).\n" .
            "- Keep the same tone but make it more authoritative.\n" .
            "- Return a STRICT JSON object with:\n" .
            "  - 'title': (Enhanced Title)\n" .
            "  - 'content': (Expanded HTML Body)\n" .
            "  - 'description': (Updated Meta Description)\n\n" .
            "Original Title: $title\n" .
            "Original Content:\n" . $content . "\n\n" .
            'Do NOT wrap the JSON in markdown.';

        $text = $this->generateContentWithFallback($prompt);

        return $this->parseJson($text);
    }

    /**
     * Generate content with fallback strategy (Gemini -> Ollama).
     */
    private function generateContentWithFallback(string $prompt): string
    {
        try {
            $result = Gemini::generativeModel(model: 'gemini-2.0-flash')->generateContent($prompt);
            $text = $result->text();
            $this->logConversation($prompt, $text, 'gemini-2.0-flash');

            return $text;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Gemini failed ({$e->getMessage()}). Attempting fallback to Ollama...");

            // Default to true for fallback if not explicitly disabled
            if (config('services.ollama.enabled', true)) {
                return $this->callOllama($prompt);
            }
            throw $e;
        }
    }

    private function callOllama(string $prompt): string
    {
        $baseUrl = config('services.ollama.base_url', 'http://localhost:11434');
        // Default to gemma3:latest as per user request
        $model = config('services.ollama.model', 'gemma3:latest');

        \Illuminate\Support\Facades\Log::info("Calling Ollama with model: $model");

        // Local inference can be slow, increase timeout to 10 minutes
        $response = \Illuminate\Support\Facades\Http::timeout(600)->post("$baseUrl/api/generate", [
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
            'format' => 'json',
            'options' => [
                'temperature' => 0.7,
            ],
        ]);

        if ($response->failed()) {
            throw new \Exception('Ollama request failed: ' . $response->body());
        }

        $responseText = $response->json('response');

        $this->logConversation($prompt, $responseText, $model);

        // Clean up any potential markdown code blocks if the model outputs them despite 'format' => 'json'
        return str_replace(['```json', '```'], '', $responseText);
    }

    private function parseJson(string $text): array
    {
        // Remove Markdown code blocks
        $text = str_replace(['```json', '```'], '', $text);

        // Use Regex to find the first JSON object or array
        if (preg_match('/\{(?:[^{}]|(?R))*\}/s', $text, $matches)) {
            $text = $matches[0];
        } elseif (preg_match('/\[(?:[^\[\]]|(?R))*\]/s', $text, $matches)) {
            $text = $matches[0];
        }

        // Attempt to clean up common JSON formatting issues from LLMs
        // 1. Remove Markdown code blocks again just in case
        $text = str_replace(['```json', '```'], '', $text);

        // 2. Aggressively strip system newlines/control characters which break JSON
        $text = str_replace(["\r", "\n", "\t"], ' ', $text);

        // 3. Ensure UTF-8
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // 4. Decode with error ignoring for invalid UTF8 sequences
        $decoded = json_decode($text, true, 512, JSON_INVALID_UTF8_IGNORE);

        if (json_last_error() !== JSON_ERROR_NONE) {
            \Illuminate\Support\Facades\Log::error('JSON Decode Error: ' . json_last_error_msg() . ' | Text: ' . substr($text, 0, 1000));

            // Dump full response to file for debugging
            file_put_contents(storage_path('logs/last_failed_ai_response.txt'), $text);

            // Last ditch: sometimes brace is missing at very end
            if (!str_ends_with(trim($text), '}')) {
                $text .= '}';
                $decoded = json_decode($text, true, 512, JSON_INVALID_UTF8_IGNORE);
            }
        }

        return $decoded ?? [];
    }

    private function logConversation(string $prompt, string $response, string $model)
    {
        $logPath = storage_path('logs/seo_conversation.log');
        $timestamp = now()->toDateTimeString();
        $separator = str_repeat('-', 50);

        $entry = "\n$separator\n" .
            "[$timestamp] Model: $model\n" .
            "$separator\n" .
            "PROMPT:\n$prompt\n\n" .
            "RESPONSE:\n$response\n";

        file_put_contents($logPath, $entry, FILE_APPEND);
    }
}
