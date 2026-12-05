@extends('layouts.shopkeeper')

@section('title', 'Orders — Nearbi Shopkeeper')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Shop Orders</h1>
        <p class="text-sm text-slate-500">Confirm, prepare, deliver, or reject orders</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Order #</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr x-data="{ rejecting: false }">
                        <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $order->order_number }}</td>
                        <td class="px-4 py-3">{{ $order->customer?->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            @foreach ($order->items as $item)
                                <div>{{ $item->quantity }}x {{ $item->product_name }}</div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 font-medium">₹{{ number_format($order->total_amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-800">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @php
                                $nextMap = [
                                    'pending' => 'confirmed',
                                    'confirmed' => 'preparing',
                                    'preparing' => 'ready',
                                    'ready' => $order->type === 'delivery' ? 'out_for_delivery' : 'delivered',
                                    'out_for_delivery' => 'delivered',
                                ];
                                $next = $nextMap[$order->status] ?? null;
                            @endphp
                            @if ($next)
                                <form method="POST" action="{{ route('shopkeeper.orders.status', $order) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $next }}">
                                    <button type="submit" class="px-2.5 py-1 text-xs bg-emerald-600 text-white rounded hover:bg-emerald-700">
                                        Mark {{ ucfirst(str_replace('_', ' ', $next)) }}
                                    </button>
                                </form>
                            @endif

                            @if (in_array($order->status, ['pending', 'confirmed'], true))
                                <button type="button" @click="rejecting = !rejecting" class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 rounded">
                                    Reject
                                </button>
                                <div x-show="rejecting" class="mt-2 text-left">
                                    <form method="POST" action="{{ route('shopkeeper.orders.reject', $order) }}" class="flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="reason" placeholder="Reason..." required class="flex-1 px-2 py-1 text-xs border rounded">
                                        <button type="submit" class="px-2 py-1 text-xs bg-rose-600 text-white rounded">Confirm</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No orders yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($orders, 'links'))
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
