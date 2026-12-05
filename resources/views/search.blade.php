@extends('layouts.web')

@section('title', (request('q') ? request('q') . ' — Nearbi' : 'Search — Nearbi'))

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .fk-pin {
            background: #FFFFFF;
            color: #212121;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 12px;
            padding: 3px 9px;
            border-radius: 3px;
            border: 1px solid #2874F0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
            white-space: nowrap;
        }
        .fk-pin.cheapest {
            background: #388E3C;
            color: #FFFFFF;
            border-color: #FFFFFF;
        }
    </style>
@endpush

@section('header_search')
    <div class="flex-1 max-w-2xl">
        <form @submit.prevent="window.dispatchEvent(new CustomEvent('nearbi-search-submit', { detail: document.getElementById('sticky-q').value }))"
              role="search"
              class="flex items-center w-full h-10 rounded-lg bg-[#F0F5FF] px-3 gap-2.5 focus-within:ring-1 focus-within:ring-fk-blue">
            <i data-lucide="search" class="w-4 h-4 text-[#717478] shrink-0"></i>
            <input id="sticky-q" type="search" value="{{ request('q', 'Amul Butter') }}"
                   placeholder="Search for Products, Brands and Nearby Shops"
                   class="w-full border-0 bg-transparent p-0 text-sm text-fk-ink placeholder:text-[#717478] focus:ring-0 focus:outline-none">
        </form>
    </div>
