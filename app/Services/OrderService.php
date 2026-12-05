<?php

namespace App\Services;

use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShopListing;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function place(User $customer, array $data): Order
    {
        $cartItems = CartItem::with(['shop', 'shopListing', 'product'])
            ->where('customer_id', $customer->id)
            ->get();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages(['cart' => ['Your cart is empty.']]);
        }

        $shop = $cartItems->first()->shop;
        if (! $shop || ! $shop->is_active || ! $shop->is_verified) {
            throw ValidationException::withMessages(['shop' => ['This shop is currently unavailable.']]);
        }

        if (! $shop->supports_ordering) {
            throw ValidationException::withMessages(['shop' => ['This shop does not accept online orders.']]);
        }

        $deliveryAddress = null;
        if (($data['type'] ?? 'pickup') === 'delivery') {
            if (! empty($data['delivery_address_id'])) {
                $addr = Address::where('user_id', $customer->id)->findOrFail($data['delivery_address_id']);
                $deliveryAddress = [
                    'name' => $addr->name ?? $customer->name,
                    'phone' => $addr->phone ?? $customer->phone,
                    'address' => $addr->address,
                    'city' => $addr->city,
                    'pincode' => $addr->pincode,
                    'lat' => $addr->latitude,
                    'lng' => $addr->longitude,
                ];
            } elseif (! empty($data['delivery_address'])) {
                $deliveryAddress = $data['delivery_address'];
            } else {
                throw ValidationException::withMessages(['delivery_address_id' => ['Delivery address is required for delivery orders.']]);
            }
        }

        $order = DB::transaction(function () use ($customer, $shop, $cartItems, $data, $deliveryAddress) {
            $subtotal = 0;
            $totalDiscount = 0;
            $preparedItems = [];

            foreach ($cartItems as $cartItem) {
                $listing = ShopListing::where('id', $cartItem->shop_listing_id)
                    ->lockForUpdate()
                    ->first();

                if (! $listing || ! $listing->is_active || $listing->stock_status === 'out_of_stock') {
                    throw ValidationException::withMessages([
                        'cart' => ["\"{$cartItem->product->name}\" is no longer available."],
                    ]);
                }

                if ($listing->stock_quantity < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for \"{$cartItem->product->name}\". Available: {$listing->stock_quantity}."],
                    ]);
                }

                $unitPrice = (float) $listing->discounted_price;
                $originalUnitPrice = (float) $listing->price;
                $itemDiscount = max(0, ($originalUnitPrice - $unitPrice) * $cartItem->quantity);
                $lineTotal = round($unitPrice * $cartItem->quantity, 2);

                $subtotal += $originalUnitPrice * $cartItem->quantity;
                $totalDiscount += $itemDiscount;

                $newQty = $listing->stock_quantity - $cartItem->quantity;
                $listing->update([
                    'stock_quantity' => $newQty,
                    'stock_status' => $newQty <= 0 ? 'out_of_stock' : ($newQty <= 3 ? 'limited' : 'in_stock'),
                ]);

                $preparedItems[] = [
                    'product_id' => $cartItem->product_id,
                    'shop_listing_id' => $listing->id,
                    'product_name' => $cartItem->product->name,
                    'product_image' => $cartItem->product->images[0] ?? null,
                    'unit_price' => $unitPrice,
                    'discount_amount' => round($itemDiscount, 2),
                    'quantity' => $cartItem->quantity,
                    'total_price' => $lineTotal,
                    'created_at' => now(),
                ];
            }

            $netTotal = round(max(0, $subtotal - $totalDiscount), 2);
            if ($shop->min_order_amount > 0 && $netTotal < $shop->min_order_amount) {
                throw ValidationException::withMessages([
                    'cart' => ["Minimum order amount for this shop is ₹{$shop->min_order_amount}."],
                ]);
            }

            $order = Order::create([
                'order_number' => 'NRB-' . strtoupper(Str::random(8)),
                'customer_id' => $customer->id,
                'shop_id' => $shop->id,
                'status' => 'pending',
                'type' => $data['type'] ?? 'pickup',
                'subtotal' => round($subtotal, 2),
                'delivery_charge' => 0,
                'discount_amount' => round($totalDiscount, 2),
                'total_amount' => $netTotal,
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'] ?? 'cod',
                'delivery_address' => $deliveryAddress,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $order->items()->create($itemData);
            }

            CartItem::where('customer_id', $customer->id)->delete();

            return $order->load(['items', 'shop']);
        });

        Cache::increment('nearbi_search_version');
        event(new OrderPlaced($order));

        return $order;
    }

    public function cancelByCustomer(Order $order, ?string $reason = null): Order
    {
        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => ['Only pending orders can be cancelled by the customer.'],
            ]);
        }

        return $this->terminateAndRestoreStock($order, 'cancelled', 'customer', $reason);
    }

    public function rejectByShopkeeper(Order $order, string $reason): Order
    {
        if (! in_array($order->status, ['pending', 'confirmed'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Only pending or confirmed orders can be rejected.'],
            ]);
        }

        return $this->terminateAndRestoreStock($order, 'rejected', 'shopkeeper', $reason);
    }

    public function updateStatus(Order $order, string $newStatus): Order
    {
        $allowedTransitions = [
            'pending' => ['confirmed'],
            'confirmed' => ['preparing'],
            'preparing' => ['ready'],
            'ready' => ['out_for_delivery', 'delivered'],
            'out_for_delivery' => ['delivered'],
        ];

        $previousStatus = $order->status;
        $validNext = $allowedTransitions[$previousStatus] ?? [];

        if (! in_array($newStatus, $validNext, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot transition order from {$previousStatus} to {$newStatus}."],
            ]);
        }

        $updates = ['status' => $newStatus];
        if ($newStatus === 'delivered' && $order->payment_method === 'cod') {
            $updates['payment_status'] = 'paid';
        }

        $order->update($updates);
        event(new OrderStatusUpdated($order->fresh(), $previousStatus, $newStatus));

        return $order->fresh(['items', 'shop']);
    }

    private function terminateAndRestoreStock(Order $order, string $newStatus, string $actor, ?string $reason): Order
    {
        $previousStatus = $order->status;

        DB::transaction(function () use ($order, $newStatus, $actor, $reason) {
            $order->loadMissing('items');

            foreach ($order->items as $item) {
                if (! $item->shop_listing_id) {
                    continue;
                }

                $listing = ShopListing::where('id', $item->shop_listing_id)->lockForUpdate()->first();
                if ($listing) {
                    $restoredQty = $listing->stock_quantity + $item->quantity;
                    $listing->update([
                        'stock_quantity' => $restoredQty,
                        'stock_status' => $restoredQty > 3 ? 'in_stock' : ($restoredQty > 0 ? 'limited' : 'out_of_stock'),
                    ]);
                }
            }

            $order->update([
                'status' => $newStatus,
                'cancelled_by' => $actor,
                'cancel_reason' => $reason,
            ]);
        });

        Cache::increment('nearbi_search_version');
        event(new OrderStatusUpdated($order->fresh(), $previousStatus, $newStatus));

        return $order->fresh(['items', 'shop']);
    }
}
