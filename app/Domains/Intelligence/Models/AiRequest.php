<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Model;

class AiRequest extends Model
{
    protected $fillable = ['type', 'prompt', 'status', 'result'];

    protected $attributes = [
        'status' => 'pending',
        'result' => '{}', // Default empty JSON object
    ];

    protected $casts = [
        'prompt' => 'array',
        'result' => 'array',
    ];
}
