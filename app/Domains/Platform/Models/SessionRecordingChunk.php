<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SessionRecordingChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_recording_id',
        'chunk_index',
        'events',
    ];

    protected $casts = [
        'events' => 'array',
        'chunk_index' => 'integer',
    ];

    public function recording()
    {
        return $this->belongsTo(SessionRecording::class, 'session_recording_id');
    }
}
