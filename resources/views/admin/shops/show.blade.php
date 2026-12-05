@extends('layouts.admin')

@section('title', "{$shop->name} — Nearbi Admin")

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.shops.index') }}" class="text-xs text-emerald-600 hover:underline">← Back to Shops</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $shop->name }}</h1>
            <p class="text-sm text-slate-500">{{ $shop->address }}, {{ $shop->city }} {{ $shop->pincode }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ $shop->directions_url }}" target="_blank" class="px-3 py-1.5 text-sm bg-slate-900 text-white rounded-lg">Directions ↗</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 text-sm">
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-500 uppercase">Owner</div>
            <div class="font-medium mt-1">{{ $shop->user?->name }}</div>
            <div class="text-slate-500">{{ $shop->user?->email }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-500 uppercase">Hours</div>
            <div class="font-medium mt-1">{{ $shop->opening_time ?? '—' }} - {{ $shop->closing_time ?? '—' }}</div>
            <div class="text-slate-500">{{ $shop->is_open_now ? 'Open now' : 'Closed now' }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-500 uppercase">Ordering</div>
            <div class="font-medium mt-1">{{ $shop->supports_ordering ? 'Online Ordering Enabled' : 'Browse Only' }}</div>
            <div class="text-slate-500">Min order: ₹{{ number_format($shop->min_order_amount, 2) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-semibold text-slate-900 text-sm">
            Listings ({{ $shop->listings->count() }})
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Product</th>
                    <th class="px-4 py-2.5">Price</th>
                    <th class="px-4 py-2.5">Stock</th>
                    <th class="px-4 py-2.5">Last Confirmed</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shop->listings as $listing)
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $listing->product?->name }}</td>
                        <td class="px-4 py-2.5">₹{{ number_format($listing->discounted_price, 2) }}</td>
                        <td class="px-4 py-2.5">{{ $listing->stock_quantity }} ({{ $listing->stock_status }})</td>
                        <td class="px-4 py-2.5 text-xs text-slate-500">{{ $listing->last_confirmed_at?->diffForHumans() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">No listings yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
