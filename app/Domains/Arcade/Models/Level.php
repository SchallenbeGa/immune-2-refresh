<?php

namespace App\Domains\Arcade\Models;

use App\Domains\Publishing\Models\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'language_id', 'letters', 'xp_reward', 'theme'];

    protected $casts = [
        'letters' => 'array',  // Automatically cast JSON to array
    ];

    public function language()
    {
        return $this->belongsTo(Language::class);
    }

    public function words()
    {
        return $this->belongsToMany(Word::class, 'level_words')
            ->withPivot('difficulty')
            ->withTimestamps();
    }
}
