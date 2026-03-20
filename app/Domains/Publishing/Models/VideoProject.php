<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'user_id',
        'title',
        'state',
        'video_path',
    ];

    protected $casts = [
        'state' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Domains\Identity\Models\User::class);
    }
}
