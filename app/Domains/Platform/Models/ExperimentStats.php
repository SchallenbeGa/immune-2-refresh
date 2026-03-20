<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Model;

class ExperimentStats extends Model
{
    protected $fillable = [
        'name',
        'started_at',
        'total_ticks',
        'total_conversations',
        'total_news_events',
        'total_interactions',
        'metadata',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get or create the default experiment.
     */
    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['name' => 'default'],
            ['started_at' => now()]
        );
    }

    /**
     * Increment a stat counter.
     */
    public function incrementStat(string $stat, int $amount = 1): void
    {
        if (in_array($stat, ['total_ticks', 'total_conversations', 'total_news_events', 'total_interactions'])) {
            $this->increment($stat, $amount);
        }
    }

    /**
     * Get duration in seconds since experiment started.
     */
    public function getDurationSeconds(): int
    {
        return now()->diffInSeconds($this->started_at);
    }

    /**
     * Get formatted duration string.
     */
    public function getFormattedDuration(): string
    {
        $seconds = $this->getDurationSeconds();
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 24) {
            $days = floor($hours / 24);
            $hours = $hours % 24;

            return sprintf('%dd %dh %02dm', $days, $hours, $minutes);
        }

        return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
    }
}
