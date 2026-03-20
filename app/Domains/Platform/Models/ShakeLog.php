<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Model;

class ShakeLog extends Model
{
    protected $fillable = [
        'user_id',
        'page_url',
        'error_message',
        'error_context',
        'source',
        'status',
    ];

    protected $casts = [
        'error_context' => 'array',
    ];

    // ─── Relationships ──────────────────────────────

    public function user()
    {
        return $this->belongsTo(\App\Domains\Identity\Models\User::class);
    }

    // ─── Scopes ─────────────────────────────────────

    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    public function scopeSource($query, string $source)
    {
        return $query->where('source', $source);
    }
}
