<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ImportProgressTracker
{
    protected string $jobId;
    protected int $total;
    protected int $current = 0;
    protected string $importType;

    public function __construct(string $jobId, int $total = 100, string $importType = 'import')
    {
        $this->jobId = $jobId;
        $this->total = $total;
        $this->importType = $importType;
        $this->registerAsActive();
        $this->update(0, 'Starting import...');
    }

    /**
     * Update progress
     */
    public function update(int $current, string $message = ''): void
    {
        $this->current = $current;
        $percent = $this->total > 0 ? round(($current / $this->total) * 100) : 0;

        Cache::put("import_progress_{$this->jobId}", [
            'percent' => $percent,
            'current' => $current,
            'total' => $this->total,
            'message' => $message,
            'completed' => false,
            'type' => $this->importType,
            'started_at' => Cache::get("import_progress_{$this->jobId}.started_at", now()->toIso8601String()),
        ], now()->addMinutes(10));
    }

    /**
     * Mark as complete
     */
    public function complete(string $message = 'Import completed!'): void
    {
        Cache::put("import_progress_{$this->jobId}", [
            'percent' => 100,
            'current' => $this->total,
            'total' => $this->total,
            'message' => $message,
            'completed' => true,
            'type' => $this->importType,
            'started_at' => Cache::get("import_progress_{$this->jobId}.started_at", now()->toIso8601String()),
        ], now()->addMinutes(10));

        $this->unregisterAsActive();
    }

    /**
     * Mark as failed
     */
    public function fail(string $message = 'Import failed'): void
    {
        Cache::put("import_progress_{$this->jobId}", [
            'percent' => 0,
            'current' => $this->current,
            'total' => $this->total,
            'message' => $message,
            'completed' => true,
            'error' => true,
            'type' => $this->importType,
            'started_at' => Cache::get("import_progress_{$this->jobId}.started_at", now()->toIso8601String()),
        ], now()->addMinutes(10));

        $this->unregisterAsActive();
    }

    /**
     * Get progress
     */
    public static function get(string $jobId): ?array
    {
        return Cache::get("import_progress_{$jobId}");
    }

    /**
     * Register this import as active
     */
    protected function registerAsActive(): void
    {
        $activeImports = Cache::get('active_imports', []);
        $activeImports[$this->jobId] = [
            'type' => $this->importType,
            'started_at' => now()->toIso8601String(),
        ];
        Cache::put('active_imports', $activeImports, now()->addMinutes(15));
    }

    /**
     * Unregister this import from active imports
     */
    protected function unregisterAsActive(): void
    {
        $activeImports = Cache::get('active_imports', []);
        unset($activeImports[$this->jobId]);
        Cache::put('active_imports', $activeImports, now()->addMinutes(15));
    }

    /**
     * Get all active imports
     */
    public static function getActiveImports(): array
    {
        return Cache::get('active_imports', []);
    }

    /**
     * Clear progress
     */
    public static function clear(string $jobId): void
    {
        Cache::forget("import_progress_{$jobId}");

        $activeImports = Cache::get('active_imports', []);
        unset($activeImports[$jobId]);
        Cache::put('active_imports', $activeImports, now()->addMinutes(15));
    }

    /**
     * Generate a unique job ID
     */
    public static function generateJobId(): string
    {
        return uniqid('import_', true);
    }
}
