<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nearbi — Find Anything Locally</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .price-pin {
            background: #0f172a;
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 9999px;
            border: 2px solid #10b981;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
        }
        .price-pin.closed {
            background: #475569;
            border-color: #cbd5e1;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col" x-data="nearbiWebApp()" x-init="init()">
    <!-- Top Navbar -->
    <header class="bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white font-extrabold flex items-center justify-center text-lg shadow-sm">N</div>
                <div>
                    <span class="text-lg font-extrabold tracking-tight text-slate-900">Nearbi</span>
                    <span class="hidden md:inline-block ml-2 text-xs text-slate-500 font-medium">Find Anything. Compare Everything. Shop Locally.</span>
                </div>
            </div>
            <div class="flex items-center gap-2.5 text-sm">
                <a href="{{ route('shopkeeper.login') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 font-medium text-slate-700 hover:bg-slate-100 transition">
                    Shopkeeper Portal
                </a>
                <a href="{{ route('admin.login') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 font-medium text-white hover:bg-slate-800 transition">
                    Admin Panel
                </a>
            </div>
        </div>
    </header>

    <!-- Search & Filter Bar -->
    <section class="bg-white border-b border-slate-200 shadow-sm z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5">
            <form @submit.prevent="search()" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
                <!-- Query Input + Autocomplete -->
                <div class="lg:col-span-5 relative">
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        </span>
                        <input type="text" x-model="q" @input.debounce.250ms="fetchSuggestions()" @focus="showSuggest = suggestionsList.length > 0"
                               placeholder="Search item (e.g. Amul Butter, Paracetamol, USB-C)..." required
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div x-show="showSuggest && suggestionsList.length > 0" @click.away="showSuggest = false"
                         class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden z-40">
                        <template x-for="item in suggestionsList" :key="item">
                            <button type="button" @click="q = item; showSuggest = false; search();"
                                    class="w-full text-left px-4 py-2 text-sm hover:bg-emerald-50 text-slate-700 border-b border-slate-100 last:border-0"
                                    x-text="item"></button>
                        </template>
                    </div>
                </div>

                <!-- Coordinates + GPS -->
                <div class="lg:col-span-4 flex gap-2">
                    <input type="number" step="any" x-model.number="lat" @change="updateMapCenter()" aria-label="Latitude"
                           class="w-1/2 px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                    <input type="number" step="any" x-model.number="lng" @change="updateMapCenter()" aria-label="Longitude"
                           class="w-1/2 px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono">
                    <button type="button" @click="useGps()" title="Use My GPS"
                            class="px-3 py-2.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-semibold hover:bg-emerald-100 whitespace-nowrap">
                        GPS
                    </button>
                </div>

                <!-- Radius & Sort & Submit -->
                <div class="lg:col-span-3 flex gap-2">
                    <select x-model.number="radius" @change="updateMapCenter(); search();"
                            class="px-2.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-medium">
                        <option value="2">2 km</option>
                        <option value="5">5 km</option>
                        <option value="10">10 km</option>
                        <option value="25">25 km</option>
                    </select>
                    <select x-model="sort" @change="search()"
                            class="px-2.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-medium">
                        <option value="distance">Nearest</option>
                        <option value="price">Lowest ₹</option>
                        <option value="relevance">Relevance</option>
                    </select>
                    <button type="submit"
                            class="flex-1 py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        <span x-show="!loading">Find</span>
                        <span x-show="loading">...</span>
                    </button>
                </div>
            </form>

            <!-- Quick Toggles & Category Pills -->
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="inStock" @change="search()" class="rounded text-emerald-600">
                    In Stock Only
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 cursor-pointer">
                    <input type="checkbox" x-model="openNow" @change="search()" class="rounded text-emerald-600">
                    Open Now
                </label>
                <span class="text-slate-300">|</span>
                <template x-for="sample in ['Amul Butter', 'Paracetamol', 'USB-C Cable', 'Maggi', 'Tata Tea']" :key="sample">
                    <button type="button" @click="q = sample; search();"
                            class="px-3 py-1 rounded-full border border-slate-200 bg-white hover:border-emerald-400 hover:text-emerald-700 transition"
                            x-text="sample"></button>
                </template>
            </div>
        </div>
    </section>

    <!-- Main Split View: Results List (Left) + Interactive Leaflet Map (Right) -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Results Column -->
        <div class="lg:col-span-7 space-y-4">
            <template x-if="error">
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm" x-text="error"></div>
            </template>

            <template x-if="loading">
                <div class="space-y-4">
                    <div class="h-36 bg-white rounded-2xl border border-slate-200 animate-pulse"></div>
                    <div class="h-36 bg-white rounded-2xl border border-slate-200 animate-pulse"></div>
                </div>
            </template>

            <template x-if="!loading && results.length > 0">
                <div class="space-y-5">
                    <template x-for="item in results" :key="item.product.id">
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                            <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-base font-bold text-slate-900" x-text="item.product.name + (item.product.unit ? ' · ' + item.product.unit : '')"></h2>
                                    <p class="text-xs text-slate-500" x-text="(item.product.brand || 'Generic') + ' · ' + (item.product.category || '')"></p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800"
                                          x-text="item.summary.shop_count + ' shops · from ₹' + item.summary.min_price"></span>
                                </div>
                            </div>

                            <div class="divide-y divide-slate-100">
                                <template x-for="shop in item.shops" :key="shop.shop_id">
                                    <div class="p-4 sm:px-5 hover:bg-slate-50/70 transition flex flex-wrap items-center justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <button type="button" @click="openShopDrawer(shop.shop_id)"
                                                        class="font-semibold text-slate-900 hover:text-emerald-700 text-left" x-text="shop.name"></button>
                                                <template x-for="badge in shop.badges" :key="badge">
                                                    <span class="px-2 py-0.5 text-[10px] uppercase tracking-wide rounded-full font-semibold"
                                                          :class="badge === 'nearest' ? 'bg-blue-100 text-blue-800' : (badge === 'cheapest' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800')"
                                                          x-text="badge.replace('_', ' ')"></span>
                                                </template>
                                            </div>
                                            <p class="text-xs text-slate-500 mt-1" x-text="shop.address + ' · ' + shop.distance_km + ' km'"></p>
                                            <p class="text-xs text-slate-400 mt-0.5" x-text="(shop.phone || '') + (shop.is_open_now ? ' · Open now' : ' · Closed')"></p>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div class="text-right">
                                                <div class="text-base font-extrabold text-slate-900" x-text="'₹' + shop.discounted_price"></div>
                                                <div class="text-[11px] font-medium"
                                                     :class="shop.discount_label ? 'text-emerald-600' : 'text-slate-500'"
                                                     x-text="shop.discount_label || shop.stock_status.replace('_', ' ')"></div>
                                            </div>
                                            <button type="button" @click="focusShopOnMap(shop)"
                                                    class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100" title="Show on map">
                                                📍
                                            </button>
                                            <a :href="shop.directions_url" target="_blank"
                                               class="px-3 py-2 text-xs font-semibold bg-slate-900 text-white rounded-xl hover:bg-slate-800 transition">
                                                Directions ↗
                                            </a>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <!-- Nothing Found + Suggestions -->
            <template x-if="!loading && searched && results.length === 0 && suggestions">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                    <div class="text-base font-semibold text-slate-900" x-text="suggestions.message"></div>
                    <template x-if="suggestions.expanded_radius_km">
                        <button type="button" @click="radius = suggestions.expanded_radius_km; updateMapCenter(); search();"
                                class="px-4 py-2 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700">
                            Expand radius to <span x-text="suggestions.expanded_radius_km"></span> km
                        </button>
                    </template>
                    <template x-if="suggestions.similar_products && suggestions.similar_products.length > 0">
                        <div>
                            <div class="text-xs font-semibold uppercase text-slate-500 mb-2">Similar Products</div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="sp in suggestions.similar_products" :key="sp.id">
                                    <button type="button" @click="q = sp.name; search();"
                                            class="px-3 py-1.5 text-xs bg-slate-100 hover:bg-emerald-50 rounded-lg font-medium text-slate-700"
                                            x-text="sp.name + (sp.unit ? ' (' + sp.unit + ')' : '')"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Sticky Interactive Map Column -->
        <div class="lg:col-span-5">
            <div class="sticky top-20 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-700">Live Shop Map</span>
                    <span class="text-slate-500" x-text="markersCount + ' pins within ' + radius + ' km'"></span>
                </div>
                <div id="nearbi-map" class="w-full h-[460px] lg:h-[600px] z-10"></div>
            </div>
        </div>
    </main>

    <!-- Shop Detail Slide-Over Drawer -->
    <div x-show="drawerOpen" class="fixed inset-0 z-50 flex justify-end bg-slate-900/50" style="display: none;">
        <div @click.away="drawerOpen = false" class="w-full max-w-md bg-white h-full shadow-2xl flex flex-col overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-900" x-text="activeShop?.name || 'Shop'"></h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="(activeShop?.address || '') + ', ' + (activeShop?.city || '')"></p>
                    <p class="text-xs text-emerald-700 font-medium mt-1" x-text="(activeShop?.phone || '') + (activeShop?.is_open_now ? ' · Open now' : ' · Closed')"></p>
                </div>
                <button type="button" @click="drawerOpen = false" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <div class="p-4 border-b border-slate-100 flex gap-2">
                <a :href="activeShop?.directions_url" target="_blank" class="flex-1 text-center py-2 text-xs font-semibold bg-slate-900 text-white rounded-xl">
                    Get Directions ↗
                </a>
                <a :href="activeShop?.map_url" target="_blank" class="flex-1 text-center py-2 text-xs font-semibold border border-slate-300 rounded-xl text-slate-700">
                    Open Map ↗
                </a>
            </div>
            <div class="flex-1 overflow-y-auto p-4 divide-y divide-slate-100">
                <template x-for="listing in activeShopListings" :key="listing.id">
                    <div class="py-3 flex items-center justify-between gap-3 text-sm">
                        <div>
                            <div class="font-medium text-slate-900" x-text="listing.product?.name"></div>
                            <div class="text-xs text-slate-500" x-text="(listing.product?.unit || '') + ' · ' + listing.stock_status"></div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-slate-900" x-text="'₹' + listing.discounted_price"></div>
                            <div class="text-[11px] text-emerald-600" x-text="listing.discount_label || ''"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        function nearbiWebApp() {
            return {
                q: 'Amul Butter',
                lat: {{ config('nearbi.seed.center_lat', 12.9716) }},
                lng: {{ config('nearbi.seed.center_lng', 77.5946) }},
                radius: 5,
                sort: 'distance',
                inStock: true,
                openNow: false,
                loading: false,
                searched: false,
                error: null,
                results: [],
                suggestions: null,
                suggestionsList: [],
                showSuggest: false,
                markersCount: 0,
                drawerOpen: false,
                activeShop: null,
                activeShopListings: [],
                map: null,
                markerLayer: null,
                radiusCircle: null,
                centerPin: null,

                init() {
                    this.map = L.map('nearbi-map').setView([this.lat, this.lng], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(this.map);
                    this.markerLayer = L.layerGroup().addTo(this.map);
                    this.updateMapCenter();
                    this.search();
                },

                updateMapCenter() {
                    if (!this.map) return;
                    if (this.radiusCircle) this.map.removeLayer(this.radiusCircle);
                    if (this.centerPin) this.map.removeLayer(this.centerPin);

                    this.centerPin = L.circleMarker([this.lat, this.lng], {
                        radius: 7,
                        color: '#0f172a',
                        fillColor: '#10b981',
                        fillOpacity: 1,
                        weight: 2,
                    }).addTo(this.map).bindPopup('Search Center');

                    this.radiusCircle = L.circle([this.lat, this.lng], {
                        radius: this.radius * 1000,
                        color: '#10b981',
                        fillColor: '#10b981',
                        fillOpacity: 0.06,
                        weight: 1.5,
                    }).addTo(this.map);

                    this.map.setView([this.lat, this.lng], this.radius <= 5 ? 13 : (this.radius <= 10 ? 12 : 11));
                },

                useGps() {
                    if (!navigator.geolocation) {
                        this.error = 'Geolocation is not supported by your browser.';
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.lat = Number(pos.coords.latitude.toFixed(6));
                            this.lng = Number(pos.coords.longitude.toFixed(6));
                            this.updateMapCenter();
                            this.search();
                        },
                        () => { this.error = 'Location permission denied. Using manual coordinates.'; }
                    );
                },

                async fetchSuggestions() {
                    if (this.q.trim().length < 2) {
                        this.suggestionsList = [];
                        this.showSuggest = false;
                        return;
                    }
                    try {
                        const res = await fetch('/api/search/suggest?q=' + encodeURIComponent(this.q.trim()));
                        const json = await res.json();
                        this.suggestionsList = json.data || [];
                        this.showSuggest = this.suggestionsList.length > 0;
                    } catch (_) {}
                },

                async search() {
                    if (!this.q.trim()) return;
                    this.loading = true;
                    this.error = null;
                    this.showSuggest = false;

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

                        if (!searchRes.ok) throw new Error(searchJson.message || 'Search failed');

                        this.results = searchJson.data || [];
                        this.suggestions = searchJson.suggestions || null;
                        this.searched = true;

                        this.renderMarkers(markersJson.data || []);
                    } catch (e) {
                        this.error = e.message;
                    } finally {
                        this.loading = false;
                    }
                },

                renderMarkers(markers) {
                    this.markerLayer.clearLayers();
                    this.markersCount = markers.length;

                    markers.forEach((m) => {
                        const icon = L.divIcon({
                            className: '',
                            html: `<div class="price-pin ${m.is_open_now ? '' : 'closed'}">₹${m.discounted_price}</div>`,
                            iconSize: [60, 26],
                            iconAnchor: [30, 13],
                        });

                        const popupHtml = `
                            <div style="min-width:170px;font-family:Inter,sans-serif;">
                                <div style="font-weight:700;font-size:13px;">${m.name}</div>
                                <div style="font-size:12px;color:#475569;margin:2px 0;">₹${m.discounted_price} · ${m.distance_km} km</div>
                                <div style="font-size:11px;color:${m.is_open_now ? '#059669' : '#dc2626'};margin-bottom:6px;">
                                    ${m.is_open_now ? 'Open now' : 'Closed'}
                                </div>
                                <a href="https://www.google.com/maps/dir/?api=1&destination=${m.lat},${m.lng}" target="_blank"
                                   style="display:inline-block;padding:4px 8px;background:#0f172a;color:#fff;border-radius:6px;font-size:11px;text-decoration:none;">
                                    Directions ↗
                                </a>
                            </div>
                        `;

                        L.marker([m.lat, m.lng], { icon })
                            .addTo(this.markerLayer)
                            .bindPopup(popupHtml);
                    });
                },

                focusShopOnMap(shop) {
                    this.map.setView([shop.location.lat, shop.location.lng], 15);
                },

                async openShopDrawer(shopId) {
                    try {
                        const [shopRes, listRes] = await Promise.all([
                            fetch(`/api/shops/${shopId}`),
                            fetch(`/api/shops/${shopId}/listings`),
                        ]);
                        const shopJson = await shopRes.json();
                        const listJson = await listRes.json();
                        this.activeShop = shopJson.shop;
                        this.activeShopListings = listJson.data || [];
                        this.drawerOpen = true;
                    } catch (_) {}
                }
            };
        }
    </script>
</body>
</html>
