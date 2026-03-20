<?php

namespace App\Http\Controllers\Api;

use App\Domains\Intelligence\Models\SceneAgent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InternalAgentController extends Controller
{
    /**
     * Update agent state from internal workflow.
     * Protected by X-Internal-Secret.
     */
    public function updateState(Request $request, $id)
    {
        // Verify internal service token
        if ($request->header('X-Internal-Secret') !== config('services.immune.internal_token')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $agent = SceneAgent::find($id);
        if (!$agent) {
            return response()->json(['error' => 'Agent not found'], 404);
        }

        $updates = $request->validate([
            'stats' => 'sometimes|array',
            'state' => 'sometimes|array',
            'mood' => 'sometimes|array',
            'dna' => 'sometimes|array',
        ]);

        $config = $agent->config ?? [];

        foreach (['stats', 'state', 'mood', 'dna'] as $key) {
            if (isset($updates[$key])) {
                $config[$key] = array_merge($config[$key] ?? [], $updates[$key]);
            }
        }

        $agent->config = $config;
        $agent->save();

        Log::info("Agent {$agent->name} updated by Evolution Protocol", ['updates' => $updates]);

        return response()->json(['status' => 'success']);
    }
}
