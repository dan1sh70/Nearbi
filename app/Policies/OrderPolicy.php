<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer()) {
            return $order->customer_id === $user->id;
        }

        if ($user->isShopkeeper()) {
            return $user->shop?->id === $order->shop_id;
        }

        return false;
    }
}
