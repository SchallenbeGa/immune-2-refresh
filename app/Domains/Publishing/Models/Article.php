<?php

namespace App\Domains\Publishing\Models;

use App\Domains\Identity\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\App;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $section_id
 * @property int $position
 * @property int $is_public
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\Comment> $comments
 * @property-read int|null $comments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Identity\Models\User> $favoritedUsers
 * @property-read int|null $favorited_users_count
 * @property-read \App\Domains\Publishing\Models\Section|null $section
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\Tag> $tags
 * @property-read int|null $tags_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\ArticleTranslation> $translations
 * @property-read int|null $translations_count
 * @property-read \App\Domains\Identity\Models\User $user
 * @property-read string $title
 * @property-read array $content
 * @property-read string $status
 * @property-read string $locale
 *
 * @method static \Database\Factories\ArticleFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Article favoritedByUser(string $username)
 * @method static \Illuminate\Database\Eloquent\Builder|Article newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Article newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Article ofAuthorsFollowedByUser(\App\Domains\Identity\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder|Article onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Article private()
 * @method static \Illuminate\Database\Eloquent\Builder|Article public()
 * @method static \Illuminate\Database\Eloquent\Builder|Article query()
 * @method static \Illuminate\Database\Eloquent\Builder|Article visibleTo(?\App\Domains\Identity\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereIsPublic($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereSectionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Article withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Article withoutTrashed()
 *
 * @mixin \Eloquent
 */
class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'section_id',
        'is_public',
        'position',
        'type',
        'price',
        'sku',
        'inventory',
        'monetization_type',
        'monetization_potential',
        'content_equity_score',
        'views',
    ];

    protected $casts = [
        'views' => 'integer',
        'is_public' => 'boolean',
        'price' => 'decimal:2',
        'monetization_potential' => 'integer',
        'content_equity_score' => 'integer',
    ];

    public function favoritedByUser(User $user): bool
    {
        return $this->favoritedUsers()
            ->whereKey($user->getKey())
            ->exists();
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function notebook()
    {
        return $this->section ? $this->section->notebook : null;
    }

    public function scopeFavoritedByUser(Builder $query, string $username): Builder
    {
        return $query->whereHas('favoritedUsers', function (Builder $builder) use ($username) {
            $builder->where('username', $username);
        });
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('is_public', true);

            if ($user) {
                $q->orWhere('user_id', $user->id);
            }
        });
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopePrivate(Builder $query): Builder
    {
        return $query->where('is_public', false);
    }

    public function scopeOfAuthorsFollowedByUser(Builder $query, User $user): Builder
    {
        return $query->whereHas('user', function (Builder $builder) use ($user) {
            $builder->whereIn('id', $user->followings->pluck('id'));
        });
    }

    public function attachTags(array $tags): void
    {
        $tagIDs = [];
        foreach ($tags as $tagName) {
            $tag = Tag::firstOrCreate([
                'name' => $tagName,
            ]);

            $tagIDs[] = $tag->id;
        }

        $this->tags()->sync($tagIDs);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function favoritedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'article_favorite');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function toggleUserFavorite(User $user): bool
    {
        $isFavorited = false;

        if ($this->favoritedByUser($user)) {
            $user->favorites()->detach($this);
        } else {
            $user->favorites()->syncWithoutDetaching($this);
            $isFavorited = true;
        }

        return $isFavorited;
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslation::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(Keyword::class);
    }

    public function translation($lang = null): ?ArticleTranslation
    {
        $lang = $lang ?? App::getLocale();

        return $this->translations->firstWhere('lang', $lang)
            ?? $this->translations->firstWhere('lang', 'en'); // fallback
    }

    public function calculateContentEquity(): void
    {
        // Simple Equity Formula:
        // Equity = (SEO Score * Traffic * 0.5) + (Monetization Potential * 2)
        // Note: Traffic (visits) is not yet tracked on Article model nicely, assuming mock for now or translation score.

        $trans = $this->translation('en');
        $seoScore = $trans ? $trans->seo_score : 0;

        // Mock traffic or get from relationship if exists (Visits model exists but linking is complex)
        // For now, let's base it on keyword volume if linked
        $keywordVolume = $this->keywords->max('volume') ?? 0;
        $trafficProxy = $keywordVolume * 0.05; // Estimate 5% CTR

        $potential = $this->monetization_potential ?? 0;

        $equity = ($seoScore * 0.3) + ($trafficProxy * 0.1) + ($potential * 0.6);

        $this->update([
            'content_equity_score' => min(100, max(0, round($equity))),
        ]);
    }

    public function getTitleAttribute(): string
    {
        return $this->translation()->title ?? '';
    }

    public function getContentAttribute(): array
    {
        $content = $this->translation()->content ?? [];

        if (is_string($content)) {
            $decoded = json_decode($content, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($content) ? $content : [];
    }

    public function getStatusAttribute(): string
    {
        return $this->is_public ? 'published' : 'draft';
    }

    public function getLocaleAttribute(): string
    {
        return $this->translation()->lang ?? App::getLocale();
    }
}
