<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PerformanceCollector
{
    protected float $startTime;

    protected float $startMemory;

    protected array $queries = [];

    protected float $totalQueryTime = 0;

    public function start(): void
    {
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage(true);

        DB::listen(function ($query) {
            $this->queries[] = [
                'sql' => $query->sql,
                'time' => $query->time,
            ];
            $this->totalQueryTime += $query->time;
        });
    }

    public function stop(): array
    {
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);

        return [
            'duration_ms' => round(($endTime - $this->startTime) * 1000, 2),
            'memory_mb' => round(($endMemory - $this->startMemory) / 1048576, 2),
            'queries_count' => count($this->queries),
            'total_query_time_ms' => round($this->totalQueryTime, 2),
        ];
    }
}
