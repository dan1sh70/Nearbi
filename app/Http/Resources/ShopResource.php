<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'logo' => $this->logo,
            'cover_image' => $this->cover_image,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'location' => [
                'lat' => (float) $this->latitude,
                'lng' => (float) $this->longitude,
            ],
            'distance_km' => isset($this->distance_km) ? round((float) $this->distance_km, 2) : null,
            'is_verified' => (bool) $this->is_verified,
            'is_active' => (bool) $this->is_active,
            'verification_status' => $this->verification_status,
            'rejection_reason' => $this->rejection_reason,
            'supports_ordering' => (bool) $this->supports_ordering,
            'min_order_amount' => (float) $this->min_order_amount,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'working_days' => $this->working_days ?? [],
            'is_open_now' => (bool) $this->is_open_now,
            'directions_url' => $this->directions_url,
            'map_url' => $this->map_url,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
