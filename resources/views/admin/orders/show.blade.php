@extends('layouts.admin')

@section('title', "Order {$order->order_number} — Nearbi Admin")

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs text-emerald-600 hover:underline">← Back to Orders</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Order #{{ $order->order_number }}</h1>
            <p class="text-sm text-slate-500">Placed {{ $order->created_at?->format('d M Y, H:i') }}</p>
        </div>
        <span class="px-3 py-1 text-sm rounded-full bg-slate-200 text-slate-800 font-medium">
            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm text-sm space-y-1">
            <h2 class="font-semibold text-slate-900 mb-2">Customer</h2>
            <div>{{ $order->customer?->name }}</div>
            <div class="text-slate-500">{{ $order->customer?->email }} · {{ $order->customer?->phone }}</div>
            <div class="text-slate-500">Type: {{ ucfirst($order->type) }} · Payment: {{ strtoupper($order->payment_method) }} ({{ $order->payment_status }})</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm text-sm space-y-1">
            <h2 class="font-semibold text-slate-900 mb-2">Shop</h2>
            <div>{{ $order->shop?->name }}</div>
            <div class="text-slate-500">{{ $order->shop?->address }}, {{ $order->shop?->city }}</div>
            <div class="text-slate-500">{{ $order->shop?->phone }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Item</th>
                    <th class="px-4 py-3 text-right">Unit Price</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->product_name }}</td>
                        <td class="px-4 py-3 text-right">₹{{ number_format($item->unit_price, 2) }}</td>
                        <td class="px-4 py-3 text-right">{{ $item->quantity }}</td>
                        <td class="px-4 py-3 text-right font-medium">₹{{ number_format($item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200 text-sm">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right font-semibold">Total Amount</td>
                    <td class="px-4 py-3 text-right font-bold text-slate-900">₹{{ number_format($order->total_amount, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
