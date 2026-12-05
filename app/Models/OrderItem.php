<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'product_id',
        'shop_listing_id',
        'product_name',
        'product_image',
        'unit_price',
        'discount_amount',
        'quantity',
        'total_price',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'float',
            'discount_amount' => 'float',
            'quantity' => 'integer',
            'total_price' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function shopListing(): BelongsTo
    {
        return $this->belongsTo(ShopListing::class);
    }
}
