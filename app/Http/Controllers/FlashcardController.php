<?php

namespace App\Http\Controllers;

use App\Domains\Arcade\Models\Word;
use App\Domains\Publishing\Models\Language;
use Illuminate\Http\Request;

class FlashcardController extends Controller
{
    /**
     * Show flashcard page
     */
    public function index()
    {
        $languages = Language::all();

        return view('flashcards.index', [
            'languages' => $languages,
            'page_title' => 'Flashcards —',
        ]);
        return view('flashcards.index', [
            'languages' => $languages,
            'page_title' => 'Flashcards —',
        ]);
    }

    /**
     * Show writing game page
     */
    public function writingGame()
    {
        $languages = Language::all();

        return view('components.writing-game', [
            'languages' => $languages,
            'page_title' => 'Writing Game —',
        ]);
    }

    public function generateTTS(Request $request)
    {
        $text = $request->input('text');
        $lang = $request->input('lang', app()->getLocale());

        if (!$text) {
            return response()->json(['error' => 'Text is required'], 400);
        }

        // Try 'Generic TTS' first, fallback to 'Generate Article Audio' if missing (though we just created it)
        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Generic TTS')
            ->orWhere('name', 'Generate Article Audio')
            ->orderByRaw("CASE WHEN name = 'Generic TTS' THEN 1 ELSE 2 END")
            ->first();

        if (!$workflow) {
            return response()->json(['error' => 'TTS Workflow not found'], 500);
        }

        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'chat_workflow_execution',
            'status' => 'pending',
            'prompt' => [
                'workflow_id' => $workflow->id,
                'message' => 'Generate TTS',
                'conversation_id' => 'tts_' . uniqid(),
                'user_id' => auth()->id() ?: 1,
                'content' => $text,
                'inputs' => [
                    'content' => $text,
                    'lang' => $lang
                ]
            ],
            'result' => ['progress' => 0]
        ]);

        return response()->json(['requestId' => $aiRequest->id]);
    }

    public function statusTTS($requestId)
    {
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::find($requestId);
        if (!$aiRequest) {
            return response()->json(['error' => 'Request not found'], 404);
        }

        if ($aiRequest->status === 'completed' || $aiRequest->status === 'success') {
            $res = is_string($aiRequest->result) ? json_decode($aiRequest->result, true) : $aiRequest->result;

            // Try different possible keys for the audio output
            $url = $res['audio_url'] ?? $res['output_file'] ?? $res['audio_path'] ?? null;

            return response()->json([
                'status' => 'completed',
                'url' => $url
            ]);
        }

        if ($aiRequest->status === 'failed') {
            return response()->json(['status' => 'failed', 'error' => 'Generation failed']);
        }

        return response()->json(['status' => 'processing', 'progress' => $aiRequest->result['progress'] ?? 0]);
    }

    /**
     * Get words for flashcards
     */
    public function getWords(Request $request)
    {
        $languageCode = $request->input('lang', app()->getLocale());
        $theme = $request->input('theme', null);

        $language = Language::where('code', $languageCode)->first();

        if (!$language) {
            return response()->json(['error' => 'Language not found'], 404);
        }

        // Get words for source language, ordered by ID
        $query = Word::where('language_id', $language->id)->orderBy('id');

        // Filter by theme if specified
        if ($theme) {
            $query->whereHas('levels', function ($q) use ($theme) {
                $q->where('theme', $theme);
            });
        }

        $sourceWords = $query->with('levels:id,theme')->get();

        // Get target translation language
        $targetLangCode = $request->input('target_lang', 'en');
        $targetLanguage = Language::where('code', $targetLangCode)->first();

        // Get words for target language, ordered by ID
        $targetWords = collect();
        if ($targetLanguage) {
            $targetQuery = Word::where('language_id', $targetLanguage->id)->orderBy('id');

            if ($theme) {
                $targetQuery->whereHas('levels', function ($q) use ($theme) {
                    $q->where('theme', $theme);
                });
            }

            $targetWords = $targetQuery->get();
        }

        // Map source words to target words by index
        $words = $sourceWords->map(function ($word, $index) use ($targetWords, $targetLanguage) {
            $translation = null;

            // Try to find matching word at same index
            if ($targetLanguage && isset($targetWords[$index])) {
                $translation = $targetWords[$index]->word;
            }

            return [
                'id' => $word->id,
                'word' => $word->word,
                'translation' => $translation ?? $word->word, // Fallback to same word if no translation
                'translation_language' => $targetLanguage?->code ?? 'en',
                'themes' => $word->levels->pluck('theme')->unique()->values(),
            ];
        });

        return response()->json([
            'words' => $words,
            'total' => $words->count(),
        ]);
    }
}
