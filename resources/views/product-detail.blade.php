@extends('layouts.web')

@section('title', "{$product->name} — Nearbi")

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-8 py-6 flex flex-col gap-8">

        <!-- Breadcrumb & Back -->
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-light-on-surface-variant">
                <a href="{{ route('web.home') }}" class="hover:text-light-primary">Home</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span>{{ $product->category?->name ?? 'Catalogue' }}</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span class="text-light-on-surface font-medium">{{ $product->name }}</span>
            </nav>
            <a href="{{ route('web.search', ['q' => $product->name]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-light-primary hover:underline">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to map results</span>
            </a>
        </div>

        <!-- Product Overview: Image (5 cols) + Details & Mini Map (7 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start">
            <div class="lg:col-span-5">
                <div class="aspect-[4/3] rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 overflow-hidden flex items-center justify-center">
                    @if ($product->images[0] ?? null)
                        <img src="{{ $product->images[0] }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        <i data-lucide="package" class="w-16 h-16 text-light-outline"></i>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-7 flex flex-col gap-6">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="font-label text-xs font-semibold text-light-primary uppercase tracking-wide">{{ $product->brand?->name ?? 'Nearbi' }}</span>
                        @if ($product->barcode)
                            <span class="font-mono text-xs text-light-on-surface-variant">Barcode {{ $product->barcode }}</span>
                        @endif
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-in-stock-container text-on-in-stock-container text-xs font-semibold">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                            <span>{{ $shopEntries->where('stock_status', '!=', 'out_of_stock')->count() }} shops in stock</span>
                        </span>
                    </div>
                    <h1 class="font-headline text-2xl sm:text-3xl font-bold text-light-on-surface">
                        {{ $product->name }} {{ $product->unit ? "({$product->unit})" : '' }}
                    </h1>
                    @if ($product->description)
                        <p class="text-sm text-light-on-surface-variant max-w-prose">{{ $product->description }}</p>
                    @endif
                </div>

                @if ($bestShop)
                    <div class="rounded-lg bg-light-surface-container-lowest border border-light-primary/30 shadow-sm p-5 flex items-center justify-between gap-4 flex-wrap">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-deal-container text-on-deal-container text-xs font-semibold">Best nearby price</span>
                                <span class="text-xs text-light-on-surface-variant tabular-nums">
                                    {{ $shopEntries->count() }} shops · ₹{{ number_format($minPrice, 0) }} – ₹{{ number_format($maxPrice, 0) }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="font-headline text-2xl font-bold text-light-on-surface tabular-nums">₹{{ number_format($bestShop['discounted_price'], 0) }}</span>
                                @if ($bestShop['discounted_price'] < $bestShop['price'])
                                    <span class="text-sm text-light-on-surface-variant line-through tabular-nums">₹{{ number_format($bestShop['price'], 0) }}</span>
                                @endif
                                <span class="text-xs text-light-on-surface">at <strong>{{ $bestShop['name'] }}</strong> · {{ $bestShop['distance_km'] }} km</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" onclick="drawProductRoute({{ $bestShop['location']['lat'] }}, {{ $bestShop['location']['lng'] }}, @js($bestShop['name']))"
                                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-light-primary text-light-on-primary text-sm font-semibold hover:bg-light-primary-container transition">
                                <i data-lucide="navigation" class="w-4 h-4"></i>
                                <span>Show route</span>
                            </button>
                            <a href="{{ $bestShop['directions_url'] }}" target="_blank"
                               class="inline-flex items-center gap-1 px-4 py-2.5 rounded-full border border-light-outline-variant bg-light-surface-container-lowest text-sm font-semibold text-light-on-surface hover:bg-light-surface-container-low transition">
                                <span>Google Maps ↗</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Mini Leaflet Map -->
                <div class="relative rounded-lg border border-light-outline-variant/60 bg-light-surface-container-low h-56 overflow-hidden">
                    <div id="product-mini-map" class="w-full h-full z-10"></div>
                    <div id="product-route-info" class="hidden absolute top-3 left-3 z-20 px-3 py-1.5 rounded-full bg-light-surface-container-lowest/95 border border-light-primary/30 shadow text-xs font-semibold text-light-on-surface"></div>
                </div>
            </div>
        </section>

        <!-- Sortable & Filterable Comparison Table -->
        <section aria-label="Nearby shop price comparison" class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h2 class="font-headline text-2xl font-bold text-light-on-surface">Nearby shops stocking this item</h2>
                    <p class="text-xs text-light-on-surface-variant">Click Price or Distance headers to sort.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="filter-instock" aria-pressed="false"
                            class="px-3 py-1.5 rounded-full border border-light-outline-variant bg-light-surface-container-lowest text-xs font-semibold text-light-on-surface">
                        In stock only
                    </button>
                    <button type="button" id="filter-open" aria-pressed="false"
                            class="px-3 py-1.5 rounded-full border border-light-outline-variant bg-light-surface-container-lowest text-xs font-semibold text-light-on-surface">
                        Open now
                    </button>
                </div>
            </div>

            <div class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 shadow-sm overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-light-surface-container-low/70 border-b border-light-outline-variant/60">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold text-light-on-surface-variant">Shop</th>
                            <th class="px-4 py-3 text-xs font-semibold">
                                <button type="button" id="sort-price-btn" class="inline-flex items-center gap-1 text-light-primary hover:underline">
                                    <span>Price</span>
                                    <i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i>
                                </button>
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold">
                                <button type="button" id="sort-distance-btn" class="inline-flex items-center gap-1 text-light-on-surface-variant hover:text-light-on-surface">
                                    <span>Distance</span>
                                    <i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i>
                                </button>
                            </th>
                            <th class="px-4 py-3 text-xs font-semibold text-light-on-surface-variant">Stock</th>
                            <th class="px-4 py-3 text-xs font-semibold text-light-on-surface-variant">Hours</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-light-on-surface-variant">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="comparison-tbody" class="divide-y divide-light-surface-container">
                        @forelse ($shopEntries as $entry)
                            <tr data-price="{{ $entry['discounted_price'] }}"
                                data-distance="{{ $entry['distance_km'] }}"
                                data-instock="{{ $entry['stock_status'] !== 'out_of_stock' ? 'true' : 'false' }}"
                                data-open="{{ $entry['is_open_now'] ? 'true' : 'false' }}"
                                class="hover:bg-light-surface-container-low transition">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <a href="{{ route('web.shop', $entry['shop_id']) }}" class="font-title text-sm font-semibold text-light-on-surface hover:text-light-primary">{{ $entry['name'] }}</a>
                                        @foreach ($entry['badges'] as $badge)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badge === 'cheapest' ? 'bg-deal-container text-on-deal-container' : 'bg-light-surface-variant text-light-on-surface-variant' }}">
                                                {{ ucfirst(str_replace('_', ' ', $badge)) }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <p class="text-xs text-light-on-surface-variant">{{ $entry['address'] }}</p>
                                </td>
                                <td class="px-4 py-4 tabular-nums">
                                    <div class="font-title text-sm font-bold text-light-on-surface">₹{{ number_format($entry['discounted_price'], 0) }}</div>
                                    @if ($entry['discounted_price'] < $entry['price'])
                                        <div class="text-xs text-light-on-surface-variant line-through">₹{{ number_format($entry['price'], 0) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 tabular-nums text-sm text-light-on-surface">{{ $entry['distance_km'] }} km</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $entry['stock_status'] === 'in_stock' ? 'bg-in-stock-container text-on-in-stock-container' : ($entry['stock_status'] === 'limited' ? 'bg-limited-container text-on-limited-container' : 'bg-out-of-stock-container text-on-out-of-stock-container') }}">
                                        {{ ucfirst(str_replace('_', ' ', $entry['stock_status'])) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-xs font-semibold {{ $entry['is_open_now'] ? 'text-open-now' : 'text-closed' }}">
                                    {{ $entry['is_open_now'] ? 'Open now' : 'Closed' }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" onclick="drawProductRoute({{ $entry['location']['lat'] }}, {{ $entry['location']['lng'] }}, @js($entry['name']))"
                                                class="px-3 py-1.5 rounded-full bg-light-primary text-light-on-primary text-xs font-semibold hover:bg-light-primary-container">
                                            Show route
                                        </button>
                                        <a href="{{ $entry['directions_url'] }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-light-outline-variant bg-light-surface-container-lowest text-xs font-semibold text-light-on-surface hover:bg-light-surface-container-low">
                                            Google Maps ↗
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-light-on-surface-variant">No nearby shops currently list this product.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
<script>
    let productMap, productRouteLayer;
    const pCenterLat = {{ (float) ($loc['lat'] ?? config('nearbi.seed.center_lat', 12.9716)) }};
    const pCenterLng = {{ (float) ($loc['lng'] ?? config('nearbi.seed.center_lng', 77.5946)) }};
    window.addEventListener('nearbi-location-changed', () => window.location.reload());

    async function drawProductRoute(destLat, destLng, name) {
        if (!productMap || !productRouteLayer) return;
        productRouteLayer.clearLayers();
        let coords = [[pCenterLat, pCenterLng], [destLat, destLng]];
        let summary = `${name}: direct route`;
        try {
            const res = await fetch(`https://router.project-osrm.org/route/v1/foot/${pCenterLng},${pCenterLat};${destLng},${destLat}?overview=full&geometries=geojson`);
            const json = await res.json();
            if (json.routes && json.routes.length > 0) {
                const r = json.routes[0];
                coords = r.geometry.coordinates.map(([x, y]) => [y, x]);
                summary = `${name} · ${(r.distance / 1000).toFixed(2)} km (~${Math.max(1, Math.round(r.duration / 60))} min walk)`;
            }
        } catch (_) {}
        const line = L.polyline(coords, { color: '#004AC6', weight: 4, dashArray: '8 6' }).addTo(productRouteLayer);
        productMap.fitBounds(line.getBounds().pad(0.25));
        const info = document.getElementById('product-route-info');
        info.textContent = summary;
        info.classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const shops = @json($shopEntries->values());
        productMap = L.map('product-mini-map').setView([pCenterLat, pCenterLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }).addTo(productMap);
        productRouteLayer = L.layerGroup().addTo(productMap);
        L.circleMarker([pCenterLat, pCenterLng], { radius: 6, color: '#fff', fillColor: '#004AC6', fillOpacity: 1, weight: 2 }).addTo(productMap).bindPopup('You');
        shops.forEach((s) => {
            L.marker([s.location.lat, s.location.lng]).addTo(productMap).bindPopup(`<strong>${s.name}</strong><br>₹${s.discounted_price}`);
        });

        const tbody = document.getElementById('comparison-tbody');
        let sortDir = { price: 1, distance: 1 };
        function sortTable(key) {
            const rows = Array.from(tbody.querySelectorAll('tr[data-price]'));
            sortDir[key] *= -1;
            rows.sort((a, b) => (parseFloat(a.dataset[key]) - parseFloat(b.dataset[key])) * sortDir[key]);
            rows.forEach(r => tbody.appendChild(r));
        }
        document.getElementById('sort-price-btn')?.addEventListener('click', () => sortTable('price'));
        document.getElementById('sort-distance-btn')?.addEventListener('click', () => sortTable('distance'));

        let onlyInStock = false;
        let onlyOpen = false;
        function applyFilters() {
            Array.from(tbody.querySelectorAll('tr[data-price]')).forEach(row => {
                const okStock = !onlyInStock || row.dataset.instock === 'true';
                const okOpen = !onlyOpen || row.dataset.open === 'true';
                row.classList.toggle('hidden', !(okStock && okOpen));
            });
        }
        document.getElementById('filter-instock')?.addEventListener('click', (e) => {
            onlyInStock = !onlyInStock;
            e.currentTarget.classList.toggle('bg-light-primary', onlyInStock);
            e.currentTarget.classList.toggle('text-light-on-primary', onlyInStock);
            applyFilters();
        });
        document.getElementById('filter-open')?.addEventListener('click', (e) => {
            onlyOpen = !onlyOpen;
            e.currentTarget.classList.toggle('bg-light-primary', onlyOpen);
            e.currentTarget.classList.toggle('text-light-on-primary', onlyOpen);
            applyFilters();
        });
    });
</script>
@endpush
