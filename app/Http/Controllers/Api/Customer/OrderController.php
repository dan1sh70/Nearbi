<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['items', 'shop'])
            ->where('customer_id', $request->user()->id)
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

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['sometimes', 'in:pickup,delivery'],
            'payment_method' => ['sometimes', 'in:cod,online'],
            'delivery_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'delivery_address' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->orderService->place($request->user(), $data);

        return response()->json([
            'message' => 'Order placed successfully.',
            'order' => new OrderResource($order),
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return response()->json([
            'order' => new OrderResource($order->load(['items', 'shop'])),
        ]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $updated = $this->orderService->cancelByCustomer($order, $request->input('reason'));

        return response()->json([
            'message' => 'Order cancelled.',
            'order' => new OrderResource($updated),
        ]);
    }
}
