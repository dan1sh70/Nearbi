<?php

namespace App\Http\Controllers\Api\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderManagementController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $shop = $request->user()->shop;

        $orders = Order::with(['items', 'customer'])
            ->where('shop_id', $shop->id)
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return response()->json([
            'order' => new OrderResource($order->load(['items', 'customer'])),
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,preparing,ready,out_for_delivery,delivered'],
        ]);

        $updated = $this->orderService->updateStatus($order, $data['status']);

        return response()->json([
            'message' => 'Order status updated.',
            'order' => new OrderResource($updated),
        ]);
    }

    public function reject(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $updated = $this->orderService->rejectByShopkeeper($order, $data['reason']);

        return response()->json([
            'message' => 'Order rejected.',
            'order' => new OrderResource($updated),
        ]);
    }
}
