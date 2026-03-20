<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $type
 * @property array|null $config
 * @property int $frequency
 * @property \Illuminate\Support\Carbon|null $next_run_at
 * @property bool $active
 * @property int $consecutive_failures
 * @property int $alert_threshold
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Platform\Models\CheckResult|null $latestResult
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Platform\Models\CheckResult> $results
 * @property-read int|null $results_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Check newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Check newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Check query()
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereAlertThreshold($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereConfig($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereConsecutiveFailures($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereFrequency($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereNextRunAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Check whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Check extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'config',
        'frequency',
        'next_run_at',
        'active',
        'alert_threshold',
        'consecutive_failures',
    ];

    protected $casts = [
        'config' => 'array',
        'next_run_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function results(): HasMany
    {
        return $this->hasMany(CheckResult::class);
    }

    public function latestResult(): HasOne
    {
        return $this->hasOne(CheckResult::class)->latestOfMany();
    }

    public function shouldRun(): bool
    {
        return $this->active && ($this->next_run_at === null || now()->gte($this->next_run_at));
    }
}
