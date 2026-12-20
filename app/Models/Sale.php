<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\SaleItem;
use App\Models\SalePayment;

class Sale extends Model
{
    use HasFactory;

    private const TAX_RATE = 0.18;

    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_document',
        'subtotal',
        'discount_total',
        'total_amount',
        'payment_method',
        'payment_status',
        'notes',
        'change_amount',
        'sale_status',
        'sold_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'sold_at' => 'datetime',
    ];

    protected $appends = [
        'igv_total',
    ];

    public function cashier()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class);
    }

    public function getIgvTotalAttribute(): float
    {
        $grossTotal = (float) $this->total_amount;
        $netTotal = $grossTotal > 0 ? round($grossTotal / (1 + self::TAX_RATE), 2) : 0.0;

        return round($grossTotal - $netTotal, 2);
    }

}