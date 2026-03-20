<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Intelligence\Models\Script> $scripts
 * @property-read int|null $scripts_count
 * @property-read \App\Domains\Identity\Models\User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Sequence newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Sequence newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Sequence query()
 *
 * @mixin \Eloquent
 */
class Sequence extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name'];

    public function scripts(): BelongsToMany
    {
        return $this->belongsToMany(Script::class)->withPivot('order')->orderBy('order');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
