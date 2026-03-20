<?php

namespace App\Domains\Intelligence\Models;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'website_id',
        'name',
        'trigger_type',
        'trigger_config',
        'is_active',
        'schema',
        'type',
        'icon',
        'description',
        'group',
    ];

    protected $attributes = [
        'trigger_config' => '{}',
        'schema' => '{}',
        'is_active' => true,
    ];

    protected $casts = [
        'trigger_config' => 'array',
        'schema' => 'array',
        'is_active' => 'boolean',
    ];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }

    public function nodes()
    {
        return $this->hasMany(WorkflowNode::class);
    }

    public function runs()
    {
        return $this->hasMany(WorkflowRun::class);
    }
}
