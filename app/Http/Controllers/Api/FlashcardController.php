<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Domains\Arcade\Models\Word;
use App\Domains\Arcade\Models\Level;
use App\Domains\Publishing\Models\Language;

class FlashcardController extends Controller
{
    public function words(Request $request)
    {
        $lang = $request->query('lang');
        $targetLang = $request->query('target_lang');
        $theme = $request->query('theme');

        if (!$lang || !$targetLang) {
            return response()->json(['error' => 'Missing lang or target_lang parameters'], 400);
        }

        $allWords = $this->getWordsList($lang, $targetLang, $theme);

        return response()->json([
            'words' => $allWords,
        ]);
    }

    public function download(Request $request)
    {
        $lang = $request->query('lang');
        $targetLang = $request->query('target_lang');
        $theme = $request->query('theme');

        if (!$lang || !$targetLang) {
            return redirect()->back()->with('error', 'Missing language parameters');
        }

        $allWords = $this->getWordsList($lang, $targetLang, $theme);

        $content = 'Source (' . strtoupper($lang) . ') - Target (' . strtoupper($targetLang) . ")\n";
        $content .= "----------------------------------------\n";

        foreach ($allWords as $item) {
            $content .= str_pad($item['word'], 20) . ' - ' . $item['translation'] . "\n";
        }

        $filename = "flashcards_{$lang}_{$targetLang}" . ($theme ? "_{$theme}" : '') . '.txt';

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    private function getWordsList($langCode, $targetLangCode, $theme)
    {
        $language = Language::where('code', $langCode)->first();
        $targetLanguage = Language::where('code', $targetLangCode)->first();

        if (!$language || !$targetLanguage) {
            return [];
        }

        // 1. Build a translation map based on Global Order (Seeder guarantee)
        // This ensures Word A (index i in Source) maps to Word B (index i in Target)
        // regardless of which subset (theme) they happen to fall into.
        $sourceWordsAll = Word::where('language_id', $language->id)->orderBy('id')->get();
        $targetWordsAll = Word::where('language_id', $targetLanguage->id)->orderBy('id')->get();

        $translationMap = [];
        foreach ($sourceWordsAll as $index => $w) {
            if (isset($targetWordsAll[$index])) {
                $translationMap[$w->id] = $targetWordsAll[$index]->word;
            }
        }

        // 2. Fetch the specific words we want to display (Filtered by Theme)
        $query = Word::where('language_id', $language->id)->orderBy('id');

        // Filter by theme if specified
        if ($theme) {
            $query->whereHas('levels', function ($q) use ($theme) {
                $q->where('theme', $theme);
            });
        }

        $displayWords = $query->with('levels:id,theme')->get();

        $allWords = [];

        foreach ($displayWords as $word) {
            $wordTheme = $theme ?? ($word->levels->first()->theme ?? null);

            $allWords[] = [
                'word' => $word->word,
                'translation' => $translationMap[$word->id] ?? $word->word,
                'theme' => $wordTheme,
            ];
        }

        return $allWords;
    }

    /**
     * Generate and save words from AI workflow
     *
     * POST /api/words/generate
     * {
     *   "theme": "travel",
     *   "difficulty": "medium",
     *   "words": [
     *     {"en": "AIRPORT", "fr": "AEROPORT", "es": "AEROPUERTO", "de": "FLUGHAFEN", "it": "AEROPORTO"}
     *   ]
     * }
     */
    public function generate(Request $request)
    {
        $request->validate([
            'theme' => 'required|string|max:50',
            'difficulty' => 'nullable|string|in:easy,medium,hard',
            'words' => 'required|array|min:1',
            'words.*.en' => 'required|string',
        ]);

        $theme = strtolower($request->input('theme'));
        $difficulty = $request->input('difficulty', 'medium');
        $wordsData = $request->input('words');
        $languages = ['en', 'fr', 'es', 'de', 'it'];

        // Get language IDs
        $languageIds = [];
        foreach ($languages as $code) {
            $lang = \App\Domains\Publishing\Models\Language::where('code', $code)->first();
            if ($lang) {
                $languageIds[$code] = $lang->id;
            }
        }

        if (empty($languageIds)) {
            return response()->json(['error' => 'No languages found in database'], 500);
        }

        $createdWords = [];
        $wordIds = []; // Track word IDs per language for level association

        // Create words for each language
        foreach ($wordsData as $wordSet) {
            foreach ($languages as $langCode) {
                if (!isset($languageIds[$langCode])) {
                    continue;
                }

                $wordText = strtoupper($wordSet[$langCode] ?? $wordSet['en']); // Fallback to EN

                // Check if word already exists
                $existing = \App\Domains\Arcade\Models\Word::where('word', $wordText)
                    ->where('language_id', $languageIds[$langCode])
                    ->first();

                if (!$existing) {
                    $word = \App\Domains\Arcade\Models\Word::create([
                        'word' => $wordText,
                        'language_id' => $languageIds[$langCode],
                    ]);
                    $wordIds[$langCode][] = $word->id;
                    $createdWords[] = ['lang' => $langCode, 'word' => $wordText];
                } else {
                    $wordIds[$langCode][] = $existing->id;
                }
            }
        }

        // Create a Level for this theme (one per language)
        $levelsCreated = [];
        foreach ($languages as $langCode) {
            if (!isset($languageIds[$langCode]) || empty($wordIds[$langCode] ?? [])) {
                continue;
            }

            // Generate letters array from words
            $letters = [];
            foreach ($wordIds[$langCode] as $wordId) {
                $word = \App\Domains\Arcade\Models\Word::find($wordId);
                if ($word) {
                    $letters = array_merge($letters, str_split($word->word));
                }
            }
            $letters = array_values(array_unique($letters));

            // Create or find level
            $levelName = ucfirst($theme) . ' - ' . strtoupper($langCode);
            $level = \App\Domains\Arcade\Models\Level::firstOrCreate(
                ['name' => $levelName, 'language_id' => $languageIds[$langCode]],
                [
                    'theme' => $theme,
                    'letters' => $letters,
                    'xp_reward' => $difficulty === 'hard' ? 30 : ($difficulty === 'medium' ? 20 : 10),
                ]
            );

            // Attach words to level
            $difficultyValue = $difficulty === 'hard' ? 3 : ($difficulty === 'medium' ? 2 : 1);
            foreach ($wordIds[$langCode] as $wordId) {
                if (!$level->words()->where('word_id', $wordId)->exists()) {
                    $level->words()->attach($wordId, ['difficulty' => $difficultyValue]);
                }
            }

            $levelsCreated[] = $levelName;
        }

        return response()->json([
            'success' => true,
            'theme' => $theme,
            'words_created' => count($createdWords),
            'levels_created' => $levelsCreated,
            'message' => count($createdWords) . ' new words added to theme "' . $theme . '"',
        ]);
    }
}

