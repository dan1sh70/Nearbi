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
            font-weight: 700;
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 9999px;
            border: 1px solid #C3C6D7;
            box-shadow: 0 4px 10px rgba(25, 27, 35, 0.14);
            white-space: nowrap;
        }
        .stitch-pin.cheapest {
            background: #BA0035;
            color: #FFFFFF;
            border: 2px solid #FFFFFF;
            box-shadow: 0 6px 16px rgba(186, 0, 53, 0.35);
        }
    </style>
@endpush

@section('header_search')
    <div class="flex-1 max-w-2xl">
        <form @submit.prevent="window.dispatchEvent(new CustomEvent('nearbi-search-submit', { detail: document.getElementById('sticky-q').value }))"
              role="search"
              class="flex items-stretch w-full rounded-lg overflow-hidden bg-white shadow-sm focus-within:ring-2 focus-within:ring-amber-400">
            <input id="sticky-q" type="search" value="{{ request('q', 'Amul Butter') }}" placeholder="Search Amul butter, paracetamol, USB-C cables, shops..."
                   class="flex-1 border-0 bg-transparent px-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none">
            <button type="submit" aria-label="Search"
                    class="px-5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-semibold flex items-center justify-center transition">
                <i data-lucide="search" class="w-4 h-4"></i>
            </button>
        </form>
    </div>
@endsection

