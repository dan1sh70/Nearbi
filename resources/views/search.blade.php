@extends('layouts.web')

@section('title', (request('q') ? request('q') . ' near you' : 'Search') . ' — Nearbi')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .stitch-pin {
            background: #FFFFFF;
            color: #191B23;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 9999px;
            border: 1px solid #C3C6D7;
            box-shadow: 0 4px 10px rgba(25, 27, 35, 0.14);
            white-space: nowrap;
            transition: transform 180ms ease;
        }
        .stitch-pin.cheapest {
            background: #BA0035;
            color: #FFFFFF;
            border: 2px solid #FFFFFF;
            box-shadow: 0 6px 16px rgba(186, 0, 53, 0.35);
        }
        .stitch-pin.active {
            transform: scale(1.12);
            border-color: #004AC6;
        }
    </style>
@endpush

@section('header_search')
    <div class="flex-1 max-w-xl relative" x-data>
        <form @submit.prevent="window.dispatchEvent(new CustomEvent('nearbi-search-submit', { detail: document.getElementById('sticky-q').value }))"
              role="search"
              class="flex items-center w-full rounded-full bg-light-surface-container-low border border-light-outline-variant focus-within:bg-light-surface-container-lowest focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 px-4 py-1 gap-2 transition">
            <i data-lucide="search" class="w-4 h-4 text-light-on-surface-variant shrink-0"></i>
            <input id="sticky-q" type="search" value="{{ request('q', 'Amul Butter') }}" placeholder="Search for any item near you…"
                   class="w-full border-0 bg-transparent py-1 text-sm text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-0 focus:outline-none">
            <button type="submit" class="px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container text-xs font-semibold shrink-0">
                Search
            </button>
        </form>
    </div>
@endsection

