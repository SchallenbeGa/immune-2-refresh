<?php

namespace App\Domains\Arcade\Models;

use App\Domains\Publishing\Models\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Word extends Model
{
    use HasFactory;

    protected $fillable = ['word', 'language_id', 'audio_path'];

    public function language()
    {
        return $this->belongsTo(Language::class);
    }

    public function levels()
    {
        return $this->belongsToMany(Level::class, 'level_words')
            ->withPivot('difficulty')
            ->withTimestamps();
    }
}
