<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nearbi — Find Anything Locally</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen" x-data="nearbiSearch()">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <span class="text-xl font-bold text-emerald-700">Nearbi</span>
                <span class="ml-2 text-xs text-slate-500 hidden sm:inline">Find Anything. Compare Everything. Shop Locally.</span>
            </div>
            <div class="flex gap-3 text-sm">
                <a href="{{ route('shopkeeper.login') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Shopkeeper Portal</a>
                <a href="{{ route('admin.login') }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white hover:bg-slate-800">Admin Panel</a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-8">
            <h1 class="text-2xl font-bold text-slate-900 mb-2">Search Nearby Shops</h1>
            <p class="text-sm text-slate-500 mb-4">See which local shops have your item in stock, at what price, and get instant directions.</p>

            <form @submit.prevent="search()" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <input type="text" x-model="q" placeholder="Try: Amul Butter, Paracetamol, USB-C..." required
                       class="md:col-span-5 px-4 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <input type="number" step="any" x-model="lat" placeholder="Lat" required
                       class="md:col-span-2 px-3 py-2.5 border border-slate-300 rounded-xl text-sm">
                <input type="number" step="any" x-model="lng" placeholder="Lng" required
                       class="md:col-span-2 px-3 py-2.5 border border-slate-300 rounded-xl text-sm">
                <select x-model="sort" class="md:col-span-1 px-2 py-2.5 border border-slate-300 rounded-xl text-sm">
                    <option value="distance">Near</option>
                    <option value="price">₹ Low</option>
                </select>
                <button type="submit" class="md:col-span-2 py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-xl">
                    <span x-show="!loading">Search</span>
                    <span x-show="loading">Searching...</span>
                </button>
            </form>
        </div>

        <template x-if="error">
            <div class="p-4 mb-6 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm" x-text="error"></div>
        </template>

        <template x-if="results.length > 0">
            <div class="space-y-6">
                <template x-for="item in results" :key="item.product.id">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900" x-text="item.product.name + (item.product.unit ? ' (' + item.product.unit + ')' : '')"></h2>
                                <p class="text-xs text-slate-500" x-text="item.product.brand || ''"></p>
                            </div>
                            <div class="text-right text-sm">
                                <span class="font-semibold text-emerald-700" x-text="item.summary.shop_count + ' shops nearby'"></span>
                                <div class="text-xs text-slate-500" x-text="'From ₹' + item.summary.min_price + ' · ' + item.summary.nearest_km + ' km'"></div>
                            </div>
                        </div>

                        <div class="mt-4 divide-y divide-slate-100">
                            <template x-for="shop in item.shops" :key="shop.shop_id">
                                <div class="py-3 flex flex-wrap items-center justify-between gap-4">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900" x-text="shop.name"></span>
                                            <template x-for="badge in shop.badges" :key="badge">
                                                <span class="px-2 py-0.5 text-[11px] rounded-full bg-emerald-100 text-emerald-800 font-medium" x-text="badge"></span>
                                            </template>
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5" x-text="shop.address + ' · ' + shop.distance_km + ' km · ' + (shop.phone || '')"></div>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <div class="text-right">
                                            <div class="font-bold text-slate-900" x-text="'₹' + shop.discounted_price"></div>
                                            <div class="text-xs text-emerald-600" x-text="shop.discount_label || shop.stock_status"></div>
                                        </div>
                                        <a :href="shop.directions_url" target="_blank" class="px-3 py-1.5 text-xs bg-slate-900 text-white rounded-lg hover:bg-slate-800">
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

        <template x-if="searched && results.length === 0 && suggestions">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 text-sm">
                <p class="font-medium text-slate-800 mb-2" x-text="suggestions.message"></p>
            </div>
        </template>
    </main>

    <script>
        function nearbiSearch() {
            return {
                q: 'Amul Butter',
                lat: {{ config('nearbi.seed.center_lat', 12.9716) }},
                lng: {{ config('nearbi.seed.center_lng', 77.5946) }},
                sort: 'distance',
                loading: false,
                searched: false,
                error: null,
                results: [],
                suggestions: null,
                async search() {
                    this.loading = true;
                    this.error = null;
                    try {
                        const params = new URLSearchParams({ q: this.q, lat: this.lat, lng: this.lng, sort: this.sort });
                        const res = await fetch('/api/search?' + params.toString());
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Search failed');
                        this.results = json.data || [];
                        this.suggestions = json.suggestions || null;
                        this.searched = true;
                    } catch (e) {
                        this.error = e.message;
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
