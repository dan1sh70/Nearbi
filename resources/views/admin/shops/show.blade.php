@extends('layouts.admin')

@section('title', "{$shop->name} — Nearbi Admin")

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.shops.index') }}" class="text-xs text-emerald-600 hover:underline">← Back to Shops</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $shop->name }}</h1>
            <p class="text-sm text-slate-500">{{ $shop->address }}, {{ $shop->city }} {{ $shop->pincode }}</p>
        </div>
        <div class="flex items-center gap-2"
             x-data="{ approved: @js($shop->verification_status === 'approved'), busy: false }">
            <form x-show="!approved" method="POST" action="{{ route('admin.shops.approve', $shop) }}"
                  @submit.prevent="
                      if (busy) return;
                      busy = true;
                      const res = await window.http.patch($el.action);
                      busy = false;
                      if (!res.ok) { $store.toast.error(res.message); return; }
                      approved = true;
                      $store.toast.success(res.message);
                  ">
                @csrf
                @method('PATCH')
                <button type="submit" :disabled="busy"
                        class="px-3.5 py-2 text-sm font-medium bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 disabled:opacity-50">
                    <span x-text="busy ? 'Approving...' : 'Approve Shop'"></span>
                </button>
            </form>
            <a href="{{ $shop->directions_url }}" target="_blank" class="px-3.5 py-2 text-sm font-medium bg-slate-900 text-white rounded-xl hover:bg-slate-800">
                Directions ↗
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <div class="lg:col-span-5 space-y-4 text-sm">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Owner</div>
                <div class="font-semibold mt-1">{{ $shop->user?->name }}</div>
                <div class="text-slate-500">{{ $shop->user?->email }} · {{ $shop->phone }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Hours & Status</div>
                <div class="font-semibold mt-1">{{ $shop->opening_time ?? '—' }} - {{ $shop->closing_time ?? '—' }}</div>
                <div class="text-slate-500 mt-0.5">
                    Verification: <span class="font-medium">{{ ucfirst($shop->verification_status) }}</span> ·
                    {{ $shop->is_open_now ? 'Open now' : 'Closed now' }}
                </div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Ordering</div>
                <div class="font-semibold mt-1">{{ $shop->supports_ordering ? 'Online Ordering Enabled' : 'Browse Only' }}</div>
                <div class="text-slate-500">Min order: ₹{{ number_format($shop->min_order_amount, 2) }}</div>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100 text-xs font-semibold text-slate-600 flex justify-between">
                <span>Shop Pin Location</span>
                <span class="font-mono">{{ $shop->latitude }}, {{ $shop->longitude }}</span>
            </div>
            <div id="admin-shop-map" class="w-full h-64 z-10"></div>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const lat = {{ (float) $shop->latitude }};
            const lng = {{ (float) $shop->longitude }};
            const map = L.map('admin-shop-map').setView([lat, lng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);
            L.marker([lat, lng]).addTo(map).bindPopup(@json($shop->name)).openPopup();
        });
    </script>
@endsection
