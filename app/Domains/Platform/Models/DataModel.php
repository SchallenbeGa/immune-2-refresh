<?php

namespace App\Domains\Platform\Models;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'name',
        'slug',
        'description',
        'icon',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }

    public function fields()
    {
        return $this->hasMany(DataField::class)->orderBy('order');
    }

    public function records()
    {
        return $this->hasMany(DataRecord::class);
    }
}