@endsection

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto p-2.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-3"
          x-data="flipkartSearchMap()" x-init="init()">

        <!-- Mobile & Tablet Search Bar (sm & md only; desktop uses top header) -->
        <div class="lg:hidden bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] p-2.5">
            <form @submit.prevent="search()" role="search"
                  class="flex items-center w-full h-10 rounded-lg bg-[#F0F5FF] px-3 gap-2 focus-within:ring-1 focus-within:ring-fk-blue focus-within:bg-white transition">
                <i data-lucide="search" class="w-4 h-4 text-[#717478] shrink-0"></i>
                <input type="search" x-model="q"
                       placeholder="Search products, brands & nearby shops..."
                       class="w-full border-0 bg-transparent p-0 text-sm text-fk-ink placeholder:text-[#717478] focus:ring-0 focus:outline-none">
                <button type="submit" class="px-3 py-1 rounded bg-fk-blue text-white text-xs font-bold shrink-0">
                    Go
                </button>
            </form>
        </div>

        <!-- LEFT: Flipkart Filters Panel (2 cols, collapsible on sm/md) -->
        <aside aria-label="Filters" x-data="{ filtersOpen: false }" class="lg:col-span-2 bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] self-start">
            <div class="px-4 py-3 border-b border-fk-border flex items-center justify-between">
                <button type="button" @click="filtersOpen = !filtersOpen" class="lg:pointer-events-none flex items-center gap-2 text-left">
                    <h2 class="text-sm sm:text-base font-bold text-fk-ink">Filters</h2>
                    <span class="lg:hidden text-[11px] font-semibold text-fk-blue" x-text="filtersOpen ? '(Hide)' : '(Show)'"></span>
                </button>
                <button type="button" @click="radius = 5; inStock = true; openNow = false; sort = 'price'; updateMapCenter(); search();"
                        class="text-[11px] font-semibold text-fk-blue uppercase">Clear All</button>
            </div>

            <div class="lg:block" :class="filtersOpen ? 'block' : 'hidden'">

            <div class="p-4 border-b border-fk-border space-y-2">
                <div class="flex items-center justify-between text-[11px] font-bold uppercase text-fk-ink tracking-wide">
                    <span>Distance</span>
                    <span class="text-fk-blue tabular-nums" x-text="radius + ' km'"></span>
                </div>
                <input type="range" min="1" max="100" step="1" x-model.number="radius" @change="window.nearbiSyncLocation?.({ radius: Number(radius) }); updateMapCenter(); search();"
                       class="w-full accent-[#2874F0] cursor-pointer">
                <button type="button" @click="useGps()"
                        class="w-full py-1.5 px-2.5 rounded-[2px] border border-fk-border hover:border-fk-blue text-xs font-semibold text-fk-blue flex items-center justify-center gap-1.5">
                    <i data-lucide="crosshair" class="w-3.5 h-3.5"></i>
                    <span>Use My GPS</span>
                </button>
            </div>

            <div class="p-4 border-b border-fk-border space-y-2.5">
                <div class="text-[11px] font-bold uppercase text-fk-ink tracking-wide">Availability</div>
                <label class="flex items-center gap-2 text-xs text-fk-ink cursor-pointer">
                    <input type="checkbox" x-model="inStock" @change="search()" class="rounded-[2px] text-fk-blue">
                    <span>Exclude Out of Stock</span>
                </label>
                <label class="flex items-center gap-2 text-xs text-fk-ink cursor-pointer">
                    <input type="checkbox" x-model="openNow" @change="search()" class="rounded-[2px] text-fk-blue">
                    <span>Open Now Only</span>
                </label>
            </div>
            </div>
        </aside>

        <!-- CENTER: Flipkart Results List + Horizontal Sort Strip (5 cols) -->
        <section aria-label="Search results" class="lg:col-span-5 bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] flex flex-col">
            <!-- Header + Flipkart Horizontal Sort Tabs + Active Filter Chips -->
            <div class="px-4 pt-3 border-b border-fk-border">
                <div class="text-xs text-fk-muted mb-2 flex flex-wrap items-center gap-2">
                    <span>
                        Showing <strong class="text-fk-ink" x-text="totalProducts"></strong> products (<span x-text="markersCount"></span> shops) for
                        <strong class="text-fk-ink" x-text="'“' + q + '”'"></strong>
                    </span>
                    <span class="px-2 py-0.5 rounded-[2px] bg-[#F0F5FF] text-fk-blue text-[11px] font-semibold" x-text="'Within ' + radius + ' km'"></span>
                    <span x-show="inStock" class="px-2 py-0.5 rounded-[2px] bg-[#E8F5E9] text-fk-green text-[11px] font-semibold">In Stock</span>
                    <span x-show="openNow" class="px-2 py-0.5 rounded-[2px] bg-[#E8F5E9] text-fk-green text-[11px] font-semibold">Open Now</span>
                </div>
                <div class="flex items-center gap-5 text-xs font-semibold overflow-x-auto">
                    <span class="text-fk-ink pb-2.5">Sort By</span>
                    <button type="button" @click="sort = 'relevance'; search();"
                            class="pb-2.5 border-b-2 transition whitespace-nowrap"
                            :class="sort === 'relevance' ? 'border-fk-blue text-fk-blue' : 'border-transparent text-fk-ink hover:text-fk-blue'">
                        Relevance
                    </button>
                    <button type="button" @click="sort = 'price'; search();"
                            class="pb-2.5 border-b-2 transition whitespace-nowrap"
                            :class="sort === 'price' ? 'border-fk-blue text-fk-blue' : 'border-transparent text-fk-ink hover:text-fk-blue'">
                        Price -- Low to High
                    </button>
                    <button type="button" @click="sort = 'distance'; search();"
                            class="pb-2.5 border-b-2 transition whitespace-nowrap"
                            :class="sort === 'distance' ? 'border-fk-blue text-fk-blue' : 'border-transparent text-fk-ink hover:text-fk-blue'">
                        Nearest First
                    </button>
                </div>
            </div>

            <!-- SKELETON LOADING -->
            <div x-show="loading" class="divide-y divide-fk-border" aria-busy="true">
                <template x-for="n in [1, 2, 3]" :key="n">
                    <div class="p-4 flex gap-4 animate-pulse">
                        <div class="w-24 h-24 bg-slate-200 rounded-[2px] shrink-0"></div>
                        <div class="flex-1 space-y-2.5">
                            <div class="h-4 w-48 bg-slate-200 rounded-[2px]"></div>
                            <div class="h-3 w-32 bg-slate-100 rounded-[2px]"></div>
                            <div class="h-10 w-full bg-slate-100 rounded-[2px]"></div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- LIVE RESULTS -->
            <div x-show="!loading && results.length > 0" class="divide-y divide-fk-border">
                <template x-for="item in results" :key="item.product.id">
                    <div class="p-4 space-y-3">
                        <div class="flex gap-4">
                            <a :href="'/products/' + (item.product.slug || item.product.id)" class="w-20 h-20 border border-fk-border/60 rounded-[2px] p-1 flex items-center justify-center shrink-0 bg-white">
                                <img :src="item.product.image || 'https://placehold.co/96x96?text=Item'" :alt="item.product.name" class="max-h-full max-w-full object-contain">
                            </a>
                            <div class="flex-1 min-w-0">
                                <a :href="'/products/' + (item.product.slug || item.product.id)" class="text-sm font-semibold text-fk-ink hover:text-fk-blue block truncate"
                                   x-text="item.product.name + (item.product.unit ? ' (' + item.product.unit + ')' : '')"></a>
                                <div class="text-xs text-fk-muted mt-0.5" x-text="(item.product.brand || '') + (item.product.category ? ' · ' + item.product.category : '')"></div>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded-[2px] bg-fk-green text-white text-[11px] font-bold"
                                          x-text="item.summary.shop_count + ' shops'"></span>
                                    <span class="text-xs font-bold text-fk-ink tabular-nums"
                                          x-text="'₹' + item.summary.min_price + ' – ₹' + item.summary.max_price"></span>
                                    <a :href="'/products/' + (item.product.slug || item.product.id)" class="ml-auto text-xs font-semibold text-fk-blue hover:underline">Compare →</a>
                                </div>
                            </div>
                        </div>

                        <!-- Shops List inside Product -->
                        <div class="border border-fk-border/80 rounded-[2px] divide-y divide-fk-border/60 bg-[#FAFAFA]">
                            <template x-for="shop in item.shops" :key="shop.shop_id">
                                <div @mouseenter="selectedShopId = shop.shop_id" @click="focusShop(shop)"
                                     class="p-3 flex items-center justify-between gap-2 cursor-pointer transition"
                                     :class="selectedShopId === shop.shop_id ? 'bg-[#F0F5FF]' : 'hover:bg-white'">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <a :href="'/shops/' + (shop.slug || shop.shop_id)" @click.stop class="text-xs font-bold text-fk-ink hover:text-fk-blue" x-text="shop.name"></a>
                                            <template x-for="badge in shop.badges" :key="badge">
                                                <span class="px-1.5 py-0.5 rounded-[2px] text-[10px] font-bold uppercase"
                                                      :class="badge === 'cheapest' ? 'bg-fk-green text-white' : 'bg-[#F0F5FF] text-fk-blue'"
                                                      x-text="badge.replace('_', ' ')"></span>
                                            </template>
                                        </div>
                                        <div class="text-[11px] text-fk-muted mt-0.5 tabular-nums">
                                            <span class="font-semibold text-fk-ink" x-text="shop.distance_km + ' km'"></span> ·
                                            <span x-text="shop.address"></span> ·
                                            <span class="font-semibold" :class="shop.is_open_now ? 'text-fk-green' : 'text-closed'" x-text="shop.is_open_now ? 'Open' : 'Closed'"></span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="text-right tabular-nums mr-1">
                                            <div class="text-sm font-bold text-fk-ink" x-text="'₹' + shop.discounted_price"></div>
                                            <div x-show="shop.discounted_price < shop.price" class="text-[11px]">
                                                <span class="text-fk-muted line-through" x-text="'₹' + shop.price"></span>
                                                <span class="text-fk-green font-bold ml-0.5" x-text="shop.discount_label || ''"></span>
                                            </div>
                                        </div>
                                        <button type="button" @click.stop="showInbuiltRoute(shop.shop_id, shop.name, shop.location.lat, shop.location.lng, shop.directions_url)"
                                                class="px-2.5 py-1 rounded-[2px] bg-fk-orange text-white text-[11px] font-bold hover:opacity-95">
                                            Route
                                        </button>
                                        <a :href="shop.directions_url" target="_blank" @click.stop
                                           class="px-2 py-1 rounded-[2px] border border-fk-border bg-white text-[11px] font-semibold text-fk-blue hover:border-fk-blue">
                                            G-Maps ↗
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- EMPTY STATE -->
            <div x-show="!loading && searched && results.length === 0" class="p-10 text-center space-y-3 my-auto">
                <h2 class="text-base font-bold text-fk-ink" x-text="suggestions?.message || 'Sorry, no shops found in this radius'"></h2>
                <p class="text-xs text-fk-muted">Please try expanding your radius or resetting filters.</p>
                <div class="flex justify-center gap-2 pt-2">
                    <template x-if="suggestions?.expanded_radius_km">
                        <button type="button" @click="radius = suggestions.expanded_radius_km; updateMapCenter(); search();"
                                class="px-4 py-2 rounded-[2px] bg-fk-blue text-white text-xs font-bold">
                            Expand to <span x-text="suggestions.expanded_radius_km"></span> km
                        </button>
                    </template>
                    <button type="button" @click="openNow = false; inStock = true; radius = 10; updateMapCenter(); search();"
                            class="px-4 py-2 rounded-[2px] border border-fk-border bg-white text-xs font-semibold text-fk-ink">
                        Reset Filters
                    </button>
                </div>
            </div>
        </section>

        <!-- RIGHT: Interactive Leaflet Map (5 cols) -->
        <aside aria-label="Interactive neighbourhood map"
               class="lg:col-span-5 relative bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] lg:sticky lg:top-[76px] h-[340px] sm:h-[420px] lg:h-[calc(100vh-88px)] overflow-hidden">
            <div id="nearbi-map" class="w-full h-full z-10"></div>

            <!-- In-Built Route Banner -->
            <div x-show="activeRoute" style="display: none;"
                 class="absolute top-3 left-3 right-3 z-20 rounded-[4px] bg-white border border-fk-blue shadow-lg p-3 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold text-fk-blue uppercase">In-Built Route</div>
                    <div class="text-sm font-bold text-fk-ink truncate" x-text="activeRoute?.name"></div>
                    <div class="text-xs text-fk-muted tabular-nums" x-text="activeRoute?.summary"></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="activeRoute?.googleMapsUrl" target="_blank"
                       class="px-3 py-1.5 rounded-[2px] bg-fk-blue text-white text-xs font-bold">
                        Google Maps ↗
                    </a>
                    <button type="button" @click="clearRoute()" class="p-1 text-fk-muted hover:text-fk-ink text-lg leading-none">&times;</button>
                </div>
            </div>
        </aside>
    </main>
