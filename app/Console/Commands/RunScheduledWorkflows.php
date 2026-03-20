<?php

namespace App\Console\Commands;

use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * RunScheduledWorkflows Command
 *
 * Checks for workflows with schedule trigger nodes and runs them
 * based on their cron expression or configured hours.
 *
 * Supports:
 * - trigger_config.schedule.hours (array of hours)
 * - Schema nodes with label containing "schedule" and data.schedule (cron)
 */
class RunScheduledWorkflows extends Command
{
    protected $signature = 'workflows:run-scheduled';

    protected $description = 'Run workflows that are scheduled for the current time';

    public function handle()
    {
        $now = now();
        $currentHour = (int) $now->format('H');
        $currentMinute = (int) $now->format('i');

        $this->info("Checking scheduled workflows at {$currentHour}:{$currentMinute}");

        // Find all active workflows (check both trigger_type and schema nodes)
        $workflows = Workflow::where('is_active', true)->get();

        $this->info("Found {$workflows->count()} active workflows");

        $scheduledCount = 0;

        foreach ($workflows as $workflow) {
            $scheduledHours = $this->getScheduledHours($workflow);

            if (empty($scheduledHours)) {
                continue; // Not a scheduled workflow
            }

            $scheduledCount++;

            // Only trigger within the first 5 minutes of the hour
            if ($currentMinute > 5) {
                $this->line("  - {$workflow->name}: Not within trigger window (minute: {$currentMinute})");

                continue;
            }

            if (in_array($currentHour, $scheduledHours)) {
                $this->info("  ▶ Triggering: {$workflow->name} (ID: {$workflow->id}) - Hours: ".implode(',', $scheduledHours));

                try {
                    $this->triggerWorkflow($workflow);
                    $this->info("  ✓ Workflow {$workflow->name} triggered successfully");
                } catch (\Exception $e) {
                    $this->error("  ✗ Failed to trigger {$workflow->name}: ".$e->getMessage());
                    Log::error('Scheduled workflow failed', [
                        'workflow_id' => $workflow->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $this->line("  - {$workflow->name}: Not scheduled for hour {$currentHour} (scheduled: ".implode(',', $scheduledHours).')');
            }
        }

        $this->info("Found {$scheduledCount} scheduled workflows. Check complete.");

        return Command::SUCCESS;
    }

    /**
     * Extract scheduled hours from workflow config or schema nodes.
     */
    protected function getScheduledHours(Workflow $workflow): array
    {
        // Method 1: Check trigger_config.schedule.hours
        $config = $workflow->trigger_config ?? [];
        $schedule = $config['schedule'] ?? [];
        if (! empty($schedule['hours'])) {
            return $schedule['hours'];
        }

        // Method 2: Scan schema nodes for schedule triggers
        $schema = $workflow->schema ?? [];
        $nodes = $schema['nodes'] ?? [];

        foreach ($nodes as $node) {
            $label = strtolower($node['label'] ?? '');
            $type = strtolower($node['type'] ?? '');
            $data = $node['data'] ?? [];

            // Check if it's a schedule trigger node
            if (($type === 'trigger' && str_contains($label, 'schedule')) || str_contains($label, 'schedule')) {
                // Check for schedule_hours array (our format)
                if (! empty($data['schedule_hours'])) {
                    return $data['schedule_hours'];
                }

                // Parse cron expression (e.g., "0 8 * * *" or "0 8,12,18 * * *")
                if (! empty($data['schedule'])) {
                    return $this->parseCronHours($data['schedule']);
                }
            }
        }

        return [];
    }

    /**
     * Parse cron expression to extract hours.
     * Supports: "0 8 * * *" (single hour) and "0 8,12,18 * * *" (multiple hours)
     */
    protected function parseCronHours(string $cron): array
    {
        $parts = preg_split('/\s+/', trim($cron));
        if (count($parts) < 2) {
            return [];
        }

        $hourPart = $parts[1]; // Hour is the second field in cron

        // Handle multiple hours (e.g., "8,12,18")
        if (str_contains($hourPart, ',')) {
            return array_map('intval', explode(',', $hourPart));
        }

        // Handle ranges (e.g., "8-18")
        if (str_contains($hourPart, '-')) {
            [$start, $end] = explode('-', $hourPart);

            return range((int) $start, (int) $end);
        }

        // Handle interval (e.g., "*/6")
        if (str_contains($hourPart, '/')) {
            [$base, $interval] = explode('/', $hourPart);
            $hours = [];
            for ($h = 0; $h < 24; $h += (int) $interval) {
                $hours[] = $h;
            }

            return $hours;
        }

        // Handle wildcard
        if ($hourPart === '*') {
            return range(0, 23); // Every hour
        }

        // Single hour
        if (is_numeric($hourPart)) {
            return [(int) $hourPart];
        }

        return [];
    }

    /**
     * Trigger a workflow by calling the internal workflow execution endpoint.
     */
    protected function triggerWorkflow(Workflow $workflow)
    {
        // Create a workflow run via the API
        $response = Http::post('http://localhost:8000/api/agent/workflow/run/create', [
            'workflow_id' => $workflow->id,
            'status' => 'pending',
            'triggered_by' => 'scheduler',
        ]);

        if (! $response->successful()) {
            throw new \Exception('Failed to create workflow run: '.$response->body());
        }

        $runData = $response->json();
        $runId = $runData['run_id'] ?? null;

        Log::info('Scheduled workflow triggered', [
            'workflow_id' => $workflow->id,
            'workflow_name' => $workflow->name,
            'run_id' => $runId,
            'triggered_at' => now()->toDateTimeString(),
        ]);

        // Queue the workflow for execution via slv.py
        // This stores it so the task poller picks it up
        $taskPayload = [
            'type' => 'agent_workflow_execution',
            'req_id' => 'scheduled_'.$workflow->id.'_'.time(),
            'prompt' => json_encode([
                'workflow' => array_merge($workflow->schema, ['id' => $workflow->id]),
                'website_id' => $workflow->website_id,
                'user_id' => $workflow->user_id,
                'conversation_id' => 0, // System conversation
            ]),
        ];

        // Store the task for the poller
        cache()->put(
            'pending_workflow_task_'.$workflow->id,
            $taskPayload,
            now()->addMinutes(10)
        );

        return true;
    }
}
