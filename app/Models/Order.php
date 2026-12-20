<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'payment_method',
        'payment_status',
        'transaction_id',
        'total_amount',
        'customer_name',
        'customer_email',
        'customer_phone',
        'address',
        'department',
        'district',
        'zipcode',
        'reference',
        'notes',
        'shipping_method',
        'shipping_cost',
        'items',
        'order_status'
    ];

    protected $casts = [
        'items' => 'array',
        'total_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2'
    ];

    // Relación con User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

