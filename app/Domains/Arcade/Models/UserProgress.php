<?php

namespace App\Domains\Arcade\Models;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProgress extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'language_id', 'current_level_id', 'xp', 'backup'];

    protected $casts = [
        'backup' => 'array',  // Optional: store partially found words
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function language()
    {
        return $this->belongsTo(Language::class);
    }

    public function currentLevel()
    {
        return $this->belongsTo(Level::class, 'current_level_id');
    }
}
