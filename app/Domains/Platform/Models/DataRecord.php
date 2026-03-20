<?php

namespace App\Domains\Platform\Models;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'data_model_id',
        'data',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'data' => 'array',
        'published_at' => 'datetime',
    ];

    public function model()
    {
        return $this->belongsTo(DataModel::class, 'data_model_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
