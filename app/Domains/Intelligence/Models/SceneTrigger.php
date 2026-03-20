<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SceneTrigger extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type', // zone, interact
        'position', // {x, y, z}
        'radius',
        'workflow_id',
        'message',
    ];

    protected $casts = [
        'position' => 'array',
        'radius' => 'float',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }
}
