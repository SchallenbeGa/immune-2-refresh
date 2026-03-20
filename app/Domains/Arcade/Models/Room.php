<?php

namespace App\Domains\Arcade\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['code', 'language', 'level_count', 'status'];

    public function players()
    {
        return $this->hasMany(RoomPlayer::class);
    }

    public function levels()
    {
        return $this->belongsToMany(Level::class, 'room_levels');
    }
}