@section('content')
    <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 max-w-[1920px] w-full mx-auto"
          x-data="stitchSearchMap()" x-init="init()">

        <!-- LEFT COLUMN: Filters, Sort & Grouped Results (5 cols) -->
        <section aria-label="Search results" class="lg:col-span-5 flex flex-col border-r border-light-outline-variant bg-light-surface">

            <!-- Sticky Filter & Sort Bar -->
            <div class="bg-light-surface-container-lowest border-b border-light-outline-variant px-6 py-4 flex flex-col gap-3">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-baseline gap-2">
                        <h1 class="font-title text-lg font-semibold text-light-on-surface" x-text="q || 'Search'"></h1>
                        <span class="text-xs text-light-on-surface-variant tabular-nums" x-text="totalProducts + ' products · ' + markersCount + ' shops'"></span>
                    </div>

                    <select x-model="sort" @change="search()" aria-label="Sort results"
                            class="rounded-full border border-light-outline-variant bg-light-surface-container-low pl-3 pr-8 py-1 text-xs font-semibold text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/20">
                        <option value="price">Cheapest first</option>
                        <option value="distance">Nearest first</option>
                        <option value="relevance">Relevance</option>
                    </select>
                </div>

                <!-- Minimal Filter Row -->
                <div class="flex items-center gap-2 flex-wrap">
                    <div class="flex items-center gap-2 bg-light-surface-container-low px-3 py-1 rounded-full border border-light-outline-variant">
                        <input type="range" min="1" max="25" step="1" x-model.number="radius" @change="updateMapCenter(); search();"
                               aria-label="Search radius in kilometres" class="w-16 accent-[#004AC6] cursor-pointer">
                        <span class="font-label text-xs font-semibold text-light-primary tabular-nums" x-text="radius + ' km'"></span>
                    </div>

                    <button type="button" @click="inStock = !inStock; search();" :aria-pressed="inStock"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold transition"
                            :class="inStock ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface-container-low text-light-on-surface border border-light-outline-variant'">
                        <span>In stock</span>
                    </button>

                    <button type="button" @click="openNow = !openNow; search();" :aria-pressed="openNow"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold transition"
                            :class="openNow ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface-container-low text-light-on-surface border border-light-outline-variant'">
                        <span>Open now</span>
                    </button>

                    <button type="button" @click="useGps()"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-light-surface-container-low border border-light-outline-variant hover:border-light-primary text-xs font-semibold text-light-primary">
                        <span>Use GPS</span>
                    </button>
                </div>
            </div>

            <!-- LOADING SKELETONS -->
            <div x-show="loading" class="p-6 flex flex-col gap-4">
                <div class="rounded-lg bg-light-surface-container-lowest border border-light-outline-variant p-4 animate-pulse h-28"></div>
                <div class="rounded-lg bg-light-surface-container-lowest border border-light-outline-variant p-4 animate-pulse h-28"></div>
            </div>

            <!-- LIVE RESULTS LIST -->
            <div x-show="!loading && results.length > 0" class="p-6 flex flex-col gap-6">
                <template x-for="item in results" :key="item.product.id">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <img :src="item.product.image || 'https://placehold.co/96x96?text=Item'" :alt="item.product.name"
                                 class="w-12 h-12 rounded-md object-cover border border-light-outline-variant bg-light-surface-container-lowest shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="font-title text-base font-semibold text-light-on-surface truncate"
                                        x-text="item.product.name + (item.product.unit ? ' (' + item.product.unit + ')' : '')"></h2>
                                    <a :href="'/products/' + item.product.id" class="font-label text-xs font-semibold text-light-primary hover:underline shrink-0"
                                       x-text="'Compare ' + item.summary.shop_count + ' →'"></a>
                                </div>
                                <p class="text-xs text-light-on-surface-variant tabular-nums"
                                   x-text="'₹' + item.summary.min_price + ' – ₹' + item.summary.max_price + ' across ' + item.summary.shop_count + ' shops'"></p>
                            </div>
                        </div>

                        <template x-for="shop in item.shops" :key="shop.shop_id">
                            <article @mouseenter="highlightPin(shop.shop_id)" @click="focusShop(shop)"
                                     class="rounded-lg bg-light-surface-container-lowest p-4 flex items-center justify-between gap-4 cursor-pointer transition border"
                                     :class="selectedShopId === shop.shop_id ? 'border-light-primary ring-1 ring-light-primary/20' : 'border-light-outline-variant hover:border-light-primary'">
                                <div class="flex flex-col gap-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <a :href="'/shops/' + shop.shop_id" @click.stop class="font-title text-sm font-semibold text-light-on-surface hover:text-light-primary" x-text="shop.name"></a>
                                        <template x-for="badge in shop.badges" :key="badge">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                                  :class="badge === 'cheapest' ? 'bg-deal-container text-on-deal-container' : (badge === 'nearest' ? 'bg-light-surface-variant text-light-on-surface-variant' : 'bg-in-stock-container text-on-in-stock-container')"
                                                  x-text="badge.replace('_', ' ')"></span>
                                        </template>
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-wrap text-xs text-light-on-surface-variant tabular-nums">
                                        <span class="font-medium text-light-on-surface" x-text="shop.distance_km + ' km'"></span>
                                        <span>·</span>
                                        <span x-text="shop.address"></span>
                                        <span>·</span>
                                        <span class="font-medium" :class="shop.is_open_now ? 'text-open-now' : 'text-closed'" x-text="shop.is_open_now ? 'Open' : 'Closed'"></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <div class="text-right">
                                        <div class="font-title text-base font-bold text-light-on-surface tabular-nums" x-text="'₹' + shop.discounted_price"></div>
                                        <div x-show="shop.discounted_price < shop.price" class="text-xs text-light-on-surface-variant line-through tabular-nums" x-text="'₹' + shop.price"></div>
                                    </div>
                                    <a :href="shop.directions_url" target="_blank" @click.stop
                                       class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full text-xs font-semibold transition"
                                       :class="selectedShopId === shop.shop_id ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface hover:bg-light-surface-container-low'">
                                        <span>Directions</span>
                                    </a>
                                </div>
                            </article>
                        </template>
                    </div>
                </template>
            </div>

            <!-- EMPTY STATE -->
            <div x-show="!loading && searched && results.length === 0" class="p-8 flex flex-col items-center text-center gap-4 my-auto">
                <div class="w-14 h-14 rounded-full bg-light-surface-container flex items-center justify-center text-light-primary">
                    <i data-lucide="map-pin-off" class="w-7 h-7"></i>
                </div>
                <div class="max-w-sm">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface" x-text="suggestions?.message || 'No shops in range have this in stock'"></h2>
                    <p class="text-sm text-light-on-surface-variant mt-1">Try expanding your radius or turning off filters.</p>
                </div>
                <div class="flex items-center gap-3 flex-wrap justify-center">
                    <template x-if="suggestions?.expanded_radius_km">
                        <button type="button" @click="radius = suggestions.expanded_radius_km; updateMapCenter(); search();"
                                class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-semibold hover:bg-light-primary-container">
                            Expand radius to <span x-text="suggestions.expanded_radius_km"></span> km
                        </button>
                    </template>
                    <button type="button" @click="openNow = false; inStock = true; radius = 10; updateMapCenter(); search();"
                            class="px-5 py-2 rounded-full border border-light-outline-variant bg-light-surface-container-lowest text-xs font-semibold text-light-on-surface hover:bg-light-surface-container-low">
                        Reset filters
                    </button>
                </div>
            </div>
        </section>

        <!-- RIGHT COLUMN: Interactive Leaflet Map (7 cols) -->
        <aside aria-label="Interactive neighbourhood map"
               class="lg:col-span-7 relative bg-light-surface-container-low lg:sticky lg:top-[61px] min-h-[520px] lg:h-[calc(100vh-61px)] overflow-hidden">
            <div id="nearbi-map" class="w-full h-full z-10"></div>

            <!-- Map Legend -->
            <div class="absolute bottom-5 left-5 z-20 px-3 py-1.5 rounded-full bg-light-surface-container-lowest/95 border border-light-outline-variant shadow-sm flex items-center gap-3 text-xs font-semibold text-light-on-surface-variant">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-deal"></span> Cheapest</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-light-primary"></span> In stock</span>
                <span class="text-light-on-surface-variant/70">OpenStreetMap</span>
            </div>
        </aside>
    </main>
