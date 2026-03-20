<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SceneAgent extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'position',
        'rotation',
        'config',
    ];

    protected $attributes = [
        'position' => '{}',
        'rotation' => '{}',
        'config' => '{}',
    ];

    protected $casts = [
        'position' => 'array',
        'rotation' => 'array',
        'config' => 'array',
    ];
}
