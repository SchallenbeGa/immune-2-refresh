<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $check_id
 * @property int $success
 * @property string|null $message
 * @property float|null $response_time
 * @property array|null $meta
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Platform\Models\Check $check
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult query()
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereCheckId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereMeta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereResponseTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereSuccess($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CheckResult whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class CheckResult extends Model
{
    use HasFactory;

    protected $fillable = ['check_id', 'success', 'message', 'response_time', 'meta'];

    protected $casts = ['meta' => 'array'];

    public function check(): BelongsTo
    {
        return $this->belongsTo(Check::class);
    }
}
