<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Domains\Platform\Models\SessionRecording;
use Illuminate\Support\Carbon;

class PruneSessionRecordings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'session:prune {--days=30 : The number of days to retain session recordings}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune session recordings older than a specified number of days';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = $this->option('days');
        $cutoffDate = Carbon::now()->subDays((int) $days);

        $this->info("Pruning session recordings older than {$days} days (created before {$cutoffDate})...");

        // Use chunk cleanup if volume is high, but for simple pruning, delete() is often sufficient for daily runs.
        // For safety/performance on large tables, we can limit.
        // But Eloquent delete() loads models. Let's use query builder delete to be faster and memory efficient.

        $count = SessionRecording::where('created_at', '<', $cutoffDate)->delete();

        $this->info("Deleted {$count} recordings.");

        return 0;
    }
}
