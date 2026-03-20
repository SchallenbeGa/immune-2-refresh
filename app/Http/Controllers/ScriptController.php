<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\Script;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ScriptController extends Controller
{
    public function generate(Request $request)
    {
        $request->validate(['prompt' => 'required|string']);
        $prompt = $request->input('prompt');

        $response = Http::withToken(config('services.openai.api_key'))->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4',
            'messages' => [['role' => 'user', 'content' => "Write a Python script to: $prompt"]],
            'temperature' => 0.2,
        ]);

        $code = $response->json()['choices'][0]['message']['content'];

        $script = Script::create([
            'user_id' => auth()->id(),
            'prompt' => $prompt,
            'code' => $code,
            'title' => substr($prompt, 0, 100),
            'language' => 'python',
        ]);

        return response()->json($script);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string',
        ]);

        $script = Script::create([
            'user_id' => auth()->id(),
            'title' => $request->input('title'),
            'code' => $request->input('code'),
            'language' => 'python',
        ]);

        return response()->json($script);
    }
}
