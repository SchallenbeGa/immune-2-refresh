<?php

namespace App\Http\Controllers\Api;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\Word;
use App\Domains\Identity\Models\UserProgress;
use App\Domains\Publishing\Models\Language;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GameController extends Controller
{
    // 1. Get all levels for a language
    public function levels($language_code)
    {
        $language = Language::where('code', $language_code)->firstOrFail();

        $levels = $language->levels()->get(['id', 'name', 'letters', 'xp_reward', 'theme'])
            ->map(function ($level) {
                return [
                    'id' => $level->id,
                    'name' => $level->name,
                    'words' => $level->words->pluck('word'),
                    'letters' => json_decode($level->letters), // decode JSON string
                    'xp_reward' => $level->xp_reward,
                    'theme' => $level->theme,
                ];
            });

        return response()->json([
            'language' => $language->code,
            'levels' => $levels,
        ]);
    }

    // 2. Get a specific level details (letters + words)
    public function level($id)
    {
        $level = Level::with('words:id,word')->findOrFail($id);

        return response()->json([
            'id' => $level->id,
            'name' => $level->name,
            'letters' => $level->letters,
            'theme' => $level->theme,
            'xp_reward' => $level->xp_reward,
            'words' => $level->words->pluck('word'), // only word strings
        ]);
    }

    // 3. Submit a found word for the current user
    public function saveProgress(Request $request)
    {
        $request->validate([
            'level_id' => 'required|exists:levels,id',
            'lang' => 'required|string',
        ]);

        $user = Auth::user();
        $level = Level::findOrFail($request->level_id);

        // Get language
        $lang = Language::where('code', $request->lang)->firstOrFail();

        // Get or create user progress for this language
        $progress = UserProgress::firstOrCreate(
            ['user_id' => $user->id, 'language_id' => $lang->id],
            ['xp' => 0, 'current_level_id' => $level->id]
        );

        // Add XP from completed level
        $progress->xp += $level->xp_reward;

        // Find next level in this language
        $nextLevel = Level::where('language_id', $lang->id)
            ->where('id', '>', $level->id)
            ->orderBy('id')
            ->first();

        // Update current level to next level if exists
        if ($nextLevel) {
            $progress->current_level_id = $nextLevel->id;
        }

        // Save progress
        $progress->save();

        // Return response
        return response()->json([
            'success' => true,
            'total_xp' => $progress->xp,
            'next_level_id' => $progress->current_level_id,
        ]);

    }

    // 4. Get user progress for a language
    public function progress($language_code)
    {
        $language = Language::where('code', $language_code)->firstOrFail();
        $user = Auth::guard('sanctum')->user();

        // Try to find existing progress
        $progress = UserProgress::where('user_id', $user->id)
            ->where('language_id', $language->id)
            ->first();

        // If no progress exists, create it
        if (! $progress) {
            // Get the first level of this language
            $firstLevel = Level::where('language_id', $language->id)
                ->orderBy('id')
                ->first();

            $progress = UserProgress::create([
                'user_id' => $user->id,
                'language_id' => $language->id,
                'current_level_id' => $firstLevel ? $firstLevel->id : null,
                'xp' => 0,
            ]);
        }

        return response()->json([
            'language' => $language->code,
            'progress' => $progress,
        ]);
    }

    public function leaderboard($language_code)
    {
        $language = Language::where('code', $language_code)->firstOrFail();

        // Get top 50 users by XP in this language
        $entries = UserProgress::where('language_id', $language->id)
            ->with('user:id,name')
            ->orderByDesc('xp')
            ->take(50)
            ->get()
            ->map(function ($progress, $index) {
                return [
                    'id' => $progress->user->id,
                    'name' => $progress->user->name,
                    'xp' => $progress->xp,
                    'current_level_id' => $progress->current_level_id,
                    'rank' => $index + 1,
                ];
            });

        // Optional: get the current authenticated user rank
        $userRank = null;
        if ($user = auth()->user()) {
            $userRank = UserProgress::where('language_id', $language->id)
                ->where('xp', '>', $user->progresses()->where('language_id', $language->id)->first()?->xp ?? 0)
                ->count() + 1;
        }

        return response()->json([
            'entries' => $entries,
            'user_rank' => $userRank,
        ]);
    }
}