@endsection

@push('scripts')
<script>
    function stitchSearchMap() {
        return {
            q: @json(request('q', 'Amul Butter')),
            lat: {{ (float) request('lat', config('nearbi.seed.center_lat', 12.9716)) }},
            lng: {{ (float) request('lng', config('nearbi.seed.center_lng', 77.5946)) }},
            radius: {{ (float) request('radius', 5) }},
            sort: @json(request('sort', 'price')),
            inStock: true,
            openNow: false,
            loading: false,
            searched: false,
            results: [],
            suggestions: null,
            totalProducts: 0,
            markersCount: 0,
            selectedShopId: null,
            map: null,
            markerLayer: null,
            radiusCircle: null,
            centerMarker: null,
            leafletMarkers: {},

            init() {
                this.map = L.map('nearbi-map').setView([this.lat, this.lng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(this.map);
                this.markerLayer = L.layerGroup().addTo(this.map);
                this.updateMapCenter();
                this.search();

                window.addEventListener('nearbi-search-submit', (e) => {
                    this.q = e.detail;
                    this.search();
                });

                document.getElementById('header-location-btn')?.addEventListener('click', () => this.useGps());
            },

            updateMapCenter() {
                if (!this.map) return;
                if (this.radiusCircle) this.map.removeLayer(this.radiusCircle);
                if (this.centerMarker) this.map.removeLayer(this.centerMarker);

                this.centerMarker = L.circleMarker([this.lat, this.lng], {
                    radius: 7,
                    color: '#FFFFFF',
                    fillColor: '#004AC6',
                    fillOpacity: 1,
                    weight: 2,
                }).addTo(this.map).bindPopup('You');

                this.radiusCircle = L.circle([this.lat, this.lng], {
                    radius: this.radius * 1000,
                    color: '#2563EB',
                    fillColor: '#2563EB',
                    fillOpacity: 0.06,
                    weight: 1.5,
                    dashArray: '6 6',
                }).addTo(this.map);

                this.map.setView([this.lat, this.lng], this.radius <= 5 ? 13 : (this.radius <= 10 ? 12 : 11));
            },

            useGps() {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition((pos) => {
                    this.lat = Number(pos.coords.latitude.toFixed(6));
                    this.lng = Number(pos.coords.longitude.toFixed(6));
                    document.getElementById('header-location-label').textContent = `${this.lat.toFixed(3)}, ${this.lng.toFixed(3)}`;
                    this.updateMapCenter();
                    this.search();
                });
            },

            async search() {
                if (!this.q || !this.q.trim()) return;
                this.loading = true;
                try {
                    const params = new URLSearchParams({
                        q: this.q.trim(),
                        lat: this.lat,
                        lng: this.lng,
                        radius: this.radius,
                        sort: this.sort,
                        in_stock: this.inStock ? '1' : '0',
                    });
                    if (this.openNow) params.set('open_now', '1');

                    const [searchRes, markersRes] = await Promise.all([
                        fetch('/api/search?' + params.toString()),
                        fetch('/api/map/markers?' + params.toString()),
                    ]);
                    const searchJson = await searchRes.json();
                    const markersJson = await markersRes.json();

                    this.results = searchJson.data || [];
                    this.suggestions = searchJson.suggestions || null;
                    this.totalProducts = this.results.length;
                    this.searched = true;

                    this.renderMarkers(markersJson.data || []);
                } finally {
                    this.loading = false;
                }
            },

            renderMarkers(markers) {
                this.markerLayer.clearLayers();
                this.leafletMarkers = {};
                this.markersCount = markers.length;

                const minPrice = markers.length ? Math.min(...markers.map(m => m.discounted_price)) : null;

                markers.forEach((m) => {
                    const isCheapest = minPrice !== null && m.discounted_price === minPrice;
                    const icon = L.divIcon({
                        className: '',
                        html: `<div class="stitch-pin ${isCheapest ? 'cheapest' : ''}">₹${m.discounted_price}${isCheapest ? ' · Best' : ''}</div>`,
                        iconSize: [80, 28],
                        iconAnchor: [40, 14],
                    });

                    const popupHtml = `
                        <div style="min-width:190px;font-family:Inter,sans-serif;">
                            <div style="font-weight:700;font-size:14px;color:#191B23;">${m.name}</div>
                            <div style="font-size:12px;color:#434655;margin:3px 0;">${m.distance_km} km · ₹${m.discounted_price}</div>
                            <div style="font-size:11px;font-weight:600;color:${m.is_open_now ? '#15803D' : '#BA1A1A'};margin-bottom:8px;">
                                ${m.is_open_now ? 'Open now' : 'Closed'}
                            </div>
                            <div style="display:flex;gap:6px;">
                                <a href="/shops/${m.shop_id}" style="padding:4px 10px;border:1px solid #C3C6D7;border-radius:9999px;font-size:11px;font-weight:600;color:#191B23;text-decoration:none;">View shop</a>
                                <a href="https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}" target="_blank" style="padding:4px 10px;background:#004AC6;border-radius:9999px;font-size:11px;font-weight:600;color:#fff;text-decoration:none;">Directions</a>
                            </div>
                        </div>
                    `;

                    const marker = L.marker([m.lat, m.lng], { icon })
                        .addTo(this.markerLayer)
                        .bindPopup(popupHtml);

                    marker.on('click', () => {
                        this.selectedShopId = m.shop_id;
                    });
                    this.leafletMarkers[m.shop_id] = marker;
                });
            },

            highlightPin(shopId) {
                this.selectedShopId = shopId;
            },

            focusShop(shop) {
                this.selectedShopId = shop.shop_id;
                const marker = this.leafletMarkers[shop.shop_id];
                if (marker) {
                    this.map.setView([shop.location.lat, shop.location.lng], 15);
                    marker.openPopup();
                }
            }
        };
    }
</script>
@endpush
