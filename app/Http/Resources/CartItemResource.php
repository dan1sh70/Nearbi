<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $listing = $this->shopListing;
        $unitPrice = $listing ? (float) $listing->discounted_price : 0.0;

        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'shop_listing_id' => $this->shop_listing_id,
            'product_id' => $this->product_id,
            'quantity' => (int) $this->quantity,
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'product' => new ProductResource($this->whenLoaded('product')),
            'listing' => new ShopListingResource($this->whenLoaded('shopListing')),
        ];
    }
}
