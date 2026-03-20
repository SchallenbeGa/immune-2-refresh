<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StandaloneWorkflowController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Fetch workflows not attached to any website that belong to the user
        $workflows = Workflow::where('user_id', $user->id)
            ->whereNull('website_id')
            ->latest()
            ->get();

        // Fetch websites belonging to the user (for Website Agents)
        $websites = \App\Domains\Publishing\Models\Website::where('user_id', $user->id)->get();

        // Fetch queued workflow executions for standalone workflows
        $queuedTasks = \App\Domains\Intelligence\Models\AiRequest::whereIn('type', ['agent_workflow_execution', 'chat_workflow_execution'])
            ->whereIn('status', ['pending', 'processing'])
            ->latest()
            ->get()
            ->map(function ($task) use ($user) {
                $data = $task->prompt ?? [];
                if (is_string($data)) {
                    $data = json_decode($data, true) ?? [];
                }
                
                // Handle both agent_workflow_execution and chat_workflow_execution prompt structures
                $wfId = $data['workflow']['id'] ?? $data['workflow_id'] ?? $data['workflow']['workflow_id'] ?? null;

                if ($wfId) {
                    $workflow = Workflow::find($wfId);
                    if ($workflow && $workflow->user_id == $user->id) {
                        $task->workflow_name = $workflow->name;
                        $task->workflow_id = $workflow->id;
                        return $task;
                    }
                }
                
                // Fallback for chat triage or specific types if workflow not found
                if ($task->type === 'chat_workflow_execution') {
                    $task->workflow_name = "Chat Workflow";
                    $task->workflow_id = $wfId; // May be null but included for link safety if possible
                    return $task;
                }

                return null;
            })->filter()->values();

        return view('workflows.index', compact('workflows', 'queuedTasks', 'websites') + ['navbar_active' => 'workflows']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|string',
            'template' => 'nullable|string',
        ]);

        $workflow = Workflow::create([
            'name' => $validated['name'],
            'trigger_type' => $validated['trigger_type'],
            'website_id' => null,
            'user_id' => Auth::id(),
            'is_active' => true,
        ]);

        // Handle Templates
        if (!empty($validated['template'])) {
            $this->applyTemplate($workflow, $validated['template']);
        }

        return redirect()->route('workflows.editor', $workflow);
    }

    private function applyTemplate(Workflow $workflow, string $template)
    {
        $nodes = [];
        $connections = [];

        // Helper to generate simple IDs
        $id = function ($suffix) {
            return 'node_' . uniqid() . '_' . $suffix;
        };

        switch ($template) {
            case 'scraper':
                $triggerId = $id('trigger');
                $httpId = $id('http');
                $extractId = $id('extract');

                $nodes = [
                    [
                        'id' => $triggerId,
                        'type' => 'trigger',
                        'label' => 'Webhook',
                        'position' => ['x' => 100, 'y' => 50],
                        'data' => [],
                    ],
                    [
                        'id' => $httpId,
                        'type' => 'action',
                        'label' => 'URL Scraper',
                        'position' => ['x' => 100, 'y' => 200],
                        'data' => ['scraper_url' => 'https://example.com'],
                    ],
                    [
                        'id' => $extractId,
                        'type' => 'action',
                        'label' => 'AI Generation',
                        'position' => ['x' => 100, 'y' => 350],
                        'data' => ['model' => 'gemma3:latest'],
                    ],
                ];

                $connections = [
                    ['id' => 'c1', 'from' => $triggerId, 'to' => $httpId],
                    ['id' => 'c2', 'from' => $httpId, 'to' => $extractId],
                ];
                break;

            case 'summarizer':
                $triggerId = $id('trigger');
                $aiId = $id('ai');
                $emailId = $id('email');

                $nodes = [
                    [
                        'id' => $triggerId,
                        'type' => 'trigger',
                        'label' => 'Webhook',
                        'position' => ['x' => 100, 'y' => 50],
                        'data' => [],
                    ],
                    [
                        'id' => $aiId,
                        'type' => 'action',
                        'label' => 'AI Generation',
                        'position' => ['x' => 100, 'y' => 200],
                        'data' => ['model' => 'gemma3:latest'], // Prompt would be input
                    ],
                    [
                        'id' => $emailId,
                        'type' => 'action',
                        'label' => 'Send Email',
                        'position' => ['x' => 100, 'y' => 350],
                        'data' => [],
                    ],
                ];

                $connections = [
                    ['id' => 'c1', 'from' => $triggerId, 'to' => $aiId],
                    ['id' => 'c2', 'from' => $aiId, 'to' => $emailId],
                ];
                break;

            case 'conversation':
                $triggerId = $id('trigger');
                $ai1Id = $id('ai1');
                $ai2Id = $id('ai2');
                $ai3Id = $id('ai3');
                $ai4Id = $id('ai4');

                $nodes = [
                    [
                        'id' => $triggerId,
                        'type' => 'trigger',
                        'label' => 'Manual Trigger',
                        'position' => ['x' => 100, 'y' => 50],
                        'data' => [],
                    ],
                    [
                        'id' => $ai1Id,
                        'type' => 'action',
                        'label' => 'AI 1 (Optimist)',
                        'position' => ['x' => 100, 'y' => 200],
                        'data' => [
                            'model' => 'gemma3:latest',
                            'system_prompt' => 'You are an optimistic AI. You always find the bright side of things. Start the conversation by proposing a cool futuristic topic.',
                        ],
                    ],
                    [
                        'id' => $ai2Id,
                        'type' => 'action',
                        'label' => 'AI 2 (Skeptic)',
                        'position' => ['x' => 100, 'y' => 350],
                        'data' => [
                            'model' => 'gemma3:latest',
                            'system_prompt' => 'You are a skeptical AI. You question everything and look for potential flaws. Respond to the previous statement.',
                        ],
                    ],
                    [
                        'id' => $ai3Id,
                        'type' => 'action',
                        'label' => 'AI 1 (Rebuttal)',
                        'position' => ['x' => 100, 'y' => 500],
                        'data' => [
                            'model' => 'gemma3:latest',
                            'system_prompt' => 'You are an optimistic AI. Respond to the skepticism with a hopeful perspective.',
                        ],
                    ],
                    [
                        'id' => $ai4Id,
                        'type' => 'action',
                        'label' => 'AI 2 (Conclusion)',
                        'position' => ['x' => 100, 'y' => 650],
                        'data' => [
                            'model' => 'gemma3:latest',
                            'system_prompt' => 'You are a skeptical AI. Conclude the conversation, perhaps agreeing to disagree or finding a middle ground.',
                        ],
                    ],
                ];

                $connections = [
                    ['id' => 'c1', 'from' => $triggerId, 'to' => $ai1Id],
                    ['id' => 'c2', 'from' => $ai1Id, 'to' => $ai2Id],
                    ['id' => 'c3', 'from' => $ai2Id, 'to' => $ai3Id],
                    ['id' => 'c4', 'from' => $ai3Id, 'to' => $ai4Id],
                ];
                break;
        }

        $workflow->update([
            'schema' => [
                'nodes' => $nodes,
                'connections' => $connections,
            ],
        ]);
    }

    public function editor(Workflow $workflow)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        if ($workflow->website_id !== null) {
            // Redirect to builder editor if it belongs to a website
            return redirect()->route('builder.workflows.editor', [$workflow->website, $workflow]);
        }

        // Fetch queued workflow executions and filter for this workflow
        $tasks = \App\Domains\Intelligence\Models\AiRequest::where('type', 'agent_workflow_execution')
            ->where('prompt->workflow->id', $workflow->id)
            ->latest()
            ->take(20)
            ->get();

        // Use the schema column for the initial state
        $initialState = $workflow->schema;

        // If it's a utility workflow with no schema, provide a default layout
        if ($workflow->type === 'utility' && empty($initialState)) {
            $initialState = [
                'nodes' => [
                    [
                        'id' => 'node_' . substr(md5(uniqid()), 0, 8),
                        'type' => 'action',
                        'label' => $workflow->name . ' (Utility)',
                        'position' => ['x' => 100, 'y' => 100],
                        'data' => [
                            'utility_command' => $workflow->trigger_config['command'] ?? '',
                            'system_prompt' => 'This is a system utility workflow. It runs a pre-defined command on the server.',
                        ]
                    ]
                ],
                'connections' => []
            ];
        }

        return view('workflows.editor', compact('workflow', 'tasks', 'initialState') + ['navbar_active' => 'workflows']);
    }

    public function destroy(Workflow $workflow)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        if ($workflow->website_id !== null) {
            abort(403);
        }

        $workflow->delete();

        return redirect()->route('workflows.standalone.index')->with('success', 'Workflow deleted successfully');
    }

    /**
     * Toggle the active status of a workflow
     */
    public function toggleActive(Workflow $workflow)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        $workflow->is_active = !$workflow->is_active;
        $workflow->save();

        return response()->json([
            'success' => true,
            'is_active' => $workflow->is_active,
            'message' => $workflow->is_active ? 'Workflow activated' : 'Workflow deactivated',
        ]);
    }

    // This handles the "Save" action from agent-builder.js
    public function update(Request $request, Workflow $workflow)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        // Validate structure
        $request->validate([
            'workflow' => 'required|array',
        ]);

        $workflow->update([
            'schema' => $request->input('workflow'),
        ]);

        if ($workflow->type === 'utility') {
            $schema = $request->input('workflow');
            $nodes = $schema['nodes'] ?? [];
            if (!empty($nodes)) {
                $utilityNode = $nodes[0];
                $command = $utilityNode['data']['utility_command'] ?? null;
                if ($command) {
                    $triggerConfig = $workflow->trigger_config ?? [];
                    $triggerConfig['command'] = $command;
                    // Use a raw update to avoid casting issues or use eloquent correctly depending on model setup
                    $workflow->update(['trigger_config' => $triggerConfig]);
                }
            }
        }

        // Also update the legacy nodes relationship for backward compatibility or simple querying if needed
        // For now, we trust the schema column as the source of truth for the builder
        // We can optionally sync nodes table here if we want to maintain it, but it's complex to map connections
        // So we will skip syncing nodes() for now and rely on schema.

        return response()->json(['success' => true]);
    }

    public function run(Request $request, Workflow $workflow)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'workflow' => 'required|array',
            'inputs' => 'nullable|array', // Accept inputs
        ]);

        // Inject ID into workflow data if missing
        $workflowData = $request->input('workflow');
        $workflowData['id'] = $workflow->id;

        $inputs = $request->input('inputs', []);

        // If it's a utility workflow (only artisan commands), bypass python and run locally
        if ($workflow->type === 'utility') {
            $nodes = $workflowData['nodes'] ?? [];
            $artisanNode = null;
            $triggerNodeId = null;

            foreach ($nodes as $node) {
                if (($node['type'] ?? '') === 'action' && isset($node['data']['artisan_command'])) {
                    $artisanNode = $node;
                }
                if (($node['type'] ?? '') === 'trigger') {
                    $triggerNodeId = $node['id'];
                }
            }

            if ($artisanNode) {
                $command = $artisanNode['data']['artisan_command'];
                $argsString = $artisanNode['data']['artisan_args'] ?? '';

                // Substitute inputs structurally
                foreach ($inputs as $key => $val) {
                    $argsString = str_replace('{{' . $key . '}}', $val, $argsString);
                }

                $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
                    'type' => 'agent_workflow_execution',
                    'prompt' => [
                        'website_id' => null,
                        'workflow' => $workflowData,
                        'input_overrides' => $inputs,
                    ],
                    'status' => 'processing', // Mark it processing immediately
                ]);

                // Dispatch the artisan job synchronously to bypass queue workers
                dispatch_sync(function () use ($command, $argsString, $aiRequest, $artisanNode, $triggerNodeId) {
                    try {
                        $parameters = [];
                        if (!empty(trim($argsString))) {
                            $parts = explode(' ', trim($argsString));
                            foreach ($parts as $part) {
                                if (str_starts_with($part, '--')) {
                                    if (str_contains($part, '=')) {
                                        [$key, $value] = explode('=', $part, 2);
                                        $value = trim($value, "'\"");
                                        $parameters[$key] = $value;
                                    } else {
                                        $parameters[$part] = true;
                                    }
                                }
                            }
                        }

                        $outputBuffer = new \Symfony\Component\Console\Output\BufferedOutput();
                        $exitCode = \Illuminate\Support\Facades\Artisan::call($command, $parameters, $outputBuffer);
                        $output = $outputBuffer->fetch();

                        $nodeStatuses = [
                            $artisanNode['id'] => 'success'
                        ];
                        if ($triggerNodeId) {
                            $nodeStatuses[$triggerNodeId] = 'success';
                        }

                        $aiRequest->update([
                            'status' => 'success',
                            'result' => [
                                'logs' => [
                                    ['type' => 'info', 'message' => "Executed command: {$command}\n\n{$output}"]
                                ],
                                'node_statuses' => $nodeStatuses,
                                'artisan_output' => $output,
                                'exit_code' => $exitCode
                            ]
                        ]);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Utility workflow command failed: " . $e->getMessage());

                        $nodeStatuses = [
                            $artisanNode['id'] => 'error'
                        ];
                        if ($triggerNodeId) {
                            $nodeStatuses[$triggerNodeId] = 'success';
                        }

                        $aiRequest->update([
                            'status' => 'error',
                            'result' => [
                                'logs' => [
                                    ['type' => 'error', 'message' => "Failed to execute: {$command}\n\n" . $e->getMessage()]
                                ],
                                'node_statuses' => $nodeStatuses
                            ]
                        ]);
                    }
                });

                return response()->json([
                    'success' => true,
                    'message' => 'Utility workflow queued for native local execution',
                    'req_id' => $aiRequest->id,
                ]);
            }
        }

        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'agent_workflow_execution',
            'prompt' => [
                'website_id' => null, // Standalone
                'workflow' => $workflowData,
                'input_overrides' => $inputs, // Pass inputs to backend
            ],
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Workflow queued for execution',
            'req_id' => $aiRequest->id,
        ]);
    }

    public function executionStatus(Workflow $workflow, $requestId)
    {
        if ($workflow->user_id !== Auth::id()) {
            abort(403);
        }

        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::find($requestId);

        if (!$aiRequest) {
            return response()->json([
                'error' => 'Execution not found',
                'status' => 'not_found',
            ], 404);
        }

        // Verify that the request belongs to the workflow (by parsing prompt or checking workflow state if available)
        // Since we don't have a direct relationship, we check if the prompt contains the workflow ID
        $promptData = $aiRequest->prompt ?? [];
        $promptWorkflowId = $promptData['workflow']['id'] ?? null;

        if ($promptWorkflowId != $workflow->id) {
            abort(403);
        }

        if (!$aiRequest) {
            return response()->json([
                'error' => 'Execution not found',
                'status' => 'not_found',
            ], 404);
        }

        // Parse result for node statuses and logs
        $result = $aiRequest->result ?? [];
        $nodeStatuses = $result['node_statuses'] ?? [];
        $currentNode = $result['current_node'] ?? null;
        $logs = $result['logs'] ?? [];

        return response()->json([
            'status' => $aiRequest->status,
            'current_node' => $currentNode,
            'node_statuses' => $nodeStatuses,
            'logs' => $logs,
            'updated_at' => $aiRequest->updated_at?->toISOString(),
        ]);
    }

    public function stopExecution(Workflow $workflow, $requestId)
    {
        if ($workflow->user_id !== Auth::id()) {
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
}
