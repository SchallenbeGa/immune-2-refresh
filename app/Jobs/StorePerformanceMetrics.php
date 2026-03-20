<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class StorePerformanceMetrics implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function handle(): void
    {
        DB::table('performance_metrics')->insert([
            'route' => $this->data['route'],
            'method' => $this->data['method'],
            'duration_ms' => $this->data['metrics']['duration_ms'],
            'memory_mb' => $this->data['metrics']['memory_mb'],
            'queries_count' => $this->data['metrics']['queries_count'],
            'total_query_time_ms' => $this->data['metrics']['total_query_time_ms'],
            'created_at' => now(),
        ]);
    }
}
