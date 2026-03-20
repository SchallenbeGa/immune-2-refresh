<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataField extends Model
{
    use HasFactory;

    protected $fillable = [
        'data_model_id',
        'name',
        'slug',
        'type',
        'options',
        'order',
        'is_required',
        'is_unique',
        'is_system',
        'validation_rules',
    ];

    protected $casts = [
        'options' => 'array',
        'validation_rules' => 'array',
        'is_required' => 'boolean',
        'is_unique' => 'boolean',
        'is_system' => 'boolean',
    ];

    public function model()
    {
        return $this->belongsTo(DataModel::class, 'data_model_id');
    }
}
