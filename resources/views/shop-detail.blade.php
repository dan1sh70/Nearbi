@extends('layouts.web')

@section('title', "{$shop->name} — {$shop->city} · Nearbi")

@push('meta')
    @php
        $ogTitle = "{$shop->name} — {$shop->city} · Nearbi";
        $ogDesc = ($shop->description ?: "Shop locally at {$shop->name} ({$shop->address}, {$shop->city}).")
            . " {$listings->total()} products in stock"
            . ($shop->ratings_count > 0 ? ' · ' . number_format((float) $shop->ratings_avg_rating, 1) . '★ (' . $shop->ratings_count . ' ratings)' : '')
            . ' on Nearbi.';
        $ogImage = $shop->cover_image
            ?: ($shop->logo ?: ($listings->first()?->product?->images[0] ?? asset('images/nearbi-logo.svg')));
    @endphp
    <meta name="description" content="{{ $ogDesc }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Nearbi">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:url" content="{{ route('web.shop', $shop) }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
@endpush

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    @php
        $avgRating = $shop->ratings_count > 0 ? round((float) $shop->ratings_avg_rating, 1) : null;
    @endphp

    <main class="flex-1 max-w-[1440px] w-full mx-auto px-3 sm:px-6 lg:px-12 py-4 flex flex-col gap-3">

        <!-- Breadcrumb -->
        <div class="flex items-center justify-between gap-4 flex-wrap text-xs text-fk-muted">
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5">
                <a href="{{ route('web.home') }}" class="hover:text-fk-blue">Home</a>
                <span>/</span>
                <span>{{ $shop->city }}</span>
                <span>/</span>
                <span class="text-fk-ink font-medium">{{ $shop->name }}</span>
            </nav>
            <a href="{{ route('web.search') }}" class="font-semibold text-fk-blue hover:underline">
                ← Back to map results
            </a>
        </div>

        <!-- Shop Overview Card -->
        <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7">
                <div class="relative h-64 sm:h-72 rounded-[2px] overflow-hidden bg-slate-100 border border-fk-border">
                    <div id="shop-detail-map" class="w-full h-full z-10"></div>
                    <div id="shop-route-info" class="hidden absolute top-3 left-3 z-20 px-3 py-1 rounded-[2px] bg-white border border-fk-blue shadow text-xs font-semibold text-fk-ink"></div>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col justify-between gap-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold {{ $shop->is_open_now ? 'text-fk-green' : 'text-fk-muted' }}">
                            {{ $shop->is_open_now ? '● Open Now' : 'Closed' }} · {{ substr((string) $shop->opening_time, 0, 5) }} – {{ substr((string) $shop->closing_time, 0, 5) }}
                        </span>
                        <span class="text-[11px] font-semibold text-fk-blue">Verified Store</span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-bold text-fk-ink leading-snug">{{ $shop->name }}</h1>

                    <div class="flex items-center gap-2.5">
                        @if ($avgRating !== null)
                            <a href="#shop-ratings" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[3px] bg-fk-green text-white text-xs font-bold">
                                <span>{{ number_format($avgRating, 1) }}</span>
                                <i data-lucide="star" class="w-3 h-3 fill-white"></i>
                            </a>
                            <a href="#shop-ratings" class="text-xs font-medium text-fk-muted hover:text-fk-blue">
                                {{ $shop->ratings_count }} {{ Str::plural('Rating', $shop->ratings_count) }}
                            </a>
                        @else
                            <a href="#shop-ratings" class="text-xs font-semibold text-fk-blue hover:underline">
                                Rate this store
                            </a>
                        @endif
                    </div>

                    @if ($shop->description)
                        <p class="text-xs text-fk-muted leading-relaxed">{{ $shop->description }}</p>
                    @endif
                </div>

                <div class="border-t border-b border-fk-border py-3 space-y-2 text-xs">
                    <div class="flex gap-3">
                        <span class="w-20 text-fk-muted shrink-0">Address</span>
                        <span class="text-fk-ink font-medium">{{ $shop->address }}, {{ $shop->city }}</span>
                    </div>
                    <div class="flex gap-3">
                        <span class="w-20 text-fk-muted shrink-0">Phone</span>
                        <span class="text-fk-ink font-medium">{{ $shop->phone ?? '—' }}</span>
                    </div>
                    <div class="flex gap-3">
                        <span class="w-20 text-fk-muted shrink-0">Service</span>
                        <span class="text-fk-ink font-medium">{{ $shop->supports_ordering ? 'Walk-in & Pickup' : 'Walk-in Store' }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="drawShopRoute()"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-[2px] bg-fk-blue text-white hover:bg-fk-blue-dark text-xs font-bold uppercase tracking-wide transition">
                        <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
                        <span>Show Route</span>
                    </button>
                    <a href="{{ $shop->directions_url }}" target="_blank"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-[2px] border border-fk-border bg-white hover:bg-slate-50 text-xs font-bold text-fk-ink transition">
                        <span>Google Maps ↗</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Products Available at This Shop -->
        <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
            <div class="px-4 sm:px-5 py-3.5 border-b border-fk-border flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-fk-ink">Products at {{ $shop->name }}</h2>
                    <p class="text-xs text-fk-muted">{{ $listings->total() }} {{ Str::plural('item', $listings->total()) }} in stock</p>
                </div>

                <form action="{{ route('web.shop', $shop) }}" method="GET" class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="flex items-center h-9 rounded-[2px] bg-[#F0F5FF] px-3 gap-2 flex-1 sm:w-64 focus-within:ring-1 focus-within:ring-fk-blue focus-within:bg-white transition">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-fk-muted shrink-0"></i>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Search inside this shop..."
                               class="w-full border-0 bg-transparent p-0 text-xs text-fk-ink placeholder:text-fk-muted focus:ring-0 focus:outline-none">
                    </div>
                    <button type="submit" class="px-3.5 h-9 rounded-[2px] bg-fk-blue text-white text-xs font-bold hover:bg-fk-blue-dark transition">
                        Search
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('web.shop', $shop) }}" class="text-xs font-semibold text-fk-muted hover:text-fk-ink">Clear</a>
                    @endif
                </form>
            </div>

            <div class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4">
                @forelse ($listings as $listing)
                    <x-product-card
                        :product="$listing->product"
                        :price="$listing->discounted_price"
                        :mrp="$listing->price"
                        :discount-label="$listing->discount_label"
                        :shop-name="$shop->name"
                    />
                @empty
                    <div class="col-span-full py-8 text-center text-xs sm:text-sm text-fk-muted">
                        No matching products found in this shop.
                    </div>
                @endforelse
            </div>

            @if ($listings->hasPages())
                <div class="px-4 py-3 border-t border-fk-border">{{ $listings->links() }}</div>
            @endif
        </section>

        <!-- Ratings & Reviews (Flipkart Flat Style) -->
        <section id="shop-ratings" class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
            <div class="px-4 sm:px-5 py-3.5 border-b border-fk-border flex items-center justify-between">
                <h2 class="text-base sm:text-lg font-bold text-fk-ink">Ratings &amp; Reviews</h2>
                <span class="text-xs text-fk-muted">{{ $shop->ratings_count }} {{ Str::plural('Rating', $shop->ratings_count) }}</span>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
                <!-- Left: Breakdown + Rate Form (4 cols) -->
                <div class="lg:col-span-4 space-y-5">
                    <div class="grid grid-cols-12 gap-4 items-center pb-4 border-b border-fk-border">
                        <div class="col-span-5 text-center">
                            <div class="text-3xl font-bold text-fk-ink tabular-nums">
                                {{ $avgRating !== null ? number_format($avgRating, 1) : '—' }} <span class="text-xl">★</span>
                            </div>
                            <div class="text-[11px] text-fk-muted mt-0.5">
                                {{ $shop->ratings_count }} {{ Str::plural('Rating', $shop->ratings_count) }}
                            </div>
                        </div>
                        <div class="col-span-7 space-y-1">
                            @foreach ([5, 4, 3, 2, 1] as $star)
                                @php
                                    $count = $ratingBreakdown[$star] ?? 0;
                                    $pct = $shop->ratings_count > 0 ? round(($count / $shop->ratings_count) * 100) : 0;
                                @endphp
                                <div class="flex items-center gap-2 text-[11px] tabular-nums">
                                    <span class="w-5 font-medium text-fk-ink">{{ $star }}★</span>
                                    <div class="flex-1 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                        <div class="h-full {{ $star >= 4 ? 'bg-fk-green' : ($star === 3 ? 'bg-amber-400' : 'bg-fk-orange') }}"
                                             style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="w-5 text-right text-fk-muted">{{ $count }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Rate Store Form -->
                    <div class="space-y-3" x-data="{ rating: 5, hover: 0 }">
                        <h3 class="text-sm font-bold text-fk-ink">Rate {{ $shop->name }}</h3>

                        @if (session('rating_success'))
                            <div class="p-2.5 rounded-[2px] bg-[#E8F5E9] text-fk-green text-xs font-semibold">
                                {{ session('rating_success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="p-2.5 rounded-[2px] bg-rose-50 text-rose-700 text-xs">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form action="{{ route('web.shop.rate', $shop) }}" method="POST" class="space-y-3">
                            @csrf
                            <input type="hidden" name="rating" :value="rating">

                            <div class="flex items-center gap-1">
                                <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                                    <button type="button"
                                            @click="rating = star"
                                            @mouseenter="hover = star"
                                            @mouseleave="hover = 0"
                                            :aria-label="'Rate ' + star + ' stars'"
                                            class="p-0.5 transition">
                                        <svg class="w-5 h-5"
                                             :class="(hover || rating) >= star ? 'text-amber-400 fill-amber-400' : 'text-slate-300'"
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" fill="none">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                        </svg>
                                    </button>
                                </template>
                                <span class="ml-2 text-xs font-semibold text-fk-ink" x-text="rating + ' / 5'"></span>
                            </div>

                            <input type="text" name="reviewer_name" value="{{ old('reviewer_name', auth()->user()?->name) }}"
                                   placeholder="Your name"
                                   class="w-full px-3 py-2 text-xs rounded-[2px] border border-fk-border focus:border-fk-blue focus:ring-1 focus:ring-fk-blue">

                            <textarea name="comment" rows="3" placeholder="Write a short review (optional)"
                                      class="w-full px-3 py-2 text-xs rounded-[2px] border border-fk-border focus:border-fk-blue focus:ring-1 focus:ring-fk-blue">{{ old('comment') }}</textarea>

                            <button type="submit"
                                    class="w-full py-2.5 rounded-[2px] bg-fk-orange text-white text-xs font-bold uppercase tracking-wide hover:opacity-95 transition">
                                Submit Rating
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right: Flat Customer Reviews List (8 cols) -->
                <div class="lg:col-span-8 lg:border-l lg:border-fk-border lg:pl-8 divide-y divide-fk-border">
                    @forelse ($ratings as $rev)
                        <article class="py-3.5 first:pt-0 last:pb-0 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-[3px] text-[11px] font-bold text-white {{ $rev->rating >= 4 ? 'bg-fk-green' : ($rev->rating === 3 ? 'bg-amber-500' : 'bg-fk-orange') }}">
                                    <span>{{ $rev->rating }}</span>
                                    <i data-lucide="star" class="w-2.5 h-2.5 fill-white"></i>
                                </span>
                                <span class="text-xs font-semibold text-fk-ink">{{ $rev->reviewer_name }}</span>
                                <span class="text-[11px] text-fk-muted">· {{ $rev->created_at->diffForHumans() }}</span>
                            </div>
                            @if ($rev->comment)
                                <p class="text-xs sm:text-sm text-fk-ink leading-relaxed">{{ $rev->comment }}</p>
                            @endif
                        </article>
                    @empty
                        <div class="py-8 text-center text-xs sm:text-sm text-fk-muted">
                            No reviews yet for {{ $shop->name }}.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
<script>
    let shopMap, shopRouteLayer;
    const shopLat = {{ (float) $shop->latitude }};
    const shopLng = {{ (float) $shop->longitude }};
    let sCenterLat = {{ (float) (session('nearbi_location.lat') ?? config('nearbi.seed.center_lat', 12.9716)) }};
    let sCenterLng = {{ (float) (session('nearbi_location.lng') ?? config('nearbi.seed.center_lng', 77.5946)) }};
    try {
        const savedLoc = JSON.parse(localStorage.getItem('nearbi_user_location') || 'null');
        if (savedLoc && typeof savedLoc.lat === 'number' && typeof savedLoc.lng === 'number') {
            sCenterLat = savedLoc.lat;
            sCenterLng = savedLoc.lng;
        }
    } catch (_) {}
    window.addEventListener('nearbi-location-changed', (e) => {
        if (e.detail && typeof e.detail.lat === 'number' && typeof e.detail.lng === 'number') {
            sCenterLat = e.detail.lat;
            sCenterLng = e.detail.lng;
        }
    });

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
