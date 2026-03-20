<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Client extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'shop_domain',
        'email',
        'name',
        'password',
        'settings',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'settings' => 'array',
    ];

    /**
     * Get all session recordings for this client's shop
     */
    public function recordings()
    {
        return $this->hasMany(\App\Domains\Platform\Models\SessionRecording::class, 'shop_domain', 'shop_domain');
    }
}
