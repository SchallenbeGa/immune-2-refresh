<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WorkflowController extends Controller
{
    public function index(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $workflows = $website->workflows()->latest()->get();

        // Fetch queued workflow executions
        $queuedTasks = \App\Domains\Intelligence\Models\AiRequest::whereIn('type', ['agent_workflow_execution', 'chat_workflow_execution'])
            ->whereIn('status', ['pending', 'processing'])
            ->latest()
            ->get()
            ->map(function ($task) use ($website) {
                $data = $task->prompt ?? [];
                // Handle both agent_workflow_execution and chat_workflow_execution prompt structures
                $wfId = $data['workflow']['id'] ?? $data['workflow_id'] ?? null;
                
                if ($wfId) {
                    $workflow = \App\Domains\Intelligence\Models\Workflow::find($wfId);
                    if ($workflow && $workflow->website_id == $website->id) {
                        $task->workflow_name = $workflow->name;
                        $task->workflow_id = $workflow->id;
                        return $task;
                    }
                }
                return null;
            })->filter()->values();

        return view('builder.workflows.index', compact('website', 'workflows', 'queuedTasks'));
    }

    public function store(Request $request, Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|string',
        ]);

        $workflow = $website->workflows()->create($validated);

        return redirect()->route('builder.workflows.editor', [$website, $workflow]);
    }

    public function editor(Website $website, Workflow $workflow)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        // Fetch queued workflow executions and filter for this workflow
        // This is a bit inefficient but for MVP it works (assuming low queue volume)
        $allQueued = \App\Domains\Intelligence\Models\AiRequest::where('type', 'agent_workflow_execution')
            ->whereIn('status', ['pending', 'processing'])
            ->latest()
            ->get();

        $queuedTasks = $allQueued->filter(function ($task) use ($workflow) {
            $data = $task->prompt ?? [];

            // Check if this task belongs to the current workflow
            // Structure: { "workflow": { "id": ... } } or similar
            // Actually slv.py uses: `workflow = data.get('workflow', {})`
            // and `workflow` object usually has `id`.
            return isset($data['workflow']['id']) && $data['workflow']['id'] == $workflow->id;
        })->map(function ($task) use ($workflow) {
            $task->workflow_name = $workflow->name;
            $task->workflow_id = $workflow->id;
            return $task;
        })->values();

        // Simple View for now
        $apiToken = Auth::user()->createToken('builder-session')->plainTextToken;

        return view('builder.workflows.editor', compact('website', 'workflow', 'queuedTasks', 'apiToken'));
    }

    public function update(Request $request, Website $website, Workflow $workflow)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        // Update logic (saving into schema json column)
        $nodes = $request->input('nodes', []);

        // Save to schema column which the frontend reads
        $workflow->update([
            'schema' => json_encode(['nodes' => $nodes]),
        ]);

        return response()->json(['success' => true]);
    }

    public function createRun(Request $request)
    {
        $validated = $request->validate([
            'workflow_id' => 'required|exists:workflows,id',
            'status' => 'required|string',
        ]);

        $run = \App\Domains\Intelligence\Models\WorkflowRun::create([
            'workflow_id' => $validated['workflow_id'],
            'status' => $validated['status'],
            'started_at' => now(),
        ]);

        return response()->json(['run_id' => $run->id]);
    }

    public function logEvent(Request $request, \App\Domains\Intelligence\Models\WorkflowRun $run)
    {
        $validated = $request->validate([
            'node_id' => 'required',
            'status' => 'required|string',
            'input' => 'nullable|array',
            'output' => 'nullable|array',
            'error' => 'nullable|string',
        ]);

        $log = $run->logs()->create($validated);

        if ($validated['status'] === 'running' && !$log->started_at) {
            $log->update(['started_at' => now()]);
        } elseif (in_array($validated['status'], ['success', 'error'])) {
            $log->update(['completed_at' => now()]);
        }

        // Update run status if needed
        if ($validated['status'] === 'error') {
            $run->update(['status' => 'failed', 'completed_at' => now()]);
        }

        return response()->json(['success' => true]);
    }

    public function latestRun(Workflow $workflow)
    {
        $run = $workflow->runs()->with('logs')->latest()->first();

        if (!$run) {
            return response()->json(['run' => null]);
        }

        return response()->json(['run' => $run]);
    }

    public function stopExecution(Website $website, Workflow $workflow, $requestId)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::find($requestId);

        if (!$aiRequest) {
            return response()->json([
                'error' => 'Execution not found',
                'status' => 'not_found',
            ], 404);
        }

        $data = $aiRequest->prompt ?? [];
        $wfId = $data['workflow']['id'] ?? $data['workflow_id'] ?? null;

        if ($wfId != $workflow->id) {
            abort(403);
        }

        $aiRequest->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Execution stopped successfully',
        ]);
    }

    public function showForAgent($id)
    {
        $workflow = \App\Domains\Intelligence\Models\Workflow::findOrFail($id);
        return response()->json(['workflow' => $workflow]);
    }

    public function listForChat()
    {
        // For now, return all workflows. In a multi-tenant app, filter by user/team.
        $workflows = \App\Domains\Intelligence\Models\Workflow::latest()->get(['id', 'name']);
        return response()->json(['workflows' => $workflows]);
    }
}
