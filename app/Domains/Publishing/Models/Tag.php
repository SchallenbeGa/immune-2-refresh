<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\Article> $articles
 * @property-read int|null $articles_count
 *
 * @method static \Database\Factories\TagFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Tag newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Tag newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Tag query()
 * @method static \Illuminate\Database\Eloquent\Builder|Tag whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tag whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tag whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tag whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Tag whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    /**
     * Tagged articles.
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public static function favoriteTags($count = 5): mixed
    {
        $tags = self::select('id', 'name', DB::raw('COUNT(tag_id) as favorite_count'))
            ->join('article_tag', 'tags.id', '=', 'article_tag.tag_id')
            ->groupBy('tags.id')
            ->orderBy('favorite_count', 'DESC')
            ->limit($count)
            ->get();

        return $tags;
    }

    public function getRouteKeyName(): string
    {
        return 'name';
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function resolveRouteBinding($value, $field = null)
    {
        // 1. Try exact match
        $tag = $this->where('name', $value)->first();

        if ($tag) {
            return $tag;
        }

        // 2. Try replacing dashes with spaces (common simple slug/unslug)
        // e.g. "under-the-hood" -> "under the hood" -> "Under The Hood"
        $humanName = str_replace('-', ' ', $value);

        // Use LIKE for slightly fuzzier/case-insensitive matching
        return $this->where('name', 'LIKE', $humanName)->first() ?? abort(404);
    }
}
