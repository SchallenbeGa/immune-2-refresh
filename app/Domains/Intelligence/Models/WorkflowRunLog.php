<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowRunLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'workflow_run_id',
        'node_id',
        'status',
        'input',
        'output',
        'error',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function run()
    {
        return $this->belongsTo(WorkflowRun::class, 'workflow_run_id');
    }
}
