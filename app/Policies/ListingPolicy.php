<?php

namespace App\Policies;

use App\Models\ShopListing;
use App\Models\User;

class ListingPolicy
{
    public function view(User $user, ShopListing $listing): bool
    {
        return $user->shop?->id === $listing->shop_id;
    }

    public function update(User $user, ShopListing $listing): bool
    {
        return $user->shop?->id === $listing->shop_id;
    }

    public function delete(User $user, ShopListing $listing): bool
    {
        return $user->shop?->id === $listing->shop_id;
    }
}
