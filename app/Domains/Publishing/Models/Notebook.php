<?php

namespace App\Domains\Publishing\Models;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property int $position
 * @property string|null $theme
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\Section> $sections
 * @property-read int|null $sections_count
 * @property-read \App\Domains\Identity\Models\User $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook query()
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereTheme($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Notebook whereUserId($value)
 *
 * @mixin \Eloquent
 */
class Notebook extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'theme', 'position', 'slug'];

    protected static function booted()
    {
        static::saving(function ($notebook) {
            if (empty($notebook->slug)) {
                $notebook->slug = \Illuminate\Support\Str::slug($notebook->name);
            }
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
