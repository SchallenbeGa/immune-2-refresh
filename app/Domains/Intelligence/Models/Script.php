<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Intelligence\Models\Sequence> $sequences
 * @property-read int|null $sequences_count
 * @property-read \App\Domains\Identity\Models\User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Script newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Script newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Script query()
 *
 * @mixin \Eloquent
 */
class Script extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'prompt', 'code', 'language'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sequences(): BelongsToMany
    {
        return $this->belongsToMany(Sequence::class)->withPivot('order')->orderBy('order');
    }
}
