@extends('layouts.web')

@section('title', 'Nearbi — Shop Locally at Best Prices')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 w-full py-3 px-2 sm:px-4">
        <div class="max-w-[1440px] mx-auto space-y-3">

            <!-- Flipkart Signature Horizontal Category Icon Strip -->
            <section aria-label="Categories" class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] px-4 py-3 overflow-x-auto">
                <div class="flex items-center justify-between gap-6 min-w-max sm:min-w-0">
                    @php
                        $iconMap = [
                            'groceries-staples' => 'shopping-basket',
                            'pharmacy-health' => 'pill',
                            'electronics-accessories' => 'smartphone',
                            'personal-care' => 'sparkles',
                            'beverages' => 'coffee',
                            'household-cleaning' => 'home',
                            'stationery-office' => 'pen-tool',
                            'baby-pet-care' => 'heart',
                        ];
                    @endphp
                    @foreach ($categories as $cat)
                        <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                           class="flex flex-col items-center gap-1.5 min-w-[84px] group text-center">
                            <div class="w-12 h-12 rounded-full bg-[#F0F5FF] flex items-center justify-center text-fk-blue group-hover:bg-fk-blue group-hover:text-white group-hover:scale-105 transition">
                                <i data-lucide="{{ $iconMap[$cat->slug] ?? 'tag' }}" class="w-5 h-5"></i>
                            </div>
                            <span class="text-xs font-semibold text-fk-ink group-hover:text-fk-blue leading-tight">
                                {{ Str::before($cat->name, ' &') }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- Flipkart-Style Clean Promotional Carousel with Indicator Bars -->
            <section x-data="{ slide: 0, slides: [
                { title: 'Compare Local Prices in Seconds', sub: 'Find Amul Butter, groceries & daily staples stocked within 5 km of you.', cta: 'Search Groceries', q: 'Amul Butter', bg: 'bg-[#2874F0]' },
                { title: 'Pharmacy & First Aid Nearby', sub: 'Check live shelf stock at verified neighbourhood medical stores before you step out.', cta: 'Search Pharmacy', q: 'Paracetamol', bg: 'bg-[#1E5BC6]' },
                { title: 'Cables, Chargers & Accessories', sub: 'Skip 2-day shipping — pick up USB-C cables & adapters around the corner.', cta: 'Search Electronics', q: 'USB-C', bg: 'bg-[#0F172A]' }
            ] }" x-init="setInterval(() => { slide = (slide + 1) % 3; }, 5500)"
                     class="relative bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] overflow-hidden">
                <template x-for="(s, idx) in slides" :key="idx">
                    <div x-show="slide === idx" :class="s.bg"
                         class="text-white px-8 sm:px-14 py-10 sm:py-12 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
                        <div class="max-w-xl space-y-2">
                            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight" x-text="s.title"></h1>
                            <p class="text-sm text-white/85" x-text="s.sub"></p>
                            <div class="pt-2">
                                <a :href="'/search?q=' + encodeURIComponent(s.q)"
                                   class="inline-block px-5 py-2 rounded-[2px] bg-fk-yellow text-fk-ink text-xs font-bold uppercase tracking-wide hover:bg-amber-300 transition"
                                   x-text="s.cta"></a>
                            </div>
                        </div>
                        <div class="hidden md:flex items-center justify-center w-28 h-28 rounded-full bg-white/10">
                            <i data-lucide="map-pin" class="w-12 h-12 text-fk-yellow"></i>
                        </div>
                    </div>
                </template>

                <button type="button" @click="slide = (slide + 2) % 3" aria-label="Previous slide"
                        class="absolute left-0 top-1/2 -translate-y-1/2 w-9 h-20 bg-white/90 hover:bg-white text-fk-ink shadow flex items-center justify-center rounded-r-[4px]">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
                <button type="button" @click="slide = (slide + 1) % 3" aria-label="Next slide"
                        class="absolute right-0 top-1/2 -translate-y-1/2 w-9 h-20 bg-white/90 hover:bg-white text-fk-ink shadow flex items-center justify-center rounded-l-[4px]">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>

                <!-- Flipkart Bottom Slide Indicator Bars -->
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5">
                    <template x-for="idx in [0, 1, 2]" :key="idx">
                        <button type="button" @click="slide = idx" aria-label="Go to slide"
                                class="h-1 rounded-full transition-all"
                                :class="slide === idx ? 'w-6 bg-white' : 'w-2 bg-white/45'"></button>
                    </template>
                </div>
            </section>

            <!-- Top Deals Nearby (Flipkart White Section Strip) -->
            <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-fk-ink">Top Deals Nearby</h2>
                        <p class="text-xs text-fk-muted">Live discounts from verified shops around you</p>
                    </div>
                    <a href="{{ route('web.search', ['q' => 'Amul', 'sort' => 'price']) }}"
                       class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition"
                       aria-label="View all deals">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @forelse ($deals as $deal)
                        <a href="{{ route('web.product', $deal->product) }}"
                           class="border border-fk-border/80 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md hover:-translate-y-0.5 transition bg-white relative">
                            @if ($deal->discount_label)
                                <span class="self-start px-2 py-0.5 rounded-[2px] bg-fk-green text-white text-[10px] font-bold uppercase mb-2">
                                    {{ $deal->discount_label }}
                                </span>
                            @endif
                            <div class="w-32 h-32 sm:w-36 sm:h-36 flex items-center justify-center mb-3 overflow-hidden">
                                @if ($deal->product?->images[0] ?? null)
                                    <img src="{{ $deal->product->images[0] }}" alt="{{ $deal->product->name }}" class="max-h-full max-w-full object-contain hover:scale-105 transition">
                                @else
                                    <i data-lucide="package" class="w-12 h-12 text-slate-300"></i>
                                @endif
                            </div>
                            <div class="text-sm font-medium text-fk-ink line-clamp-1">
                                {{ $deal->product?->name }} {{ $deal->product?->unit }}
                            </div>
                            <div class="mt-1 flex items-baseline justify-center gap-1.5 tabular-nums">
                                <span class="text-sm font-bold text-fk-ink">₹{{ number_format($deal->discounted_price, 0) }}</span>
                                @if ($deal->discounted_price < $deal->price)
                                    <span class="text-xs text-fk-muted line-through">₹{{ number_format($deal->price, 0) }}</span>
                                @endif
                                @if ($deal->discount_label)
                                    <span class="text-xs font-bold text-fk-green">{{ $deal->discount_label }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-fk-muted mt-1 truncate w-full">{{ $deal->shop?->name }}</div>
                        </a>
                    @empty
                        <div class="col-span-4 py-6 text-center text-sm text-fk-muted">No active deals yet.</div>
                    @endforelse
                </div>
            </section>

            <!-- Flipkart 3-Column Quick Promo Tiles -->
            <section class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <a href="{{ route('web.search', ['q' => 'Amul']) }}"
                   class="bg-[#E3F2FD] border border-blue-200/70 rounded-[2px] p-5 flex items-center justify-between hover:shadow-sm transition">
                    <div>
                        <div class="text-xs font-bold uppercase text-fk-blue">Fresh Dairy &amp; Butter</div>
                        <div class="text-base font-bold text-fk-ink mt-0.5">Compare 3+ Local Stores</div>
                        <div class="text-xs font-semibold text-fk-blue mt-2">Explore Now →</div>
                    </div>
                    <i data-lucide="milk" class="w-10 h-10 text-fk-blue/70"></i>
                </a>
                <a href="{{ route('web.search', ['q' => 'Paracetamol']) }}"
                   class="bg-[#E8F5E9] border border-green-200/70 rounded-[2px] p-5 flex items-center justify-between hover:shadow-sm transition">
                    <div>
                        <div class="text-xs font-bold uppercase text-fk-green">Express Pharmacy</div>
                        <div class="text-base font-bold text-fk-ink mt-0.5">Live Stock &amp; Open Hours</div>
                        <div class="text-xs font-semibold text-fk-green mt-2">Check Nearby →</div>
                    </div>
                    <i data-lucide="heart-pulse" class="w-10 h-10 text-fk-green/70"></i>
                </a>
                <a href="{{ route('web.search', ['q' => 'USB-C']) }}"
                   class="bg-[#FFF3E0] border border-amber-200/70 rounded-[2px] p-5 flex items-center justify-between hover:shadow-sm transition">
                    <div>
                        <div class="text-xs font-bold uppercase text-fk-orange">Tech Accessories</div>
                        <div class="text-base font-bold text-fk-ink mt-0.5">Cables, Chargers &amp; Audio</div>
                        <div class="text-xs font-semibold text-fk-orange mt-2">Find Nearby →</div>
                    </div>
                    <i data-lucide="cable" class="w-10 h-10 text-fk-orange/70"></i>
                </a>
            </section>

            <!-- Best Sellers & Popular Products Near You -->
            <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-fk-ink">Popular Products Near You</h2>
                        <p class="text-xs text-fk-muted">Click any item to compare prices across nearby stores</p>
                    </div>
                    <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}"
                       class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition"
                       aria-label="Open map search">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach ($products as $prod)
                        <a href="{{ route('web.product', $prod) }}"
                           class="border border-fk-border/80 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md hover:-translate-y-0.5 transition bg-white">
                            <div class="w-32 h-32 sm:w-36 sm:h-36 flex items-center justify-center mb-3 overflow-hidden">
                                @if ($prod->images[0] ?? null)
                                    <img src="{{ $prod->images[0] }}" alt="{{ $prod->name }}" class="max-h-full max-w-full object-contain hover:scale-105 transition">
                                @else
                                    <i data-lucide="shopping-bag" class="w-12 h-12 text-slate-300"></i>
                                @endif
                            </div>
                            <div class="text-sm font-medium text-fk-ink line-clamp-1">
                                {{ $prod->name }} {{ $prod->unit }}
                            </div>
                            <div class="text-sm font-bold text-fk-ink mt-1 tabular-nums">
                                From ₹{{ number_format((float) $prod->listings_min_discounted_price, 0) }}
                            </div>
                            <div class="mt-1 px-2 py-0.5 rounded-[2px] bg-[#E8F5E9] text-fk-green text-[11px] font-bold">
                                {{ $prod->listings_count }} {{ Str::plural('shop', $prod->listings_count) }} nearby
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- Verified Neighbourhood Shops -->
            <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                    <h2 class="text-lg font-bold text-fk-ink">Verified Neighbourhood Shops</h2>
                    <a href="{{ route('web.search', ['q' => 'Amul']) }}" class="text-xs font-semibold text-fk-blue hover:underline">View on Map →</a>
                </div>

                <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($shops as $shop)
                        <a href="{{ route('web.shop', $shop) }}"
                           class="border border-fk-border rounded-[4px] p-4 flex flex-col justify-between gap-2 hover:border-fk-blue hover:shadow-sm transition">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-bold text-fk-ink">{{ $shop->name }}</h3>
                                    <span class="px-2 py-0.5 rounded-[2px] text-[11px] font-semibold {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                                        {{ $shop->is_open_now ? 'Open' : 'Closed' }}
                                    </span>
                                </div>
                                <p class="text-xs text-fk-muted mt-1">{{ $shop->address }}, {{ $shop->city }}</p>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-fk-border/60">
                                <span class="text-fk-muted">{{ $shop->phone }}</span>
                                <span class="font-semibold text-fk-blue">{{ $shop->listings_count }} items →</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>

        </div>
    </main>
@endsection
