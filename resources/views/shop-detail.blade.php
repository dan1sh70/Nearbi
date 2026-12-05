@extends('layouts.web')

@section('title', "{$shop->name} — {$shop->city} · Nearbi")

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    @php
        $avgRating = $shop->ratings_count > 0 ? round((float) $shop->ratings_avg_rating, 1) : null;
    @endphp

    <main class="flex-1 max-w-[1440px] w-full mx-auto px-3 sm:px-6 lg:px-12 py-4 sm:py-6 flex flex-col gap-6 sm:gap-8">

        <!-- Breadcrumb -->
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-fk-muted">
                <a href="{{ route('web.home') }}" class="hover:text-fk-blue">Home</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span>{{ $shop->city }}</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <span class="text-fk-ink font-semibold">{{ $shop->name }}</span>
            </nav>
            <a href="{{ route('web.search') }}" class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-fk-blue hover:underline">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to map results</span>
            </a>
        </div>

        <!-- Shop Hero Overview -->
        <section class="bg-white rounded-xl border border-fk-border/80 shadow-sm p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            <div class="lg:col-span-7">
                <div class="relative h-64 sm:h-72 rounded-xl overflow-hidden bg-slate-100 border border-fk-border">
                    <div id="shop-detail-map" class="w-full h-full z-10"></div>
                    <div id="shop-route-info" class="hidden absolute top-3 left-3 z-20 px-3 py-1.5 rounded-full bg-white/95 border border-fk-blue/30 shadow text-xs font-semibold text-fk-ink"></div>
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-4 sm:gap-5">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1 {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            <span>{{ $shop->is_open_now ? 'Open now' : 'Closed' }} · {{ substr((string) $shop->opening_time, 0, 5) }} – {{ substr((string) $shop->closing_time, 0, 5) }}</span>
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-[#F0F5FF] text-fk-blue text-xs font-semibold inline-flex items-center gap-1">
                            <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
                            <span>Verified shop</span>
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-fk-ink">{{ $shop->name }}</h1>

                    <!-- Shop Rating Badge Row -->
                    <div class="flex items-center gap-2.5 flex-wrap">
                        @if ($avgRating !== null)
                            <a href="#shop-ratings" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[4px] bg-fk-green text-white text-xs font-bold">
                                <span>{{ number_format($avgRating, 1) }}</span>
                                <i data-lucide="star" class="w-3 h-3 fill-white"></i>
                            </a>
                            <a href="#shop-ratings" class="text-xs font-medium text-fk-muted hover:text-fk-blue">
                                {{ $shop->ratings_count }} {{ Str::plural('rating', $shop->ratings_count) }} &amp; reviews
                            </a>
                        @else
                            <a href="#shop-ratings" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[4px] bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                                <i data-lucide="star" class="w-3.5 h-3.5 text-amber-500"></i>
                                <span>No ratings yet · Be the first to rate</span>
                            </a>
                        @endif
                    </div>

                    <p class="text-xs sm:text-sm text-fk-muted">{{ $shop->description ?: "Verified local store in {$shop->city} with live shelf stock." }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-3 border-y border-fk-border/80 text-sm">
                    <div>
                        <span class="text-xs font-semibold text-fk-muted">Address</span>
                        <div class="font-medium text-fk-ink mt-0.5">{{ $shop->address }}, {{ $shop->city }}</div>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-fk-muted">Contact &amp; Ordering</span>
                        <div class="font-medium text-fk-ink mt-0.5">{{ $shop->phone ?? '—' }} · {{ $shop->supports_ordering ? 'Pickup/Delivery' : 'Walk-in only' }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <button type="button" onclick="drawShopRoute()"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-fk-blue text-white hover:bg-fk-blue-dark text-sm font-semibold transition">
                        <i data-lucide="navigation" class="w-4 h-4"></i>
                        <span>Show route on map</span>
                    </button>
                    <a href="{{ $shop->directions_url }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-fk-border bg-white hover:bg-slate-50 text-sm font-semibold text-fk-ink transition">
                        <i data-lucide="map-pin" class="w-4 h-4"></i>
                        <span>Google Maps ↗</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Products Available at This Shop -->
        <section class="bg-white rounded-xl border border-fk-border/80 shadow-sm p-4 sm:p-6 flex flex-col gap-5">
            <div class="flex items-center justify-between gap-4 flex-wrap border-b border-fk-border pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-fk-ink">Products at {{ $shop->name }}</h2>
                    <p class="text-xs text-fk-muted">{{ $listings->total() }} {{ Str::plural('item', $listings->total()) }} available in stock</p>
                </div>

                <form action="{{ route('web.shop', $shop) }}" method="GET" class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="flex items-center h-9 rounded-lg bg-[#F0F5FF] px-3 gap-2 flex-1 sm:w-64 focus-within:ring-1 focus-within:ring-fk-blue focus-within:bg-white transition">
                        <i data-lucide="search" class="w-4 h-4 text-fk-muted shrink-0"></i>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Search inside this shop..."
                               class="w-full border-0 bg-transparent p-0 text-xs text-fk-ink placeholder:text-fk-muted focus:ring-0 focus:outline-none">
                    </div>
                    <button type="submit" class="px-3.5 h-9 rounded-lg bg-fk-blue text-white text-xs font-bold hover:bg-fk-blue-dark transition">
                        Filter
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('web.shop', $shop) }}" class="text-xs font-semibold text-fk-muted hover:text-fk-ink">Clear</a>
                    @endif
                </form>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @forelse ($listings as $listing)
                    <x-product-card
                        :product="$listing->product"
                        :price="$listing->discounted_price"
                        :mrp="$listing->price"
                        :discount-label="$listing->discount_label"
                        :shop-name="$shop->name"
                    />
                @empty
                    <div class="col-span-full p-8 text-center rounded-xl bg-slate-50 border border-fk-border text-sm text-fk-muted">
                        No matching products found in this shop.
                    </div>
                @endforelse
            </div>

            <div>{{ $listings->links() }}</div>
        </section>

        <!-- Shop Ratings & Customer Reviews -->
        <section id="shop-ratings" class="bg-white rounded-xl border border-fk-border/80 shadow-sm p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
            <!-- Left: Overall Score + Rate This Shop Form -->
            <div class="lg:col-span-5 space-y-5">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-fk-ink">Shop Ratings &amp; Reviews</h2>
                    <p class="text-xs text-fk-muted">See what local shoppers say or leave your own rating</p>
                </div>

                <!-- Overall Score & Star Breakdown -->
                <div class="p-4 rounded-xl bg-[#F8FAFC] border border-fk-border/70 grid grid-cols-12 gap-4 items-center">
                    <div class="col-span-5 text-center border-r border-fk-border pr-3">
                        <div class="text-3xl sm:text-4xl font-extrabold text-fk-ink tabular-nums flex items-center justify-center gap-1">
                            <span>{{ $avgRating !== null ? number_format($avgRating, 1) : '—' }}</span>
                            <i data-lucide="star" class="w-6 h-6 text-amber-400 fill-amber-400"></i>
                        </div>
                        <div class="text-xs text-fk-muted mt-1">
                            {{ $shop->ratings_count }} {{ Str::plural('Rating', $shop->ratings_count) }}
                        </div>
                    </div>
                    <div class="col-span-7 space-y-1.5">
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            @php
                                $count = $ratingBreakdown[$star] ?? 0;
                                $pct = $shop->ratings_count > 0 ? round(($count / $shop->ratings_count) * 100) : 0;
                            @endphp
                            <div class="flex items-center gap-2 text-[11px] tabular-nums">
                                <span class="w-5 font-semibold text-fk-ink">{{ $star }}★</span>
                                <div class="flex-1 h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full rounded-full {{ $star >= 4 ? 'bg-fk-green' : ($star === 3 ? 'bg-amber-400' : 'bg-fk-orange') }}"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                                <span class="w-6 text-right text-fk-muted">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Rate This Shop Form -->
                <div class="p-4 sm:p-5 rounded-xl border border-fk-border bg-white space-y-4" x-data="{ rating: 5, hover: 0 }">
                    <h3 class="text-sm font-bold text-fk-ink">Rate {{ $shop->name }}</h3>

                    @if (session('rating_success'))
                        <div class="p-3 rounded-lg bg-in-stock-container text-on-in-stock-container text-xs font-semibold">
                            {{ session('rating_success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3 rounded-lg bg-light-error-container text-light-on-error-container text-xs">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('web.shop.rate', $shop) }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="rating" :value="rating">

                        <div>
                            <span class="block text-xs font-semibold text-fk-muted mb-1.5">Your Star Rating</span>
                            <div class="flex items-center gap-1.5">
                                <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                                    <button type="button"
                                            @click="rating = star"
                                            @mouseenter="hover = star"
                                            @mouseleave="hover = 0"
                                            :aria-label="'Rate ' + star + ' stars'"
                                            class="p-1 rounded hover:scale-110 transition">
                                        <svg class="w-6 h-6 transition"
                                             :class="(hover || rating) >= star ? 'text-amber-400 fill-amber-400' : 'text-slate-300'"
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" fill="none">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                        </svg>
                                    </button>
                                </template>
                                <span class="ml-2 text-xs font-bold text-fk-ink" x-text="rating + ' / 5'"></span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-fk-muted mb-1">Your Name</label>
                            <input type="text" name="reviewer_name" value="{{ old('reviewer_name', auth()->user()?->name) }}"
                                   placeholder="e.g. Aarav Sharma"
                                   class="w-full px-3 py-2 text-xs rounded-lg border border-fk-border focus:border-fk-blue focus:ring-1 focus:ring-fk-blue">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-fk-muted mb-1">Review (optional)</label>
                            <textarea name="comment" rows="3" placeholder="Share your experience with stock, pricing, or service..."
                                      class="w-full px-3 py-2 text-xs rounded-lg border border-fk-border focus:border-fk-blue focus:ring-1 focus:ring-fk-blue">{{ old('comment') }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-lg bg-fk-orange text-white text-xs font-bold hover:opacity-95 transition">
                            Submit Shop Rating
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right: Customer Reviews List -->
            <div class="lg:col-span-7 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm sm:text-base font-bold text-fk-ink">Customer Reviews ({{ $shop->ratings_count }})</h3>
                </div>

                @forelse ($ratings as $rev)
                    <article class="p-4 rounded-xl border border-fk-border/80 bg-[#FAFBFD] space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-fk-blue text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($rev->reviewer_name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-fk-ink">{{ $rev->reviewer_name }}</div>
                                    <div class="text-[11px] text-fk-muted">{{ $rev->created_at->diffForHumans() }}</div>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] text-[11px] font-bold text-white {{ $rev->rating >= 4 ? 'bg-fk-green' : ($rev->rating === 3 ? 'bg-amber-500' : 'bg-fk-orange') }}">
                                <span>{{ $rev->rating }}</span>
                                <i data-lucide="star" class="w-3 h-3 fill-white"></i>
                            </span>
                        </div>
                        @if ($rev->comment)
                            <p class="text-xs sm:text-sm text-fk-ink/90 leading-relaxed">{{ $rev->comment }}</p>
                        @endif
                    </article>
                @empty
                    <div class="p-8 rounded-xl border border-dashed border-fk-border text-center text-xs sm:text-sm text-fk-muted">
                        No reviews yet for {{ $shop->name }}. Be the first customer to share your feedback!
                    </div>
                @endforelse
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
