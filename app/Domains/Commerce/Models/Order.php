<?php

namespace App\Domains\Commerce\Models;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'user_id',
        'payment_id',
        'order_number',
        'total',
        'currency',
        'status',
        'items',
        'shipping_address',
        'billing_address',
        'customer_email',
        'customer_name',
        'notes',
    ];

    protected $casts = [
        'items' => 'array',
        'shipping_address' => 'array',
        'billing_address' => 'array',
    ];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-'.strtoupper(uniqid());
            }
        });
    }
}
