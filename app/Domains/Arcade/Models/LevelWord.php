<?php

namespace App\Domains\Arcade\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class LevelWord extends Pivot
{
    use HasFactory;

    protected $table = 'level_words';

    protected $fillable = ['level_id', 'word_id', 'difficulty'];
}
