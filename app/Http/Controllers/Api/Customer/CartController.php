<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\ShopListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = CartItem::with(['shopListing', 'product.brand', 'product.category'])
            ->where('customer_id', $request->user()->id)
            ->get();

        $total = $items->sum(fn (CartItem $item) => ($item->shopListing?->discounted_price ?? 0) * $item->quantity);

        return response()->json([
            'shop_id' => $items->first()?->shop_id,
            'items' => CartItemResource::collection($items),
            'total_amount' => round((float) $total, 2),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $maxQty = (int) config('nearbi.orders.max_cart_quantity', 20);
        $data = $request->validate([
            'shop_listing_id' => ['required', 'integer', 'exists:shop_listings,id'],
            'quantity' => ['required', 'integer', 'min:1', "max:{$maxQty}"],
        ]);

        $listing = ShopListing::with('shop')->findOrFail($data['shop_listing_id']);
        $shop = $listing->shop;

        if (! $shop || ! $shop->is_active || ! $shop->is_verified || ! $listing->is_active) {
            return response()->json(['message' => 'This listing is currently unavailable.'], 422);
        }

        if (! $shop->supports_ordering) {
            return response()->json(['message' => 'This shop does not accept online orders.'], 422);
        }

        if ($listing->stock_status === 'out_of_stock' || $listing->stock_quantity < $data['quantity']) {
            return response()->json(['message' => 'Insufficient stock available.'], 422);
        }

        $userId = $request->user()->id;
        $existingShopId = CartItem::where('customer_id', $userId)->value('shop_id');
        if ($existingShopId && $existingShopId !== $listing->shop_id) {
            return response()->json([
                'message' => 'Your cart contains items from another shop. Clear your cart first.',
            ], 422);
        }

        $cartItem = CartItem::where('customer_id', $userId)
            ->where('shop_listing_id', $listing->id)
            ->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + $data['quantity'];
            if ($newQty > $maxQty) {
                return response()->json(['message' => "Maximum quantity per item is {$maxQty}."], 422);
            }
            if ($newQty > $listing->stock_quantity) {
                return response()->json(['message' => 'Insufficient stock available.'], 422);
            }
            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cartItem = CartItem::create([
                'customer_id' => $userId,
                'shop_id' => $listing->shop_id,
                'shop_listing_id' => $listing->id,
                'product_id' => $listing->product_id,
                'quantity' => $data['quantity'],
            ]);
        }

        return response()->json([
            'message' => 'Item added to cart.',
            'item' => new CartItemResource($cartItem->load(['shopListing', 'product'])),
        ], 201);
    }

    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        if ($cartItem->customer_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $maxQty = (int) config('nearbi.orders.max_cart_quantity', 20);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', "max:{$maxQty}"],
        ]);

        if ($cartItem->shopListing->stock_quantity < $data['quantity']) {
            return response()->json(['message' => 'Insufficient stock available.'], 422);
        }

        $cartItem->update(['quantity' => $data['quantity']]);

        return response()->json([
            'message' => 'Cart updated.',
            'item' => new CartItemResource($cartItem->fresh()->load(['shopListing', 'product'])),
        ]);
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse
    {
        if ($cartItem->customer_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $cartItem->delete();

        return response()->json(['message' => 'Item removed from cart.']);
    }

    public function clear(Request $request): JsonResponse
    {
        CartItem::where('customer_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Cart cleared.']);
    }
}
