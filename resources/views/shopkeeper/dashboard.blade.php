@extends('layouts.shopkeeper')

@section('title', 'Overview — Nearbi Seller Hub')

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
        $ownerFirstName = explode(' ', trim((string) (auth()->user()->name ?? 'Partner')))[0];
    @endphp

    <div class="max-w-6xl mx-auto space-y-5">
        <!-- Top Bar -->
        <div class="bg-white border border-[#E0E0E0] rounded-[4px] px-5 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-[#212121]">{{ $greeting }}, {{ $ownerFirstName }}</h1>
                <p class="text-xs text-[#878787] mt-0.5">{{ $shop ? $shop->name : 'Register your store' }} · {{ now()->format('d M Y') }}</p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                @if ($shop)
                    <button type="button" id="dashboard-share-shop-btn"
                            onclick="window.shareNearbiShop(@js(route('web.shop', $shop)), @js($shop->name), this)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-[4px] bg-[#2874F0] hover:bg-[#1E5BC6] text-white text-xs font-semibold transition">
                        <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                        <span>Share Shop Link</span>
                    </button>
                    <span class="px-2.5 py-1 text-xs rounded-[4px] font-semibold border
                        {{ $shop->is_verified ? 'bg-[#E8F5E9] border-[#388E3C]/30 text-[#388E3C]' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                        {{ $shop->is_verified ? 'Verified & Live' : 'Pending Approval' }}
                    </span>
                @endif

                <div class="relative" x-data="{ notifOpen: false }">
                    <button type="button" @click="notifOpen = !notifOpen" aria-label="Notifications"
                            class="relative w-9 h-9 rounded-[4px] border border-[#E0E0E0] bg-white flex items-center justify-center text-[#212121] hover:bg-[#F1F3F6] transition">
                        <i data-lucide="bell" class="w-4 h-4"></i>
        @if (($unreadNotificationsCount ?? 0) > 0)
                            <span data-notif-badge class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#FB641B] text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $unreadNotificationsCount }}
                            </span>
                        @endif
                    </button>

                    <!-- Notifications Dropdown -->
                    <div x-show="notifOpen" @click.away="notifOpen = false" style="display: none;"
                         class="absolute right-0 mt-2 w-80 max-w-[90vw] bg-white rounded-[4px] border border-[#E0E0E0] shadow-lg z-50 overflow-hidden">
                        <div class="px-4 py-2.5 border-b border-[#E0E0E0] flex items-center justify-between bg-[#F1F3F6]">
                            <span class="text-xs font-bold text-[#212121]">Store Notifications</span>
                            @if (($unreadNotificationsCount ?? 0) > 0)
                                <form method="POST" action="{{ route('shopkeeper.notifications.read') }}"
                                      x-data="ajaxForm()"
                                      @submit.prevent="submit($event)"
                                      @ajax-success="$el.closest('div').parentElement.querySelectorAll('.bg-\\[\\#F0F5FF\\]').forEach(el => el.classList.remove('bg-[#F0F5FF]')); document.querySelectorAll('[data-notif-badge]').forEach(b => b.remove())">
                                    @csrf
                                    <button type="submit" :disabled="submitting" class="text-[11px] font-semibold text-[#2874F0] hover:underline disabled:opacity-50">
                                        <span x-text="submitting ? 'Marking...' : 'Mark all read'"></span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-72 overflow-y-auto divide-y divide-[#E0E0E0]/60">
                            @forelse ($notifications ?? [] as $notif)
                                <div class="px-4 py-3 flex items-start justify-between gap-2.5 {{ is_null($notif->read_at) ? 'bg-[#F0F5FF]' : 'bg-white' }}">
                                    <div class="min-w-0">
                                        <div class="text-xs font-medium text-[#212121]">
                                            {{ $notif->data['message'] ?? 'A user visited your online store' }}
                                        </div>
                                        <div class="text-[11px] text-[#878787] mt-0.5">
                                            {{ $notif->created_at->diffForHumans() }}
                                            @if (! empty($notif->data['location_label']))
                                                · {{ $notif->data['location_label'] }}
                                            @endif
                                        </div>
                                    </div>
                                    @if (is_null($notif->read_at))
                                        <span class="w-2 h-2 rounded-full bg-[#2874F0] shrink-0 mt-1.5"></span>
                                    @endif
                                </div>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-[#878787]">
                                    No store visit notifications yet.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($shop)
            <!-- KPI Row (Clean Utilitarian Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#878787]">Store views</div>
                    <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ number_format($stats['store_views']) }}</div>
                    <div class="text-[11px] text-[#388E3C] font-medium mt-1">Storefront visits</div>
                </div>

                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#878787]">Product views</div>
                    <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ number_format($stats['product_views']) }}</div>
                    <div class="text-[11px] text-[#2874F0] font-medium mt-1">Catalog impressions</div>
                </div>

                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#878787]">Total products</div>
                    <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ $stats['listings_count'] }}</div>
                    <div class="text-[11px] text-[#FB641B] font-medium mt-1">{{ $stats['low_stock_count'] }} low stock</div>
                </div>

                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-[#878787]">Store rating</div>
                    <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ $stats['ratings_count'] > 0 ? number_format($stats['avg_rating'], 1) . ' ★' : '—' }}</div>
                    <div class="text-[11px] text-[#878787] font-medium mt-1">{{ $stats['ratings_count'] }} reviews</div>
                </div>
            </div>

            <!-- Interactive Store & Product Views Chart -->
            <section x-data="storeAnalyticsChart(@js($chartSeries))" class="bg-white border border-[#E0E0E0] rounded-[4px] p-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E0E0E0] pb-3.5">
                    <div>
                        <h2 class="text-base font-bold text-[#212121]">Store &amp; Product Views</h2>
                        <p class="text-xs text-[#878787]">Interactive traffic across your store page and listed products</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @foreach (['1d', '7d', '30d', 'All'] as $tf)
                            <button type="button" @click="setRange('{{ $tf }}')"
                                    :class="range === '{{ $tf }}' ? 'bg-[#2874F0] text-white' : 'bg-[#F1F3F6] text-[#212121] hover:bg-[#E0E0E0]'"
                                    class="px-3 py-1 rounded-[4px] text-xs font-semibold transition">
                                {{ $tf }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                    <div class="lg:col-span-3 space-y-2">
                        <div class="text-3xl font-extrabold text-[#212121] tabular-nums">
                            <span x-text="totalViewsFormatted"></span> <span class="text-sm font-semibold text-[#878787]">Views</span>
                        </div>
                        <div class="text-xs font-medium text-[#388E3C]" x-text="storeSum + ' store · ' + productSum + ' product views (' + range + ')'"></div>
                        <div class="pt-2 flex items-center gap-4 text-[11px] text-[#878787]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#2874F0]"></span> Store Views</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#FB641B]"></span> Product Views</span>
                        </div>
                    </div>

                    <div class="lg:col-span-9 relative">
                        <div class="relative h-44 w-full">
                            <svg viewBox="0 0 600 160" class="w-full h-full overflow-visible" preserveAspectRatio="none">
                                <defs>
                                    <linearGradient id="salesFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#2874F0" stop-opacity="0.14"/>
                                        <stop offset="100%" stop-color="#2874F0" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path :d="storeAreaPath" fill="url(#salesFill)"/>
                                <path :d="storeLinePath" fill="none" stroke="#2874F0" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path :d="productLinePath" fill="none" stroke="#FB641B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke-opacity="0.85"/>

                                <line :x1="activeX" y1="12" :x2="activeX" y2="155" stroke="#CBD5E1" stroke-dasharray="4 4"/>
                                <circle :cx="activeX" :cy="activeStoreY" r="5" fill="#2874F0" stroke="#FFFFFF" stroke-width="2.5"/>
                                <circle :cx="activeX" :cy="activeProductY" r="4.5" fill="#FB641B" stroke="#FFFFFF" stroke-width="2"/>

                                <template x-for="(pt, i) in storePoints" :key="'hit-' + i">
                                    <rect :x="Math.max(0, pt.x - 35)" y="0" width="70" height="160" fill="transparent" class="cursor-pointer"
                                          @mouseenter="activeIndex = i" @click="activeIndex = i"></rect>
                                </template>
                            </svg>

                            <div class="hidden sm:block absolute top-1 bg-[#172337] text-white rounded-[4px] px-3 py-2 shadow text-[11px] space-y-0.5 pointer-events-none transition-all duration-150"
                                 :style="'left: ' + Math.min(72, Math.max(4, (activeX / 600) * 100 - 12)) + '%'">
                                <div class="font-semibold text-slate-200" x-text="currentLabels[activeIndex] || ''"></div>
                                <div class="text-slate-300"><strong class="text-white" x-text="currentStore[activeIndex] ?? 0"></strong> Store Views</div>
                                <div class="text-slate-300"><strong class="text-white" x-text="currentProduct[activeIndex] ?? 0"></strong> Product Views</div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-[11px] text-[#878787] pt-1 px-1">
                            <template x-for="(lbl, i) in currentLabels" :key="'lbl-' + i">
                                <button type="button" @click="activeIndex = i"
                                        :class="activeIndex === i ? 'font-bold text-[#212121]' : 'text-[#878787] hover:text-[#212121]'"
                                        x-text="lbl"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Product Views Table (Full Width, Clean) -->
            <section class="bg-white border border-[#E0E0E0] rounded-[4px] overflow-hidden" x-data="{ txSearch: '' }">
                <div class="px-5 py-3.5 border-b border-[#E0E0E0] flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-[#212121]">Product Views Analytics</h2>
                    <div class="flex items-center gap-2">
                        <div class="flex items-center h-9 rounded-[4px] border border-[#E0E0E0] bg-[#F1F3F6] px-3 gap-2">
                            <i data-lucide="search" class="w-3.5 h-3.5 text-[#878787]"></i>
                            <input type="search" x-model="txSearch" placeholder="Search product..."
                                   class="border-0 bg-transparent p-0 text-xs text-[#212121] placeholder:text-[#878787] focus:ring-0 focus:outline-none w-36 sm:w-48">
                        </div>
                        <a href="{{ route('shopkeeper.listings') }}"
                           class="h-9 px-3 rounded-[4px] border border-[#E0E0E0] bg-white text-xs font-semibold text-[#2874F0] hover:bg-[#F0F5FF] inline-flex items-center">
                            Manage Products →
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-[#F1F3F6] border-b border-[#E0E0E0] text-[#878787] uppercase">
                                <th class="px-5 py-3">Product</th>
                                <th class="px-5 py-3">Price</th>
                                <th class="px-5 py-3">Stock</th>
                                <th class="px-5 py-3 text-right">Product Views</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E0E0]/60">
                            @forelse ($topListings as $item)
                                @php
                                    $pName = $item->product?->name ?? 'Product';
                                @endphp
                                <tr x-show="txSearch.trim() === '' || '{{ strtolower($pName) }}'.includes(txSearch.toLowerCase())"
                                    class="hover:bg-[#F1F3F6]/50">
                                    <td class="px-5 py-3 font-semibold text-[#212121]">{{ $pName }}</td>
                                    <td class="px-5 py-3 font-bold text-[#212121] tabular-nums">₹{{ number_format((float) $item->discounted_price, 0) }}</td>
                                    <td class="px-5 py-3 text-[#878787] tabular-nums">{{ $item->stock_quantity }}</td>
                                    <td class="px-5 py-3 text-right font-bold text-[#2874F0] tabular-nums">{{ number_format((int) ($item->product?->views_count ?? 0)) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-[#878787]">
                                        No active products yet. Add listings to start tracking product views.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <!-- Store Profile & Map Pin Settings -->
        <section id="store-settings" class="bg-white rounded-[4px] border border-[#E0E0E0] p-5"
                 x-data="shopMapPicker({{ old('latitude', $shop?->latitude ?? config('nearbi.seed.center_lat', 12.9716)) }}, {{ old('longitude', $shop?->longitude ?? config('nearbi.seed.center_lng', 77.5946)) }})"
                 x-init="initMap()">
            <div class="mb-4 pb-3 border-b border-[#E0E0E0]">
                <h2 class="text-base font-bold text-[#212121]">Shop Details &amp; Map Pin</h2>
                <p class="text-xs text-[#878787]">Keep your store hours, address, and GPS pin accurate for nearby shoppers</p>
            </div>

            <form method="POST" action="{{ route('shopkeeper.shop.save') }}"
                  x-data="ajaxForm()"
                  @submit.prevent="submit($event)"
                  class="grid grid-cols-1 lg:grid-cols-12 gap-6 text-sm">
                @csrf
                <div class="lg:col-span-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Shop Name</label>
                        <input type="text" name="name" value="{{ old('name', $shop?->name) }}" required @input="clearError('name')"
                               :class="hasError('name') ? 'border-rose-500' : 'border-[#E0E0E0]'"
                               class="w-full px-3 py-2 bg-white border rounded-[4px] text-sm">
                        <p x-show="hasError('name')" x-text="firstError('name')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $shop?->phone) }}" required @input="clearError('phone')"
                               :class="hasError('phone') ? 'border-rose-500' : 'border-[#E0E0E0]'"
                               class="w-full px-3 py-2 bg-white border rounded-[4px] text-sm">
                        <p x-show="hasError('phone')" x-text="firstError('phone')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city', $shop?->city) }}" required @input="clearError('city')"
                               :class="hasError('city') ? 'border-rose-500' : 'border-[#E0E0E0]'"
                               class="w-full px-3 py-2 bg-white border rounded-[4px] text-sm">
                        <p x-show="hasError('city')" x-text="firstError('city')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Address</label>
                        <input type="text" name="address" value="{{ old('address', $shop?->address) }}" required @input="clearError('address')"
                               :class="hasError('address') ? 'border-rose-500' : 'border-[#E0E0E0]'"
                               class="w-full px-3 py-2 bg-white border rounded-[4px] text-sm">
                        <p x-show="hasError('address')" x-text="firstError('address')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Latitude</label>
                        <input type="number" step="any" name="latitude" x-model.number="lat" @change="syncMarker(); clearError('latitude')" required class="w-full px-3 py-2 bg-white border border-[#E0E0E0] rounded-[4px] font-mono text-xs">
                        <p x-show="hasError('latitude')" x-text="firstError('latitude')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Longitude</label>
                        <input type="number" step="any" name="longitude" x-model.number="lng" @change="syncMarker(); clearError('longitude')" required class="w-full px-3 py-2 bg-white border border-[#E0E0E0] rounded-[4px] font-mono text-xs">
                        <p x-show="hasError('longitude')" x-text="firstError('longitude')" class="mt-1 text-xs text-rose-600"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Opening Time</label>
                        <input type="text" name="opening_time" value="{{ old('opening_time', $shop?->opening_time ?? '08:00:00') }}" class="w-full px-3 py-2 bg-white border border-[#E0E0E0] rounded-[4px] text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Closing Time</label>
                        <input type="text" name="closing_time" value="{{ old('closing_time', $shop?->closing_time ?? '22:00:00') }}" class="w-full px-3 py-2 bg-white border border-[#E0E0E0] rounded-[4px] text-sm">
                    </div>
                    <div class="md:col-span-2 flex items-center gap-2 pt-1">
                        <input type="checkbox" name="supports_ordering" value="1" id="supports_ordering"
                               @checked(old('supports_ordering', $shop?->supports_ordering)) class="rounded border-[#E0E0E0] text-[#2874F0]">
                        <label for="supports_ordering" class="text-xs text-[#212121]">Show Walk-in &amp; Pickup badge on storefront</label>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" :disabled="submitting"
                                class="px-5 py-2.5 bg-[#FB641B] hover:opacity-95 text-white text-xs font-bold uppercase rounded-[4px] transition disabled:opacity-60 inline-flex items-center gap-1.5">
                            <span x-show="submitting" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                            <span x-text="submitting ? 'Saving...' : @js($shop ? 'Update Shop' : 'Create Shop')"></span>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-6 flex flex-col">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-[#878787]">Click or drag pin on map to set exact shop location</span>
                        <button type="button" @click="useMyLocation()" class="px-2.5 py-1 text-xs bg-[#F0F5FF] text-[#2874F0] border border-[#2874F0]/30 rounded-[4px] hover:bg-blue-100 font-semibold">
                            Use Current GPS
                        </button>
                    </div>
                    <div id="shop-picker-map" class="w-full h-72 rounded-[4px] border border-[#E0E0E0] z-10"></div>
                </div>
            </form>
        </section>
    </div>

    <script>
        function storeAnalyticsChart(series) {
            return {
                series,
                range: '7d',
                activeIndex: 0,
                init() {
                    this.activeIndex = Math.max(0, this.currentLabels.length - 1);
                },
                setRange(tf) {
                    this.range = tf;
                    this.activeIndex = Math.max(0, this.currentLabels.length - 1);
                },
                get currentLabels() {
                    return (this.series[this.range] && this.series[this.range].labels) || [];
                },
                get currentStore() {
                    return (this.series[this.range] && this.series[this.range].store) || [];
                },
                get currentProduct() {
                    return (this.series[this.range] && this.series[this.range].product) || [];
                },
                get storeSum() {
                    return this.currentStore.reduce((a, b) => a + Number(b || 0), 0);
                },
                get productSum() {
                    return this.currentProduct.reduce((a, b) => a + Number(b || 0), 0);
                },
                get totalViewsFormatted() {
                    return (this.storeSum + this.productSum).toLocaleString();
                },
                get maxVal() {
                    const all = [...this.currentStore, ...this.currentProduct];
                    return Math.max(10, ...all);
                },
                buildPoints(arr) {
                    const n = Math.max(1, arr.length);
                    const max = this.maxVal;
                    return arr.map((v, i) => ({
                        x: n === 1 ? 300 : Math.round((i / (n - 1)) * 600),
                        y: Math.round(145 - (Number(v || 0) / max) * 115),
                    }));
                },
                smoothPath(pts) {
                    if (!pts.length) return '';
                    if (pts.length === 1) return `M${pts[0].x},${pts[0].y}`;
                    let d = `M${pts[0].x},${pts[0].y}`;
                    for (let i = 0; i < pts.length - 1; i++) {
                        const cx = Math.round((pts[i].x + pts[i + 1].x) / 2);
                        d += ` C${cx},${pts[i].y} ${cx},${pts[i + 1].y} ${pts[i + 1].x},${pts[i + 1].y}`;
                    }
                    return d;
                },
                get storePoints() { return this.buildPoints(this.currentStore); },
                get productPoints() { return this.buildPoints(this.currentProduct); },
                get storeLinePath() { return this.smoothPath(this.storePoints); },
                get productLinePath() { return this.smoothPath(this.productPoints); },
                get storeAreaPath() {
                    const pts = this.storePoints;
                    if (!pts.length) return '';
                    return `${this.smoothPath(pts)} L${pts[pts.length - 1].x},160 L${pts[0].x},160 Z`;
                },
                get activeX() { return (this.storePoints[this.activeIndex] || { x: 300 }).x; },
                get activeStoreY() { return (this.storePoints[this.activeIndex] || { y: 100 }).y; },
                get activeProductY() { return (this.productPoints[this.activeIndex] || { y: 100 }).y; },
            };
        }

        function shopMapPicker(initialLat, initialLng) {
            return {
                lat: Number(initialLat),
                lng: Number(initialLng),
                map: null,
                marker: null,
                initMap() {
                    this.map = L.map('shop-picker-map').setView([this.lat, this.lng], 15);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(this.map);

                    this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                    this.marker.on('dragend', () => {
                        const pos = this.marker.getLatLng();
                        this.lat = Number(pos.lat.toFixed(6));
                        this.lng = Number(pos.lng.toFixed(6));
                    });
                    this.map.on('click', (e) => {
                        this.lat = Number(e.latlng.lat.toFixed(6));
                        this.lng = Number(e.latlng.lng.toFixed(6));
                        this.syncMarker();
                    });
                },
                syncMarker() {
                    if (this.marker && this.map) {
                        this.marker.setLatLng([this.lat, this.lng]);
                        this.map.setView([this.lat, this.lng], 15);
                    }
                },
                useMyLocation() {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.lat = Number(pos.coords.latitude.toFixed(6));
                        this.lng = Number(pos.coords.longitude.toFixed(6));
                        this.syncMarker();
                    });
                }
            };
        }
    </script>
@endsection
