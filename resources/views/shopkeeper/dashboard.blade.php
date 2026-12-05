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

    <div class="max-w-6xl mx-auto space-y-6">
        <!-- Top Greeting Header (Saledash Style) -->
        <div class="flex flex-wrap items-center justify-between gap-4 pb-2">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ $greeting }}, {{ $ownerFirstName }}!</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Here's what's happening with {{ $shop ? $shop->name : 'your store' }} today</p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                @if ($shop)
                    <button type="button" id="dashboard-share-shop-btn"
                            onclick="window.shareNearbiShop(@js(route('web.shop', $shop)), @js($shop->name), this)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                        <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                        <span>Share Shop Link</span>
                    </button>
                    <span class="px-3 py-1.5 text-xs rounded-full font-semibold border
                        {{ $shop->is_verified ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-700' }}">
                        {{ $shop->is_verified ? 'Verified & Live' : 'Pending Admin Approval' }}
                    </span>
                @endif
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-white text-xs font-medium text-slate-700">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>{{ now()->format('d M Y') }}</span>
                </div>
                <div class="relative" x-data="{ notifOpen: false }">
                    <button type="button" @click="notifOpen = !notifOpen" aria-label="Notifications"
                            class="relative w-9 h-9 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 hover:bg-slate-50 transition">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        @if (($unreadNotificationsCount ?? 0) > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $unreadNotificationsCount }}
                            </span>
                        @endif
                    </button>

                    <!-- Notifications Dropdown -->
                    <div x-show="notifOpen" @click.away="notifOpen = false" style="display: none;"
                         class="absolute right-0 mt-2 w-80 max-w-[90vw] bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900">Store Notifications</span>
                            @if (($unreadNotificationsCount ?? 0) > 0)
                                <form method="POST" action="{{ route('shopkeeper.notifications.read') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-blue-600 hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            @forelse ($notifications ?? [] as $notif)
                                <div class="px-4 py-3 flex items-start gap-2.5 {{ is_null($notif->read_at) ? 'bg-blue-50/40' : 'bg-white' }}">
                                    <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-medium text-slate-900">
                                            {{ $notif->data['message'] ?? 'A user visited your online store' }}
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $notif->created_at->diffForHumans() }}
                                            @if (! empty($notif->data['location_label']))
                                                · {{ $notif->data['location_label'] }}
                                            @endif
                                        </div>
                                    </div>
                                    @if (is_null($notif->read_at))
                                        <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0 mt-1.5"></span>
                                    @endif
                                </div>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-slate-400">
                                    No store visit notifications yet.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($shop)
            <!-- Row 1: 4 Minimal KPI Cards (Store & Product Analytics) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                <div class="bg-[#F9FAFB] border border-slate-200/80 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-700 shrink-0 shadow-2xs">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500 font-medium">Store views</div>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['store_views']) }}</span>
                            <span class="text-[11px] font-semibold text-emerald-600">Visits</span>
                        </div>
                    </div>
                </div>

                <div class="bg-[#F9FAFB] border border-slate-200/80 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-700 shrink-0 shadow-2xs">
                        <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500 font-medium">Product views</div>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['product_views']) }}</span>
                            <span class="text-[11px] font-semibold text-blue-600">Catalog</span>
                        </div>
                    </div>
                </div>

                <div class="bg-[#F9FAFB] border border-slate-200/80 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-700 shrink-0 shadow-2xs">
                        <i data-lucide="package" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500 font-medium">Total products</div>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['listings_count'] }}</span>
                            <span class="text-[11px] font-semibold text-amber-600">{{ $stats['low_stock_count'] }} low stock</span>
                        </div>
                    </div>
                </div>

                <div class="bg-[#F9FAFB] border border-slate-200/80 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-700 shrink-0 shadow-2xs">
                        <i data-lucide="star" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500 font-medium">Store rating</div>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['ratings_count'] > 0 ? number_format($stats['avg_rating'], 1) : '—' }}</span>
                            <span class="text-[11px] font-semibold text-emerald-600">{{ $stats['ratings_count'] }} reviews</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Your Store & Product Views Analytics + Interactive Dual-Curve Chart -->
            <section x-data="storeAnalyticsChart(@js($chartSeries))" class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Your store analytics</h2>
                        <p class="text-xs text-slate-500">Track store page visits and product discovery views</p>
                    </div>
                    <a href="{{ route('shopkeeper.listings') }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Manage Products →
                    </a>
                </div>

                <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                    <div class="lg:col-span-4 space-y-5">
                        <div>
                            <div class="text-3xl sm:text-4xl font-extrabold text-slate-900 tabular-nums">
                                <span x-text="totalViewsFormatted"></span> <span class="text-lg font-semibold text-slate-500">Views</span>
                            </div>
                            <div class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                <span class="w-4 h-4 rounded-full bg-emerald-100 flex items-center justify-center text-[10px]">↑</span>
                                <span x-text="storeSum + ' store · ' + productSum + ' product views (' + range + ')'"></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 pt-2">
                            @foreach (['1d', '7d', '30d', 'All'] as $tf)
                                <button type="button" @click="setRange('{{ $tf }}')"
                                        :class="range === '{{ $tf }}' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:bg-slate-100'"
                                        class="px-3 py-1 rounded-full text-xs font-semibold transition">
                                    {{ $tf }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Interactive SVG Store & Product Views Chart -->
                    <div class="lg:col-span-8 relative">
                        <div class="relative h-44 w-full">
                            <svg viewBox="0 0 600 160" class="w-full h-full overflow-visible" preserveAspectRatio="none">
                                <defs>
                                    <linearGradient id="salesFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.16"/>
                                        <stop offset="100%" stop-color="#3B82F6" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path :d="storeAreaPath" fill="url(#salesFill)"/>
                                <path :d="storeLinePath" fill="none" stroke="#3B82F6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path :d="productLinePath" fill="none" stroke="#F59E0B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke-opacity="0.85"/>

                                <!-- Active vertical marker & dots -->
                                <line :x1="activeX" y1="12" :x2="activeX" y2="155" stroke="#CBD5E1" stroke-dasharray="4 4"/>
                                <circle :cx="activeX" :cy="activeStoreY" r="5" fill="#2563EB" stroke="#FFFFFF" stroke-width="2.5"/>
                                <circle :cx="activeX" :cy="activeProductY" r="4.5" fill="#F59E0B" stroke="#FFFFFF" stroke-width="2"/>

                                <!-- Interactive hover/click hit targets -->
                                <template x-for="(pt, i) in storePoints" :key="'hit-' + i">
                                    <rect :x="Math.max(0, pt.x - 35)" y="0" width="70" height="160" fill="transparent" class="cursor-pointer"
                                          @mouseenter="activeIndex = i" @click="activeIndex = i"></rect>
                                </template>
                            </svg>

                            <!-- Dark Floating Tooltip Badge -->
                            <div class="hidden sm:block absolute top-1 bg-[#131926] text-white rounded-xl px-3.5 py-2.5 shadow-lg text-[11px] space-y-1 pointer-events-none transition-all duration-150"
                                 :style="'left: ' + Math.min(72, Math.max(4, (activeX / 600) * 100 - 12)) + '%'">
                                <div class="font-semibold text-slate-200" x-text="currentLabels[activeIndex] || ''"></div>
                                <div class="text-slate-300 border-l-2 border-blue-400 pl-2">
                                    <strong class="text-white" x-text="currentStore[activeIndex] ?? 0"></strong> Store Views
                                </div>
                                <div class="text-slate-300 border-l-2 border-amber-400 pl-2">
                                    <strong class="text-white" x-text="currentProduct[activeIndex] ?? 0"></strong> Product Views
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 px-1">
                            <template x-for="(lbl, i) in currentLabels" :key="'lbl-' + i">
                                <button type="button" @click="activeIndex = i"
                                        :class="activeIndex === i ? 'font-bold text-slate-900' : 'text-slate-400 hover:text-slate-700'"
                                        x-text="lbl"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Row 3: Top Viewed Products Analytics + Congratulations Showcase -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5" x-data="{ txSearch: '' }">
                <!-- Left: Top Viewed Products Table (7 cols) -->
                <section class="lg:col-span-7 bg-white border border-slate-200/80 rounded-2xl p-5 flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-slate-900">Product Views Analytics</h2>
                        <div class="flex items-center gap-2">
                            <div class="flex items-center h-9 rounded-xl border border-slate-200 bg-slate-50 px-3 gap-2">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400"></i>
                                <input type="search" x-model="txSearch" placeholder="Search product..."
                                       class="border-0 bg-transparent p-0 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-0 focus:outline-none w-32 sm:w-40">
                            </div>
                            <a href="{{ route('shopkeeper.listings') }}"
                               class="h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center">
                                View All
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-400 font-medium">
                                    <th class="py-2.5 pr-3">Product</th>
                                    <th class="py-2.5 pr-3">Price</th>
                                    <th class="py-2.5 pr-3">Stock</th>
                                    <th class="py-2.5 text-right">Product Views</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($topListings as $item)
                                    @php
                                        $pName = $item->product?->name ?? 'Product';
                                    @endphp
                                    <tr x-show="txSearch.trim() === '' || '{{ strtolower($pName) }}'.includes(txSearch.toLowerCase())"
                                        class="hover:bg-slate-50/80 transition">
                                        <td class="py-3 pr-3 font-semibold text-slate-900 max-w-[200px] truncate">{{ $pName }}</td>
                                        <td class="py-3 pr-3 font-bold text-slate-900 tabular-nums">₹{{ number_format((float) $item->discounted_price, 0) }}</td>
                                        <td class="py-3 pr-3 text-slate-600 tabular-nums">{{ $item->stock_quantity }}</td>
                                        <td class="py-3 text-right">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[11px] font-bold tabular-nums">
                                                <i data-lucide="eye" class="w-3 h-3"></i>
                                                <span>{{ number_format((int) ($item->product?->views_count ?? 0)) }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-slate-400">
                                            No active products yet. Add listings to start tracking product views.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Right: Top Products Showcase Card (5 cols) -->
                <section x-data="{ idx: 0, total: {{ max(1, $topListings->take(3)->count()) }} }"
                         class="lg:col-span-5 rounded-2xl border border-slate-200/80 p-5 flex flex-col justify-between gap-4"
                         style="background: linear-gradient(145deg, #F3F6FF 0%, #FFFFFF 55%, #FFF5EE 100%);">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Congratulations! 🎉</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Your most viewed products by nearby shoppers</p>
                    </div>

                    @if ($topListings->isNotEmpty())
                        <div class="relative flex items-center justify-center py-2">
                            <button type="button" @click="idx = (idx - 1 + total) % total" aria-label="Previous product"
                                    class="w-7 h-7 rounded-full bg-white border border-slate-200 shadow-xs flex items-center justify-center text-slate-600 hover:text-slate-900 shrink-0">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>

                            <div class="flex-1 px-4">
                                @foreach ($topListings->take(3) as $i => $item)
                                    <div x-show="idx === {{ $i }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3 text-center space-y-2">
                                        <div class="aspect-[4/3] rounded-xl bg-[#F8F5F0] overflow-hidden flex items-center justify-center">
                                            @if ($item->product?->images[0] ?? null)
                                                <img src="{{ $item->product->images[0] }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                                            @else
                                                <i data-lucide="package" class="w-10 h-10 text-slate-300"></i>
                                            @endif
                                        </div>
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $item->product?->name }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ number_format((int) ($item->product?->views_count ?? 0)) }} views · ₹{{ number_format((float) $item->discounted_price, 0) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" @click="idx = (idx + 1) % total" aria-label="Next product"
                                    class="w-7 h-7 rounded-full bg-white border border-slate-200 shadow-xs flex items-center justify-center text-slate-600 hover:text-slate-900 shrink-0">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    @else
                        <div class="p-6 text-center text-xs text-slate-500 bg-white/80 rounded-xl border border-slate-200">
                            Add products to your inventory to highlight top items here.
                        </div>
                    @endif

                    <div class="text-center">
                        <a href="{{ route('shopkeeper.listings') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                            Manage Inventory →
                        </a>
                    </div>
                </section>
            </div>
        @endif

        <!-- Store Profile & Map Pin Settings -->
        <section id="store-settings" class="bg-[#F9FAFB] rounded-2xl border border-slate-200/80 p-5 sm:p-6"
                 x-data="shopMapPicker({{ old('latitude', $shop?->latitude ?? config('nearbi.seed.center_lat', 12.9716)) }}, {{ old('longitude', $shop?->longitude ?? config('nearbi.seed.center_lng', 77.5946)) }})"
                 x-init="initMap()">
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-900">Shop Details &amp; Map Pin</h2>
                <p class="text-xs text-slate-500">Keep your store hours, address, and exact GPS pin accurate for nearby buyers</p>
            </div>

            <form method="POST" action="{{ route('shopkeeper.shop.save') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 text-sm">
                @csrf
                <div class="lg:col-span-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Shop Name</label>
                        <input type="text" name="name" value="{{ old('name', $shop?->name) }}" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $shop?->phone) }}" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city', $shop?->city) }}" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                        <input type="text" name="address" value="{{ old('address', $shop?->address) }}" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude</label>
                        <input type="number" step="any" name="latitude" x-model.number="lat" @change="syncMarker()" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude</label>
                        <input type="number" step="any" name="longitude" x-model.number="lng" @change="syncMarker()" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Opening Time</label>
                        <input type="text" name="opening_time" value="{{ old('opening_time', $shop?->opening_time ?? '08:00:00') }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Closing Time</label>
                        <input type="text" name="closing_time" value="{{ old('closing_time', $shop?->closing_time ?? '22:00:00') }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm">
                    </div>
                    <div class="md:col-span-2 flex items-center gap-2 pt-1">
                        <input type="checkbox" name="supports_ordering" value="1" id="supports_ordering"
                               @checked(old('supports_ordering', $shop?->supports_ordering)) class="rounded border-slate-300 text-blue-600">
                        <label for="supports_ordering" class="text-xs text-slate-700">Accept online orders from Nearbi</label>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition">
                            {{ $shop ? 'Update Shop' : 'Create Shop' }}
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-6 flex flex-col">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-slate-600">Click or drag pin on map to set exact shop location</span>
                        <button type="button" @click="useMyLocation()" class="px-2.5 py-1 text-xs bg-white text-blue-600 border border-slate-200 rounded-lg hover:bg-slate-50 font-semibold">
                            Use Current GPS
                        </button>
                    </div>
                    <div id="shop-picker-map" class="w-full h-72 rounded-xl border border-slate-200 z-10"></div>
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
