<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WebsitePage Model
 *
 * Represents a page within a website
 * Completely separate from Article (CMS blog posts)
 *
 * @property int $id
 * @property int $website_id
 * @property string $name
 * @property string $slug
 * @property array|null $content
 * @property array|null $styles
 * @property array|null $meta
 * @property int $position
 * @property bool $is_homepage
 * @property bool $is_published
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Publishing\Models\Website $website
 */
class WebsitePage extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'name',
        'slug',
        'content',
        'styles',
        'meta',
        'position',
        'is_homepage',
        'is_published',
        'x_pos',
        'y_pos',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'content' => 'array',
        'styles' => 'array',
        'meta' => 'array',
        'is_homepage' => 'boolean',
        'is_published' => 'boolean',
    ];

    /**
     * Get the website this page belongs to
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * Scope to get only published pages
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Scope to get homepage
     */
    public function scopeHomepage($query)
    {
        return $query->where('is_homepage', true);
    }

    /**
     * Scope to order by position
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
