<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowNode extends Model
{
    use HasFactory;

    protected $fillable = [
        'workflow_id',
        'type',
        'action',
        'config',
        'position',
        'next_node_id',
        'false_node_id',
    ];

    protected $casts = [
        'config' => 'array',
        'position' => 'array',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function nextNode()
    {
        return $this->belongsTo(WorkflowNode::class, 'next_node_id');
    }

    public function falseNode()
    {
        return $this->belongsTo(WorkflowNode::class, 'false_node_id');
    }
}
