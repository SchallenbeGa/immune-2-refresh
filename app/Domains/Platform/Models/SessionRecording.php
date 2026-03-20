<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SessionRecording extends Model
{
    protected $fillable = [
        'session_id',
        'shop_domain',
        'events',
        'duration',
        'country',
        'last_activity_at',
        'video_path',
        'video_status',
        'device_type',
        'notification_level',
    ];

    protected $casts = [
        'events' => 'array',
        'last_activity_at' => 'datetime',
        'notification_level' => 'integer',
    ];
    public function chunks()
    {
        return $this->hasMany(SessionRecordingChunk::class, 'session_recording_id')->orderBy('chunk_index');
    }
}