@section('content')
    <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 max-w-[1920px] w-full mx-auto"
          x-data="stitchSearchMap()" x-init="init()">

        <!-- LEFT SIDEBAR: Amazon/Flipkart-Style Filters (2 cols) -->
        <aside aria-label="Search filters" class="lg:col-span-2 bg-white border-r border-slate-200 p-4 space-y-5">
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Location &amp; Radius</h2>
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-800">
                        <span>Distance</span>
                        <span class="text-light-primary tabular-nums" x-text="radius + ' km'"></span>
                    </div>
                    <input type="range" min="1" max="25" step="1" x-model.number="radius" @change="updateMapCenter(); search();"
                           class="w-full accent-[#004AC6] cursor-pointer">
                    <button type="button" @click="useGps()"
                            class="w-full py-1.5 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800 flex items-center justify-center gap-1.5">
                        <i data-lucide="crosshair" class="w-3.5 h-3.5 text-light-primary"></i>
                        <span>Use My GPS</span>
                    </button>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Availability</h2>
                <div class="space-y-2 text-xs font-medium text-slate-700">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" x-model="inStock" @change="search()" class="rounded text-light-primary">
                        <span>In Stock Only</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" x-model="openNow" @change="search()" class="rounded text-light-primary">
                        <span>Open Now</span>
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Sort By</h2>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="sort" value="price" x-model="sort" @change="search()" class="text-light-primary">
                        <span>Price: Low to High</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="sort" value="distance" x-model="sort" @change="search()" class="text-light-primary">
                        <span>Distance: Nearest First</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="sort" value="relevance" x-model="sort" @change="search()" class="text-light-primary">
                        <span>Relevance</span>
                    </label>
                </div>
            </div>
        </aside>

        <!-- CENTER COLUMN: E-Commerce Product & Shop Results (5 cols) -->
        <section aria-label="Search results" class="lg:col-span-5 bg-light-surface border-r border-slate-200 flex flex-col">
            <div class="bg-white border-b border-slate-200 px-5 py-3 flex items-center justify-between gap-2">
                <div class="text-xs text-slate-600">
                    Results for <strong class="text-slate-900" x-text="'“' + q + '”'"></strong>
                    <span class="ml-1 text-slate-400 tabular-nums" x-text="'(' + totalProducts + ' products · ' + markersCount + ' shops)'"></span>
                </div>
            </div>

            <!-- SKELETON LOADING -->
            <div x-show="loading" class="p-5 flex flex-col gap-4" aria-busy="true">
                <template x-for="n in [1, 2, 3]" :key="n">
                    <div class="rounded-xl bg-white border border-slate-200 p-4 flex flex-col gap-3 animate-pulse">
                        <div class="flex gap-3">
                            <div class="w-16 h-16 rounded-lg bg-slate-200 shrink-0"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-4 w-48 rounded bg-slate-200"></div>
                                <div class="h-3 w-32 rounded bg-slate-100"></div>
                            </div>
                        </div>
                        <div class="h-14 rounded-lg bg-slate-100"></div>
                    </div>
                </template>
            </div>

            <!-- LIVE RESULTS -->
            <div x-show="!loading && results.length > 0" class="p-5 flex flex-col gap-5">
                <template x-for="item in results" :key="item.product.id">
                    <div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-hidden">
                        <div class="p-4 border-b border-slate-100 flex items-center gap-4">
                            <img :src="item.product.image || 'https://placehold.co/96x96?text=Item'" :alt="item.product.name"
                                 class="w-16 h-16 rounded-lg object-cover border border-slate-200 bg-slate-50 shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-[11px] font-semibold text-light-primary" x-text="item.product.brand || item.product.category || 'Catalogue'"></div>
                                <h2 class="font-title text-base font-bold text-slate-900 truncate"
                                    x-text="item.product.name + (item.product.unit ? ' (' + item.product.unit + ')' : '')"></h2>
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <span class="text-xs text-slate-500 tabular-nums"
                                          x-text="'₹' + item.summary.min_price + ' – ₹' + item.summary.max_price + ' · ' + item.summary.shop_count + ' shops'"></span>
                                    <a :href="'/products/' + item.product.id" class="text-xs font-bold text-light-primary hover:underline">Compare all →</a>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <template x-for="shop in item.shops" :key="shop.shop_id">
                                <div @mouseenter="selectedShopId = shop.shop_id" @click="focusShop(shop)"
                                     class="p-3.5 sm:px-4 flex items-center justify-between gap-3 cursor-pointer transition"
                                     :class="selectedShopId === shop.shop_id ? 'bg-blue-50/60' : 'hover:bg-slate-50'">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <a :href="'/shops/' + shop.shop_id" @click.stop class="font-title text-sm font-bold text-slate-900 hover:text-light-primary" x-text="shop.name"></a>
                                            <template x-for="badge in shop.badges" :key="badge">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                                      :class="badge === 'cheapest' ? 'bg-deal-container text-on-deal-container' : (badge === 'nearest' ? 'bg-blue-100 text-blue-800' : 'bg-in-stock-container text-on-in-stock-container')"
                                                      x-text="badge.replace('_', ' ')"></span>
                                            </template>
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5 tabular-nums">
                                            <span class="font-semibold text-slate-700" x-text="shop.distance_km + ' km'"></span> ·
                                            <span x-text="shop.address"></span> ·
                                            <span class="font-semibold" :class="shop.is_open_now ? 'text-in-stock' : 'text-closed'" x-text="shop.is_open_now ? 'Open' : 'Closed'"></span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="text-right mr-1 tabular-nums">
                                            <div class="text-base font-extrabold text-slate-900" x-text="'₹' + shop.discounted_price"></div>
                                            <div x-show="shop.discounted_price < shop.price" class="text-[11px] text-slate-400 line-through" x-text="'₹' + shop.price"></div>
                                        </div>
                                        <button type="button" @click.stop="showInbuiltRoute(shop.shop_id, shop.name, shop.location.lat, shop.location.lng, shop.directions_url)"
                                                class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold">
                                            Route
                                        </button>
                                        <a :href="shop.directions_url" target="_blank" @click.stop
                                           class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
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
            <div x-show="!loading && searched && results.length === 0" class="p-8 flex flex-col items-center text-center gap-4 my-auto">
                <div class="w-14 h-14 rounded-full bg-white border border-slate-200 flex items-center justify-center text-light-primary shadow-sm">
                    <i data-lucide="map-pin-off" class="w-7 h-7"></i>
                </div>
                <div class="max-w-sm">
                    <h2 class="font-headline text-lg font-bold text-slate-900" x-text="suggestions?.message || 'No shops in range'"></h2>
                    <p class="text-xs text-slate-500 mt-1">Expand your search radius or reset filters.</p>
                </div>
                <div class="flex gap-2">
                    <template x-if="suggestions?.expanded_radius_km">
                        <button type="button" @click="radius = suggestions.expanded_radius_km; updateMapCenter(); search();"
                                class="px-4 py-2 rounded-lg bg-light-primary text-white text-xs font-bold">
                            Expand to <span x-text="suggestions.expanded_radius_km"></span> km
                        </button>
                    </template>
                    <button type="button" @click="openNow = false; inStock = true; radius = 10; updateMapCenter(); search();"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700">
                        Reset filters
                    </button>
                </div>
            </div>
        </section>

        <!-- RIGHT COLUMN: Sticky Interactive Leaflet Map (5 cols) -->
        <aside aria-label="Interactive neighbourhood map"
               class="lg:col-span-5 relative bg-slate-100 lg:sticky lg:top-[96px] min-h-[500px] lg:h-[calc(100vh-96px)] overflow-hidden">
            <div id="nearbi-map" class="w-full h-full z-10"></div>

            <!-- Floating In-Built Route Banner -->
            <div x-show="activeRoute" style="display: none;"
                 class="absolute top-4 left-4 right-4 z-20 rounded-xl bg-white/95 backdrop-blur border border-light-primary/30 shadow-lg p-3.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold text-light-primary uppercase tracking-wider">In-Built Route</div>
                    <div class="text-sm font-bold text-slate-900 truncate" x-text="activeRoute?.name"></div>
                    <div class="text-xs text-slate-600 tabular-nums" x-text="activeRoute?.summary"></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="activeRoute?.googleMapsUrl" target="_blank"
                       class="px-3 py-1.5 rounded-lg bg-light-primary text-white text-xs font-bold hover:bg-light-primary-container">
                        Google Maps ↗
                    </a>
                    <button type="button" @click="clearRoute()" class="p-1 text-slate-400 hover:text-slate-700 text-lg leading-none">&times;</button>
                </div>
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
            activeRoute: null,
            map: null,
            markerLayer: null,
            routeLayer: null,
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
                        html: `<div class="stitch-pin ${isCheapest ? 'cheapest' : ''}">₹${m.discounted_price}${isCheapest ? ' · Best' : ''}</div>`,
                        iconSize: [80, 28],
                        iconAnchor: [40, 14],
                    });

                    const gMapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}`;
                    const safeName = String(m.name).replace(/'/g, "\\'");
                    const popupHtml = `
                        <div style="min-width:200px;font-family:Inter,sans-serif;">
                            <div style="font-weight:700;font-size:14px;color:#191B23;">${m.name}</div>
                            <div style="font-size:12px;color:#434655;margin:3px 0;">${m.distance_km} km · ₹${m.discounted_price}</div>
                            <div style="font-size:11px;font-weight:600;color:${m.is_open_now ? '#15803D' : '#BA1A1A'};margin-bottom:8px;">
                                ${m.is_open_now ? 'Open now' : 'Closed'}
                            </div>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button onclick="window.dispatchEvent(new CustomEvent('nearbi-show-route',{detail:{shopId:${m.shop_id},name:'${safeName}',lat:${m.lat},lng:${m.lng},googleMapsUrl:'${gMapsUrl}'}}))"
                                        style="padding:4px 10px;background:#004AC6;border:none;border-radius:6px;font-size:11px;font-weight:600;color:#fff;cursor:pointer;">Show Route</button>
                                <a href="${gMapsUrl}" target="_blank" style="padding:4px 10px;border:1px solid #C3C6D7;border-radius:6px;font-size:11px;font-weight:600;color:#191B23;text-decoration:none;">Google Maps ↗</a>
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
                let summaryText = 'Direct route shown on map';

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
                    color: '#004AC6',
                    weight: 4,
                    opacity: 0.85,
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
