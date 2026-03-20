<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class ArticleGenerationController extends Controller
{
    public function generate(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'prompt' => 'required|string|min:10',
        ]);

        $userId = $request->input('user_id');
        $prompt = $request->input('prompt');

        try {
            Artisan::call('article:generate', [
                'user_id' => $userId,
                '--prompt' => $prompt,
            ]);

            return response()->json(['message' => 'Article generation triggered successfully']);
        } catch (\Exception $e) {
            Log::error('Article generation failed', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Failed to generate article'], 500);
        }
    }
}
