@extends('layouts.web')

@section('title', 'Nearbi — Shop Locally at Best Prices')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 w-full py-3 px-2 sm:px-4">
        <div class="max-w-[1440px] mx-auto space-y-3">

            <!-- Flipkart Signature Horizontal Category + Subcategory Strip (No X-Axis Overflow) -->
            <section aria-label="Categories" x-data="{ activeCat: null }" @mouseleave="activeCat = null"
                     class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] relative">
                <div class="px-4 py-3 flex items-center justify-between gap-6 overflow-x-auto">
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
                        <div class="shrink-0 min-w-[88px] text-center"
                             @mouseenter="activeCat = {{ $cat->children->isNotEmpty() ? $cat->id : 'null' }}">
                            <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                               class="flex flex-col items-center gap-1.5 group">
                                <div class="w-12 h-12 rounded-full bg-[#F0F5FF] overflow-hidden flex items-center justify-center text-fk-blue group-hover:bg-fk-blue group-hover:text-white transition">
                                    @if ($cat->image)
                                        <img src="{{ $cat->image }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                                    @else
                                        <i data-lucide="{{ $iconMap[$cat->slug] ?? 'tag' }}" class="w-5 h-5"></i>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-fk-ink group-hover:text-fk-blue leading-tight inline-flex items-center gap-0.5">
                                    {{ Str::before($cat->name, ' &') }}
                                    @if ($cat->children->isNotEmpty())
                                        <i data-lucide="chevron-down" class="w-3 h-3 text-fk-muted"></i>
                                    @endif
                                </span>
                            </a>
                        </div>
                    @endforeach
                </div>

                <!-- Full-width Subcategory Tray (never overflows horizontally) -->
                @foreach ($categories as $cat)
                    @if ($cat->children->isNotEmpty())
                        <div x-show="activeCat === {{ $cat->id }}" style="display: none;"
                             class="border-t border-fk-border bg-[#FAFAFA] px-5 py-3 flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase text-fk-muted mr-2">{{ $cat->name }}:</span>
                            @foreach ($cat->children as $child)
                                <a href="{{ route('web.search', ['q' => Str::before($child->name, ' '), 'category_id' => $child->id]) }}"
                                   class="px-3 py-1 rounded-[2px] bg-white border border-fk-border text-xs font-medium text-fk-ink hover:border-fk-blue hover:text-fk-blue transition">
                                    {{ $child->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </section>

            <!-- Auto Carousel WITHOUT Arrow Overlay Buttons — Uses Nav Buttons Instead -->
            @if ($banners->isNotEmpty())
                <section x-data="{ slide: 0, total: {{ $banners->count() }} }"
                         x-init="if (total > 1) setInterval(() => { slide = (slide + 1) % total; }, 5000)"
                         class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] overflow-hidden">
                    <div class="relative">
                        @foreach ($banners as $idx => $banner)
                            <div x-show="slide === {{ $idx }}"
                                 style="background-color: {{ $banner->bg_color ?: '#2874F0' }};"
                                 class="text-white px-6 sm:px-12 py-8 sm:py-10 grid grid-cols-1 md:grid-cols-12 items-center gap-6">
                                <div class="md:col-span-7 space-y-2.5">
                                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">{{ $banner->title }}</h1>
                                    @if ($banner->subtitle)
                                        <p class="text-sm text-white/90 max-w-xl">{{ $banner->subtitle }}</p>
                                    @endif
                                    <div class="pt-2">
                                        <a href="{{ $banner->cta_url }}"
                                           class="inline-block px-5 py-2 rounded-[2px] bg-fk-yellow text-fk-ink text-xs font-bold uppercase tracking-wide hover:bg-amber-300 transition">
                                            {{ $banner->cta_text }}
                                        </a>
                                    </div>
                                </div>
                                <div class="md:col-span-5 flex justify-end">
                                    @if ($banner->image_url)
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}"
                                             class="w-full max-w-sm h-44 sm:h-52 object-cover rounded-[4px] shadow-md border border-white/20">
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Clean Nav Buttons Bar -->
                    <div class="bg-white border-t border-fk-border px-4 py-2 flex items-center gap-2 overflow-x-auto">
                        @foreach ($banners as $idx => $banner)
                            <button type="button" @click="slide = {{ $idx }}"
                                    class="px-3.5 py-1.5 rounded-[2px] text-xs font-semibold whitespace-nowrap transition"
                                    :class="slide === {{ $idx }} ? 'bg-fk-blue text-white' : 'bg-[#F0F5FF] text-fk-ink hover:bg-blue-100'">
                                {{ $banner->title }}
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Top Deals Nearby + 2-Column Right Ad Card -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
                <div class="{{ $rightAd ? 'lg:col-span-10' : 'lg:col-span-12' }} bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] flex flex-col">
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

                    <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4 flex-1">
                        @forelse ($deals as $deal)
                            <a href="{{ route('web.product', $deal->product) }}"
                               class="border border-fk-border/80 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md hover:-translate-y-0.5 transition bg-white">
                                @if ($deal->discount_label)
                                    <span class="self-start px-2 py-0.5 rounded-[2px] bg-fk-green text-white text-[10px] font-bold uppercase mb-2">
                                        {{ $deal->discount_label }}
                                    </span>
                                @endif
                                <div class="w-28 h-28 sm:w-32 sm:h-32 flex items-center justify-center mb-3 overflow-hidden">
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
                                </div>
                                <div class="text-xs text-fk-muted mt-1 truncate w-full">{{ $deal->shop?->name }}</div>
                            </a>
                        @empty
                            <div class="col-span-4 py-6 text-center text-sm text-fk-muted">No active deals yet.</div>
                        @endforelse
                    </div>
                </div>

                @if ($rightAd)
                    <a href="{{ $rightAd->target_url }}"
                       class="lg:col-span-2 bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] overflow-hidden flex flex-col justify-between border border-fk-border/60 hover:shadow-md transition group">
                        <div class="relative flex-1 bg-[#F0F5FF]">
                            @if ($rightAd->image_url)
                                <img src="{{ $rightAd->image_url }}" alt="{{ $rightAd->title }}" class="w-full h-44 lg:h-full object-cover group-hover:scale-105 transition duration-300">
                            @endif
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-[2px] bg-fk-ink/80 text-white text-[10px] font-bold uppercase">
                                {{ $rightAd->badge_text }}
                            </span>
                        </div>
                        <div class="p-3 bg-white border-t border-fk-border">
                            <div class="text-xs font-bold text-fk-ink line-clamp-1">{{ $rightAd->title }}</div>
                            @if ($rightAd->subtitle)
                                <div class="text-[11px] text-fk-muted mt-0.5 line-clamp-2">{{ $rightAd->subtitle }}</div>
                            @endif
                            <div class="text-[11px] font-bold text-fk-blue mt-1.5">Explore →</div>
                        </div>
                    </a>
                @endif
            </section>

            <!-- Popular Products Near You + 2-Column Left Ad Card -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
                @if ($leftAd)
                    <a href="{{ $leftAd->target_url }}"
                       class="lg:col-span-2 bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] overflow-hidden flex flex-col justify-between border border-fk-border/60 hover:shadow-md transition group">
                        <div class="relative flex-1 bg-[#F0F5FF]">
                            @if ($leftAd->image_url)
                                <img src="{{ $leftAd->image_url }}" alt="{{ $leftAd->title }}" class="w-full h-44 lg:h-full object-cover group-hover:scale-105 transition duration-300">
                            @endif
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-[2px] bg-fk-ink/80 text-white text-[10px] font-bold uppercase">
                                {{ $leftAd->badge_text }}
                            </span>
                        </div>
                        <div class="p-3 bg-white border-t border-fk-border">
                            <div class="text-xs font-bold text-fk-ink line-clamp-1">{{ $leftAd->title }}</div>
                            @if ($leftAd->subtitle)
                                <div class="text-[11px] text-fk-muted mt-0.5 line-clamp-2">{{ $leftAd->subtitle }}</div>
                            @endif
                            <div class="text-[11px] font-bold text-fk-blue mt-1.5">Explore →</div>
                        </div>
                    </a>
                @endif

                <div class="{{ $leftAd ? 'lg:col-span-10' : 'lg:col-span-12' }} bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] flex flex-col">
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

                    <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4 flex-1">
                        @foreach ($products as $prod)
                            <a href="{{ route('web.product', $prod) }}"
                               class="border border-fk-border/80 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md hover:-translate-y-0.5 transition bg-white">
                                <div class="w-28 h-28 sm:w-32 sm:h-32 flex items-center justify-center mb-3 overflow-hidden">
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
                </div>
            </section>

            <!-- Category-Wise Product Sections (Only categories with in-stock products) -->
            @foreach ($categorySections as $section)
                <section class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                    <div class="px-5 py-4 border-b border-fk-border flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-fk-ink">Best of {{ $section['category']->name }}</h2>
                            <p class="text-xs text-fk-muted">In stock at nearby stores</p>
                        </div>
                        <a href="{{ route('web.search', ['q' => Str::before($section['category']->name, ' '), 'category_id' => $section['category']->id]) }}"
                           class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition"
                           aria-label="Explore {{ $section['category']->name }}">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                        @foreach ($section['products'] as $prod)
                            <a href="{{ route('web.product', $prod) }}"
                               class="border border-fk-border/80 rounded-[4px] p-4 flex flex-col items-center text-center hover:shadow-md hover:-translate-y-0.5 transition bg-white">
                                <div class="w-28 h-28 sm:w-32 sm:h-32 flex items-center justify-center mb-3 overflow-hidden">
                                    @if ($prod->images[0] ?? null)
                                        <img src="{{ $prod->images[0] }}" alt="{{ $prod->name }}" class="max-h-full max-w-full object-contain hover:scale-105 transition">
                                    @else
                                        <i data-lucide="package" class="w-12 h-12 text-slate-300"></i>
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
            @endforeach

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
