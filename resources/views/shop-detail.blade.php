@extends('layouts.web')

@section('title', "{$shop->name} — {$shop->city} · Nearbi")

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-8 py-6 flex flex-col gap-8">

        <!-- Breadcrumb -->
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-light-on-surface-variant">
                <a href="{{ route('web.home') }}" class="hover:text-light-primary">Home</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span>{{ $shop->city }}</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span class="text-light-on-surface font-medium">{{ $shop->name }}</span>
            </nav>
            <a href="{{ route('web.search') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-light-primary hover:underline">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to map results</span>
            </a>
        </div>

        <!-- Shop Hero Overview -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7">
                <div class="relative h-72 rounded-xl overflow-hidden bg-light-surface-container-low border border-light-outline-variant/60">
                    <div id="shop-detail-map" class="w-full h-full z-10"></div>
                    <div id="shop-route-info" class="hidden absolute top-3 left-3 z-20 px-3 py-1.5 rounded-full bg-light-surface-container-lowest/95 border border-light-primary/30 shadow text-xs font-semibold text-light-on-surface"></div>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-5">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1 {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            <span>{{ $shop->is_open_now ? 'Open now' : 'Closed' }} · {{ substr((string) $shop->opening_time, 0, 5) }} – {{ substr((string) $shop->closing_time, 0, 5) }}</span>
                        </span>
                        <span class="px-3 py-1 rounded-full bg-light-surface-container text-light-on-surface-variant text-xs font-semibold">Verified shop</span>
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-bold text-light-on-surface">{{ $shop->name }}</h1>
                    <p class="text-sm text-light-on-surface-variant">{{ $shop->description ?: "Verified local store in {$shop->city} with live shelf stock." }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-3 border-y border-light-outline-variant/60 text-sm">
                    <div>
                        <span class="text-xs font-semibold text-light-on-surface-variant">Address</span>
                        <div class="font-medium text-light-on-surface">{{ $shop->address }}, {{ $shop->city }}</div>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-light-on-surface-variant">Contact & Ordering</span>
                        <div class="font-medium text-light-on-surface">{{ $shop->phone ?? '—' }} · {{ $shop->supports_ordering ? 'Pickup/Delivery' : 'Walk-in only' }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3 flex-wrap">
                    <button type="button" onclick="drawShopRoute()"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container text-sm font-semibold transition">
                        <i data-lucide="navigation" class="w-4 h-4"></i>
                        <span>Show route on map</span>
                    </button>
                    <a href="{{ $shop->directions_url }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-5 py-3 rounded-full border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low text-sm font-semibold text-light-on-surface transition">
                        <i data-lucide="map-pin" class="w-4 h-4"></i>
                        <span>Google Maps ↗</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- In-Stock Catalog -->
        <section class="flex flex-col gap-5">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h2 class="font-headline text-2xl font-bold text-light-on-surface">In-stock catalog</h2>
                    <p class="text-xs text-light-on-surface-variant">{{ $listings->total() }} items available at {{ $shop->name }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
                @forelse ($listings as $listing)
                    <div class="flex flex-col rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 overflow-hidden h-full">
                        <a href="{{ route('web.product', $listing->product) }}" class="aspect-[4/3] bg-light-surface-container-low overflow-hidden relative flex items-center justify-center">
                            @if ($listing->product?->images[0] ?? null)
                                <img src="{{ $listing->product->images[0] }}" alt="{{ $listing->product->name }}" class="w-full h-full object-cover">
                            @else
                                <i data-lucide="package" class="w-10 h-10 text-light-outline"></i>
                            @endif
                            @if ($listing->discount_label)
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-deal text-on-deal text-[11px] font-semibold">{{ $listing->discount_label }}</span>
                            @endif
                        </a>
                        <div class="p-4 flex flex-col gap-3 flex-1 justify-between">
                            <div>
                                <a href="{{ route('web.product', $listing->product) }}" class="font-title text-sm font-semibold text-light-on-surface hover:text-light-primary">
                                    {{ $listing->product?->name }} {{ $listing->product?->unit ? "({$listing->product->unit})" : '' }}
                                </a>
                                <div class="text-xs font-semibold mt-1 {{ $listing->stock_status === 'in_stock' ? 'text-in-stock' : 'text-limited' }}">
                                    {{ $listing->stock_quantity }} {{ str_replace('_', ' ', $listing->stock_status) }}
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-3 border-t border-light-surface-container tabular-nums">
                                <div>
                                    <span class="font-title text-base font-bold text-light-on-surface">₹{{ number_format($listing->discounted_price, 0) }}</span>
                                    @if ($listing->discounted_price < $listing->price)
                                        <span class="text-xs text-light-on-surface-variant line-through ml-1">₹{{ number_format($listing->price, 0) }}</span>
                                    @endif
                                </div>
                                <a href="{{ route('web.product', $listing->product) }}" class="px-3 py-1 rounded-full bg-light-primary text-light-on-primary text-xs font-semibold hover:bg-light-primary-container">
                                    Compare
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-4 p-8 text-center rounded-xl bg-light-surface-container-lowest border border-light-outline-variant text-sm text-light-on-surface-variant">
                        No active listings in this shop.
                    </div>
                @endforelse
            </div>

            <div>{{ $listings->links() }}</div>
        </section>
    </main>
@endsection

@push('scripts')
<script>
    let shopMap, shopRouteLayer;
    const shopLat = {{ (float) $shop->latitude }};
    const shopLng = {{ (float) $shop->longitude }};
    const sCenterLat = {{ (float) config('nearbi.seed.center_lat', 12.9716) }};
    const sCenterLng = {{ (float) config('nearbi.seed.center_lng', 77.5946) }};

    async function drawShopRoute(fromLat = sCenterLat, fromLng = sCenterLng) {
        if (!shopMap || !shopRouteLayer) return;
        shopRouteLayer.clearLayers();
        L.circleMarker([fromLat, fromLng], { radius: 6, color: '#fff', fillColor: '#004AC6', fillOpacity: 1, weight: 2 }).addTo(shopRouteLayer).bindPopup('You');
        let coords = [[fromLat, fromLng], [shopLat, shopLng]];
        let summary = 'Direct route shown';
        try {
            const res = await fetch(`https://router.project-osrm.org/route/v1/foot/${fromLng},${fromLat};${shopLng},${shopLat}?overview=full&geometries=geojson`);
            const json = await res.json();
            if (json.routes && json.routes.length > 0) {
                const r = json.routes[0];
                coords = r.geometry.coordinates.map(([x, y]) => [y, x]);
                summary = `${(r.distance / 1000).toFixed(2)} km · ~${Math.max(1, Math.round(r.duration / 60))} min walk`;
            }
        } catch (_) {}
        const line = L.polyline(coords, { color: '#004AC6', weight: 4, dashArray: '8 6' }).addTo(shopRouteLayer);
        shopMap.fitBounds(line.getBounds().pad(0.25));
        const info = document.getElementById('shop-route-info');
        info.textContent = summary;
        info.classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        shopMap = L.map('shop-detail-map').setView([shopLat, shopLng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(shopMap);
        shopRouteLayer = L.layerGroup().addTo(shopMap);
        L.marker([shopLat, shopLng]).addTo(shopMap).bindPopup(@json($shop->name)).openPopup();
    });
</script>
@endpush
