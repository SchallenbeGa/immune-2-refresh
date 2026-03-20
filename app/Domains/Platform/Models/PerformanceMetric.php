<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $route
 * @property string $method
 * @property float $duration_ms
 * @property float $memory_mb
 * @property int $queries_count
 * @property float $total_query_time_ms
 * @property string $created_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric query()
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereDurationMs($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereMemoryMb($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereQueriesCount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereRoute($value)
 * @method static \Illuminate\Database\Eloquent\Builder|PerformanceMetric whereTotalQueryTimeMs($value)
 *
 * @mixin \Eloquent
 */
class PerformanceMetric extends Model
{
    protected $table = 'performance_metrics';

    // Disable default timestamps (no updated_at in your migration)
    public $timestamps = false;

    protected $fillable = [
        'route',
        'method',
        'duration_ms',
        'memory_mb',
        'queries_count',
        'total_query_time_ms',
        'created_at',
    ];
}
