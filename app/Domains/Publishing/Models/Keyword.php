<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $fillable = [
        'term',
        'volume',
        'difficulty',
        'cpc',
        'intent',
        'is_tracked',
        'article_id',
    ];

    protected $casts = [
        'is_tracked' => 'boolean',
        'volume' => 'integer',
        'difficulty' => 'integer',
        'cpc' => 'decimal:2',
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
