<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'product_id',
        'price',
        'discount_type',
        'discount_value',
        'stock_quantity',
        'stock_status',
        'is_active',
        'is_draft',
        'notes',
        'last_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'discount_value' => 'float',
            'discounted_price' => 'float',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
            'is_draft' => 'boolean',
            'last_confirmed_at' => 'datetime',
        ];
    }

    protected $appends = [
        'discounted_price',
        'discount_label',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function discountedPrice(): Attribute
    {
        return Attribute::get(function (): float {
            $price = (float) $this->price;
            $val = (float) $this->discount_value;

            $discounted = match ($this->discount_type) {
                'percent' => $price - ($price * $val / 100),
                'flat' => $price - $val,
                default => $price,
            };

            return round(max(0, $discounted), 2);
        });
    }

    protected function discountLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            $val = (float) $this->discount_value;
            if ($val <= 0 || $this->discount_type === 'none') {
                return null;
            }

            if ($this->discount_type === 'percent') {
                $formatted = fmod($val, 1.0) === 0.0 ? (int) $val : $val;

                return "{$formatted}% off";
            }

            if ($this->discount_type === 'flat') {
                $formatted = fmod($val, 1.0) === 0.0 ? (int) $val : $val;

                return "₹{$formatted} off";
            }

            return null;
        });
    }
}
