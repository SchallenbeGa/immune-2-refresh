<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomEntry extends Model
{
    use HasFactory;

    protected $fillable = ['custom_model_id', 'data'];

    protected $casts = [
        'data' => 'array',
    ];

    public function model()
    {
        return $this->belongsTo(CustomModel::class, 'custom_model_id');
    }
}
