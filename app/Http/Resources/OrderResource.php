<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_id' => $this->customer_id,
            'shop_id' => $this->shop_id,
            'status' => $this->status,
            'type' => $this->type,
            'subtotal' => (float) $this->subtotal,
            'delivery_charge' => (float) $this->delivery_charge,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'delivery_address' => $this->delivery_address,
            'notes' => $this->notes,
            'cancelled_by' => $this->cancelled_by,
            'cancel_reason' => $this->cancel_reason,
            'shop' => new ShopResource($this->whenLoaded('shop')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'shop_listing_id' => $item->shop_listing_id,
                'product_name' => $item->product_name,
                'product_image' => $item->product_image,
                'unit_price' => (float) $item->unit_price,
                'discount_amount' => (float) $item->discount_amount,
                'quantity' => (int) $item->quantity,
                'total_price' => (float) $item->total_price,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
