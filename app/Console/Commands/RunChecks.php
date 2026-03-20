<?php

namespace App\Console\Commands;

use App\Domains\Platform\Models\Check;
use App\Domains\Platform\Models\CheckResult;
use App\Notifications\CheckFailedNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class RunChecks extends Command
{
    protected $signature = 'check:run {--check=* : Optional check ids to run (multiple)}';

    protected $description = 'Run scheduled checks';

    public function handle()
    {
        $query = Check::where('active', true);
        $checkIds = $this->option('check');
        if (! empty($checkIds)) {
            $query->whereIn('id', $checkIds);
        }

        $checks = $query->get();

        foreach ($checks as $check) {
            if (! $check->shouldRun()) {
                continue;
            }

            $this->info("Running: {$check->name} (type={$check->type})");

            // resolve handler from config: checks.handlers map
            $handlerClass = config('checks.handlers.'.$check->type) ?? null;
            if (! $handlerClass) {
                $this->error("No handler configured for type {$check->type}");

                continue;
            }

            $handler = app($handlerClass);
            $result = $handler->handle($check);

            $payload = [
                'check_id' => $check->id,
                'success' => (bool) ($result['success'] ?? false),
                'message' => $result['message'] ?? null,
                'response_time' => $result['response_time'] ?? null,
                'meta' => $result['meta'] ?? null,
            ];

            CheckResult::create($payload);

            // update consecutive failures and possibly fire alerts
            if ($payload['success']) {
                // recovered
                if ($check->consecutive_failures > 0) {
                    // optionally notify recovery - left as extension
                    $check->consecutive_failures = 0;
                }
            } else {
                $check->consecutive_failures = $check->consecutive_failures + 1;
                if ($check->consecutive_failures >= ($check->alert_threshold ?? 1)) {
                    // trigger alert once per threshold crossing
                    try {
                        // basic Notification - you can extend with teams etc.
                        Notification::route('mail', config('checks.default_alert_email'))->notify(new CheckFailedNotification($check, $payload));
                    } catch (\Exception $e) {
                        Log::error('Alert failed: '.$e->getMessage());
                    }
                }
            }

            $check->next_run_at = now()->addMinutes($check->frequency);
            $check->save();
        }

        $this->info('Done.');

        return 0;
    }
}
