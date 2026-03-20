<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SceneObject extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', // tree, rock, etc
        'position',
        'rotation',
        'scale',
        'config', // model path, color, etc
    ];

    protected $attributes = [
        'position' => '{}',
        'rotation' => '{}',
        'scale' => '{}',
        'config' => '{}',
    ];

    protected $casts = [
        'position' => 'array',
        'rotation' => 'array',
        'scale' => 'array',
        'config' => 'array',
    ];
}
