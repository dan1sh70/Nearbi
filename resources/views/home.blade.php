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
                            <div class="w-12 h-12 rounded-full bg-[#F0F5FF] flex items-center justify-center text-fk-blue group-hover:bg-fk-blue group-hover:text-white transition">
                                <i data-lucide="{{ $iconMap[$cat->slug] ?? 'tag' }}" class="w-5 h-5"></i>
                            </div>
                            <span class="text-xs font-semibold text-fk-ink group-hover:text-fk-blue leading-tight">
                                {{ Str::before($cat->name, ' &') }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- Flipkart-Style Clean Promotional Carousel -->
            <section x-data="{ slide: 0, slides: [
                { title: 'Compare Local Prices in Seconds', sub: 'Find Amul Butter, groceries & daily staples stocked within 5 km of you.', cta: 'Search Groceries', q: 'Amul Butter', bg: 'bg-[#2874F0]' },
                { title: 'Pharmacy & First Aid Nearby', sub: 'Check live shelf stock at verified neighbourhood medical stores before you step out.', cta: 'Search Pharmacy', q: 'Paracetamol', bg: 'bg-[#1E5BC6]' },
                { title: 'Cables, Chargers & Accessories', sub: 'Skip 2-day shipping — pick up USB-C cables & adapters around the corner.', cta: 'Search Electronics', q: 'USB-C', bg: 'bg-[#0F172A]' }
            ] }" class="relative bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] overflow-hidden">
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
            </section>

            <!-- Top Deals Nearby (Flipkart White Section Strip) -->
            <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                    <h2 class="text-lg font-bold text-fk-ink">Top Deals Nearby</h2>
                    <a href="{{ route('web.search', ['q' => 'Amul', 'sort' => 'price']) }}"
                       class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition"
                       aria-label="View all deals">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @forelse ($deals as $deal)
                        <a href="{{ route('web.product', $deal->product) }}"
                           class="border border-fk-border/70 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md transition bg-white">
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
                            <div class="text-sm font-bold text-fk-green mt-1">
                                ₹{{ number_format($deal->discounted_price, 0) }}
                                @if ($deal->discount_label)
                                    <span class="ml-1 text-xs">({{ $deal->discount_label }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-fk-muted mt-0.5 truncate w-full">{{ $deal->shop?->name }}</div>
                        </a>
                    @empty
                        <div class="col-span-4 py-6 text-center text-sm text-fk-muted">No active deals yet.</div>
                    @endforelse
                </div>
            </section>

            <!-- Best Sellers & Popular Products Near You -->
            <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                    <h2 class="text-lg font-bold text-fk-ink">Popular Products Near You</h2>
                    <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}"
                       class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition"
                       aria-label="Open map search">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach ($products as $prod)
                        <a href="{{ route('web.product', $prod) }}"
                           class="border border-fk-border/70 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md transition bg-white">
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
                            <div class="text-xs font-semibold text-fk-green mt-0.5">
                                Available at {{ $prod->listings_count }} {{ Str::plural('shop', $prod->listings_count) }}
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
                           class="border border-fk-border rounded-[4px] p-4 flex flex-col justify-between gap-2 hover:border-fk-blue transition">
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
