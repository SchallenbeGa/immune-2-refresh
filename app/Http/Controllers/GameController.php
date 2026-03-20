<?php

namespace App\Http\Controllers;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\Word;
use App\Domains\Identity\Models\UserProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GameController extends Controller
{
    /**
     * Get a random level for the user's language
     */
    public function getLevel(Request $request)
    {
        $user = Auth::user();
        $languageCode = $request->input('lang', app()->getLocale());

        // Get user's progress or create new
        $progress = UserProgress::firstOrCreate([
            'user_id' => $user->id,
            'language_id' => \App\Domains\Publishing\Models\Language::where('code', $languageCode)->first()?->id ?? 1,
        ], [
            'xp' => 0,
        ]);

        // Get current level or random level
        $level = $progress->currentLevel ?? Level::where('language_id', $progress->language_id)
            ->inRandomOrder()
            ->first();

        if (! $level) {
            return response()->json(['error' => 'No levels available'], 404);
        }

        // Load words for this level
        $level->load('words');

        return response()->json([
            'level' => [
                'id' => $level->id,
                'name' => $level->name,
                'theme' => $level->theme,
                'letters' => $level->letters,
                'xp_reward' => $level->xp_reward,
                'total_words' => $level->words->count(),
            ],
            'progress' => [
                'xp' => $progress->xp,
                'current_level_id' => $progress->current_level_id,
            ],
        ]);
    }

    /**
     * Validate a submitted word
     */
    public function validateWord(Request $request)
    {
        $request->validate([
            'word' => 'required|string',
            'level_id' => 'required|exists:levels,id',
            'path' => 'required|array',
        ]);

        $word = strtoupper($request->input('word'));
        $levelId = $request->input('level_id');
        $path = $request->input('path');

        // Get level
        $level = Level::with('words')->findOrFail($levelId);

        // Ensure letters is an array (handle double-encoded JSON)
        $letters = $level->letters;
        if (is_string($letters)) {
            $letters = json_decode($letters, true);
        }

        // Check if word exists in this level
        $validWord = $level->words()->where('word', $word)->first();

        if (! $validWord) {
            return response()->json([
                'valid' => false,
                'message' => 'Word not found in dictionary',
            ]);
        }

        // Validate path (ensure letters are adjacent)
        if (! $this->isValidPath($path, $letters)) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid path - letters must be adjacent',
            ]);
        }

        // Award XP
        $xp = strlen($word) * 10; // 10 XP per letter

        $user = Auth::user();
        $progress = UserProgress::where('user_id', $user->id)
            ->where('language_id', $level->language_id)
            ->first();

        if ($progress) {
            $progress->increment('xp', $xp);
        }

        return response()->json([
            'valid' => true,
            'word' => $word,
            'xp' => $xp,
            'total_xp' => $progress?->xp ?? 0,
            'message' => 'Great find! +'.$xp.' XP',
        ]);
    }

    /**
     * Validate that the path represents adjacent cells
     */
    private function isValidPath(array $path, array $letters): bool
    {
        $gridSize = (int) sqrt(count($letters));

        for ($i = 0; $i < count($path) - 1; $i++) {
            $current = $path[$i];
            $next = $path[$i + 1];

            $currentRow = (int) floor($current / $gridSize);
            $currentCol = $current % $gridSize;
            $nextRow = (int) floor($next / $gridSize);
            $nextCol = $next % $gridSize;

            $rowDiff = abs($currentRow - $nextRow);
            $colDiff = abs($currentCol - $nextCol);

            // Check if adjacent (including diagonals)
            if ($rowDiff > 1 || $colDiff > 1) {
                return false;
            }

            // Can't use the same cell twice
            if ($current === $next) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get leaderboard
     */
    public function leaderboard(Request $request)
    {
        $languageCode = $request->input('lang', app()->getLocale());
        $languageId = \App\Domains\Publishing\Models\Language::where('code', $languageCode)->first()?->id ?? 1;

        $topPlayers = UserProgress::where('language_id', $languageId)
            ->with('user:id,username,email')
            ->orderBy('xp', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($progress) {
                return [
                    'username' => $progress->user->username ?? $progress->user->email,
                    'xp' => $progress->xp,
                ];
            });

        return response()->json(['leaderboard' => $topPlayers]);
    }
}
