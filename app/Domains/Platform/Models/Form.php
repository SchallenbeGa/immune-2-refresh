<?php

namespace App\Domains\Platform\Models;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Form extends Model
{
    use HasFactory;

    protected $fillable = ['website_id', 'data_model_id', 'name', 'type', 'fields', 'settings'];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }
}