@endsection

@push('scripts')
<script>
    function flipkartSearchMap() {
        return {
            q: @json(request('q', 'Amul Butter')),
            lat: {{ (float) ($loc['lat'] ?? request('lat', config('nearbi.seed.center_lat', 12.9716))) }},
            lng: {{ (float) ($loc['lng'] ?? request('lng', config('nearbi.seed.center_lng', 77.5946))) }},
            radius: {{ (float) ($loc['radius'] ?? request('radius', 5)) }},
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
            activeRoute: null,
            map: null,
            markerLayer: null,
            routeLayer: null,
            radiusCircle: null,
            centerMarker: null,
            leafletMarkers: {},

            init() {
                try {
                    const saved = JSON.parse(localStorage.getItem('nearbi_user_location') || 'null');
                    if (saved) {
                        if (!@json(request()->has('lat') && request()->has('lng')) && typeof saved.lat === 'number' && typeof saved.lng === 'number') {
                            this.lat = saved.lat;
                            this.lng = saved.lng;
                        }
                        if (!@json(request()->has('radius')) && typeof saved.radius === 'number') {
                            this.radius = saved.radius;
                        }
                    }
                } catch (e) {}

                this.map = L.map('nearbi-map').setView([this.lat, this.lng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(this.map);
                this.markerLayer = L.layerGroup().addTo(this.map);
                this.routeLayer = L.layerGroup().addTo(this.map);
                this.updateMapCenter();
                this.search();

                window.addEventListener('nearbi-search-submit', (e) => {
                    this.q = e.detail;
                    this.search();
                });

                window.addEventListener('nearbi-show-route', (e) => {
                    const d = e.detail;
                    this.showInbuiltRoute(d.shopId, d.name, d.lat, d.lng, d.googleMapsUrl);
                });

                window.addEventListener('nearbi-location-changed', (e) => {
                    if (e.detail && typeof e.detail.lat === 'number' && typeof e.detail.lng === 'number') {
                        this.lat = e.detail.lat;
                        this.lng = e.detail.lng;
                        if (typeof e.detail.radius === 'number') {
                            this.radius = e.detail.radius;
                        }
                        this.updateMapCenter();
                        this.search();
                    }
                });
            },

            updateMapCenter() {
                if (!this.map) return;
                if (this.radiusCircle) this.map.removeLayer(this.radiusCircle);
                if (this.centerMarker) this.map.removeLayer(this.centerMarker);

                this.centerMarker = L.circleMarker([this.lat, this.lng], {
                    radius: 7,
                    color: '#FFFFFF',
                    fillColor: '#2874F0',
                    fillOpacity: 1,
                    weight: 2,
                }).addTo(this.map).bindPopup('You');

                this.radiusCircle = L.circle([this.lat, this.lng], {
                    radius: this.radius * 1000,
                    color: '#2874F0',
                    fillColor: '#2874F0',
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
                    const lbl = document.getElementById('header-location-label');
                    if (lbl) lbl.textContent = `${this.lat.toFixed(3)}, ${this.lng.toFixed(3)}`;
                    this.updateMapCenter();
                    this.search();
                });
            },

            async search() {
                if (!this.q || !this.q.trim()) return;
                this.loading = true;
                this.clearRoute();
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
                        html: `<div class="fk-pin ${isCheapest ? 'cheapest' : ''}">₹${m.discounted_price}</div>`,
                        iconSize: [70, 26],
                        iconAnchor: [35, 13],
                    });

                    const gMapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}`;
                    const safeName = String(m.name).replace(/'/g, "\\'");
                    const popupHtml = `
                        <div style="min-width:190px;font-family:Inter,sans-serif;">
                            <div style="font-weight:700;font-size:13px;color:#212121;">${m.name}</div>
                            <div style="font-size:12px;color:#878787;margin:3px 0;">${m.distance_km} km · ₹${m.discounted_price}</div>
                            <div style="display:flex;gap:6px;margin-top:6px;">
                                <button onclick="window.dispatchEvent(new CustomEvent('nearbi-show-route',{detail:{shopId:${m.shop_id},name:'${safeName}',lat:${m.lat},lng:${m.lng},googleMapsUrl:'${gMapsUrl}'}}))"
                                        style="padding:4px 10px;background:#FB641B;border:none;border-radius:2px;font-size:11px;font-weight:700;color:#fff;cursor:pointer;">Show Route</button>
                                <a href="${gMapsUrl}" target="_blank" style="padding:4px 10px;border:1px solid #E0E0E0;border-radius:2px;font-size:11px;font-weight:600;color:#2874F0;text-decoration:none;">G-Maps ↗</a>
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

            async showInbuiltRoute(shopId, name, destLat, destLng, googleMapsUrl) {
                this.selectedShopId = shopId;
                this.routeLayer.clearLayers();

                let coords = [[this.lat, this.lng], [destLat, destLng]];
                let summaryText = 'Direct route shown';

                try {
                    const url = `https://router.project-osrm.org/route/v1/foot/${this.lng},${this.lat};${destLng},${destLat}?overview=full&geometries=geojson`;
                    const res = await fetch(url);
                    const json = await res.json();
                    if (json.routes && json.routes.length > 0) {
                        const route = json.routes[0];
                        coords = route.geometry.coordinates.map(([x, y]) => [y, x]);
                        const km = (route.distance / 1000).toFixed(2);
                        const mins = Math.max(1, Math.round(route.duration / 60));
                        summaryText = `${km} km · ~${mins} min walk`;
                    }
                } catch (_) {}

                const line = L.polyline(coords, {
                    color: '#2874F0',
                    weight: 4,
                    opacity: 0.9,
                    dashArray: '8 6',
                }).addTo(this.routeLayer);

                this.map.fitBounds(line.getBounds().pad(0.25));
                this.activeRoute = { name, summary: summaryText, googleMapsUrl };
            },

            clearRoute() {
                this.activeRoute = null;
                if (this.routeLayer) this.routeLayer.clearLayers();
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
