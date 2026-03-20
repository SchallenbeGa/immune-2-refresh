<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Domains\Publishing\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Show the article data for internal services (e.g., Python Backend).
     */
    public function show(int $id): JsonResponse
    {
        $article = Article::with('translations')->findOrFail($id);
        
        return response()->json([
            'article' => [
                'id' => $article->id,
                'title' => $article->title,
                'content' => $article->content, // JSON blocks
                'translations' => $article->translations->map(function($t) {
                    return [
                        'lang' => $t->lang,
                        'title' => $t->title,
                        'content' => $t->body, // Rendered HTML/Text as expected by Python
                    ];
                })
            ]
        ]);
    }

    /**
     * Update the video path for an article translation.
     */
    public function updateVideoPath(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'video_path' => 'required|string',
            'lang' => 'required|string',
        ]);

        $article = Article::findOrFail($id);
        $translation = $article->translation($request->lang);

        if ($translation) {
            $translation->update([
                'video_path' => $request->video_path
            ]);
            return response()->json(['status' => 'success']);
        }

        return response()->json(['error' => 'Translation not found'], 404);
    }
}
