<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'product_id' => $this->product_id,
            'price' => (float) $this->price,
            'discount_type' => $this->discount_type,
            'discount_value' => (float) $this->discount_value,
            'discounted_price' => (float) $this->discounted_price,
            'discount_label' => $this->discount_label,
            'stock_quantity' => (int) $this->stock_quantity,
            'stock_status' => $this->stock_status,
            'is_active' => (bool) $this->is_active,
            'notes' => $this->notes,
            'last_confirmed_at' => $this->last_confirmed_at?->toIso8601String(),
            'product' => new ProductResource($this->whenLoaded('product')),
            'shop' => new ShopResource($this->whenLoaded('shop')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
