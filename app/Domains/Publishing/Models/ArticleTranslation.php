<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property string $lang
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string $body
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Publishing\Models\Article $article
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation query()
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereArticleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereLang($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ArticleTranslation whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class ArticleTranslation extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        'lang',
        'slug',
        'title',
        'body',
        'content',
        'excerpt',
        'description',
        'target_keyword',
        'search_intent',
        'seo_score',
        'target_persona',
        'audio_path',
        'video_path',
    ];

    protected $attributes = [
        'content' => '{}',
    ];

    protected $casts = [
        'content' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // 1. Auto-generate slug if missing
            if (empty($model->slug) && !empty($model->title)) {
                $baseSlug = \Illuminate\Support\Str::slug($model->title);
                $model->slug = $baseSlug . '-' . $model->lang;
            }
            
            // Ensure slug is never null if we have a title
            if (empty($model->slug)) {
                $model->slug = 'article-' . ($model->article_id ?? 'new') . '-' . $model->lang;
            }

            // 2. Auto-render body from content 
            $content = $model->content;
            
            // If it's a JSON string, decode it for the view
            if (is_string($content)) {
                $content = json_decode($content, true);
            }

            if (!empty($content) && is_array($content)) {
                try {
                    $model->body = view('articles.clean_blocks', ['blocks' => $content])->render();
                } catch (\Exception $e) {
                    \Log::error("Failed to auto-render ArticleTranslation body: " . $e->getMessage());
                }
            }

            // Final safety check: body must NOT be null (DB constraint)
            if (is_null($model->body)) {
                $model->body = '';
            }
        });
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
