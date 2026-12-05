@extends('layouts.web')

@section('title', 'Nearbi — Shop Locally at Best Prices')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 w-full py-3 sm:py-4 px-3 sm:px-6 lg:px-12">
        <div class="max-w-[1440px] mx-auto space-y-3">

            <!-- Flipkart Signature Horizontal Category + Subcategory Strip (No X-Axis Overflow) -->
            <section aria-label="Categories" x-data="{ activeCat: null }" @mouseleave="activeCat = null"
                     class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] relative">
                <div class="px-3 sm:px-4 py-2.5 sm:py-3 flex items-center justify-between gap-3 sm:gap-6 overflow-x-auto">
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
                        <div class="shrink-0 min-w-[72px] sm:min-w-[88px] text-center"
                             @mouseenter="activeCat = {{ $cat->children->isNotEmpty() ? $cat->id : 'null' }}">
                            <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                               class="flex flex-col items-center gap-1.5 group">
                                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-[#F0F5FF] overflow-hidden flex items-center justify-center text-fk-blue group-hover:bg-fk-blue group-hover:text-white transition">
                                    @if ($cat->image)
                                        <img src="{{ $cat->image }}" alt="{{ $cat->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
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
                                 class="text-white px-4 sm:px-8 lg:px-12 py-5 sm:py-8 lg:py-10 grid grid-cols-1 md:grid-cols-12 items-center gap-4 sm:gap-6">
                                <div class="md:col-span-7 space-y-2 sm:space-y-2.5">
                                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold tracking-tight">{{ $banner->title }}</h1>
                                    @if ($banner->subtitle)
                                        <p class="text-xs sm:text-sm text-white/90 max-w-xl">{{ $banner->subtitle }}</p>
                                    @endif
                                    <div class="pt-1 sm:pt-2">
                                        <a href="{{ $banner->cta_url }}"
                                           class="inline-block px-4 sm:px-5 py-2 rounded-[2px] bg-fk-yellow text-fk-ink text-xs font-bold uppercase tracking-wide hover:bg-amber-300 transition">
                                            {{ $banner->cta_text }}
                                        </a>
                                    </div>
                                </div>
                                <div class="md:col-span-5 flex justify-center md:justify-end">
                                    @if ($banner->image_url)
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy" decoding="async"
                                             class="w-full max-w-sm h-36 sm:h-44 lg:h-52 object-cover rounded-[4px] shadow-md border border-white/20">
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
            <section x-data="{ ready: false }" x-init="setTimeout(() => ready = true, 180)"
                     class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
                <div class="{{ $rightAd ? 'lg:col-span-10' : 'lg:col-span-12' }} bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px] flex flex-col">
                    <div class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-fk-border flex items-center justify-between">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-fk-ink">Top Deals Nearby</h2>
                            <p class="text-xs text-fk-muted">Live discounts from verified shops around you</p>
                        </div>
                        <a href="{{ route('web.search', ['q' => 'Amul', 'sort' => 'price']) }}"
                           class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition shrink-0"
                           aria-label="View all deals">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <!-- Skeleton Grid -->
                    <div x-show="!ready" aria-busy="true" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 flex-1 animate-pulse">
                        @for ($s = 0; $s < 4; $s++)
                            <div class="rounded-xl border border-fk-border/60 bg-white overflow-hidden">
                                <div class="aspect-[4/3] bg-slate-200"></div>
                                <div class="p-3 space-y-2">
                                    <div class="h-3.5 w-3/4 rounded bg-slate-200"></div>
                                    <div class="h-4 w-1/2 rounded bg-slate-200"></div>
                                    <div class="h-3 w-2/3 rounded bg-slate-100"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    <div x-show="ready" style="display: none;" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 flex-1">
                        @forelse ($deals as $deal)
                            <x-product-card
                                :product="$deal->product"
                                :price="$deal->discounted_price"
                                :mrp="$deal->price"
                                :discount-label="$deal->discount_label"
                                :shop-name="$deal->shop?->name"
                            />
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

            <!-- 3-Card Promo Banner Strip -->
            <section aria-label="Featured promotions" class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                <a href="{{ route('web.search', ['q' => 'Amul', 'sort' => 'price']) }}"
                   style="background: linear-gradient(135deg, #0E5866 0%, #177889 100%);"
                   class="rounded-xl overflow-hidden grid grid-cols-12 items-center min-h-[150px] text-white shadow-sm hover:shadow-md transition group">
                    <div class="col-span-7 p-4 sm:p-5 flex flex-col justify-between gap-2.5">
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold leading-snug">Deals You'll Love This Week!</h3>
                            <p class="text-xs text-white/85 mt-1">Up to 40% Off Nearby</p>
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-white text-fk-ink text-xs font-bold group-hover:bg-fk-yellow transition">
                                <span>Shop Deals</span>
                                <span>→</span>
                            </span>
                        </div>
                    </div>
                    <div class="col-span-5 h-full">
                        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=480&q=80" alt="Weekly grocery deals" loading="lazy" decoding="async"
                             class="w-full h-full min-h-[150px] object-cover group-hover:scale-105 transition duration-300">
                    </div>
                </a>

                <a href="{{ route('web.search', ['q' => 'Household']) }}"
                   style="background: linear-gradient(135deg, #F8D49D 0%, #F3BF76 100%);"
                   class="rounded-xl overflow-hidden grid grid-cols-12 items-center min-h-[150px] text-fk-ink shadow-sm hover:shadow-md transition group">
                    <div class="col-span-7 p-4 sm:p-5 flex flex-col justify-between gap-2.5">
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold leading-snug">Home &amp; Daily Essentials</h3>
                            <p class="text-xs text-fk-ink/75 mt-1">Fresh stock in your area</p>
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-fk-ink text-white text-xs font-bold group-hover:bg-fk-blue transition">
                                <span>Shop Now</span>
                                <span>→</span>
                            </span>
                        </div>
                    </div>
                    <div class="col-span-5 h-full">
                        <img src="https://images.unsplash.com/photo-1556228453-efd6c1ff04f6?w=480&q=80" alt="Home essentials" loading="lazy" decoding="async"
                             class="w-full h-full min-h-[150px] object-cover group-hover:scale-105 transition duration-300">
                    </div>
                </a>

                <a href="{{ route('web.search', ['q' => 'Electronics']) }}"
                   style="background: linear-gradient(135deg, #F35C22 0%, #FB773C 100%);"
                   class="rounded-xl overflow-hidden grid grid-cols-12 items-center min-h-[150px] text-white shadow-sm hover:shadow-md transition group">
                    <div class="col-span-7 p-4 sm:p-5 flex flex-col justify-between gap-2.5">
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold leading-snug">Compare &amp; Save More!</h3>
                            <p class="text-xs text-white/90 mt-1">Smart local price picks</p>
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-white text-fk-ink text-xs font-bold group-hover:bg-fk-yellow transition">
                                <span>Explore Picks</span>
                                <span>→</span>
                            </span>
                        </div>
                    </div>
                    <div class="col-span-5 h-full">
                        <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=480&q=80" alt="Electronics and gadgets" loading="lazy" decoding="async"
                             class="w-full h-full min-h-[150px] object-cover group-hover:scale-105 transition duration-300">
                    </div>
                </a>
            </section>

            <!-- Popular Products Near You + 2-Column Left Ad Card -->
            <section x-data="{ visible: false }"
                     x-init="const io = new IntersectionObserver((e) => { if (e[0].isIntersecting) { setTimeout(() => visible = true, 160); io.disconnect(); } }, { rootMargin: '120px' }); io.observe($el);"
                     class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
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
                    <div class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-fk-border flex items-center justify-between">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-fk-ink">Popular Products Near You</h2>
                            <p class="text-xs text-fk-muted">Click any item to compare prices across nearby stores</p>
                        </div>
                        <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}"
                           class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition shrink-0"
                           aria-label="Open map search">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <!-- Skeleton Grid -->
                    <div x-show="!visible" aria-busy="true" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 flex-1 animate-pulse">
                        @for ($s = 0; $s < 4; $s++)
                            <div class="rounded-xl border border-fk-border/60 bg-white overflow-hidden">
                                <div class="aspect-[4/3] bg-slate-200"></div>
                                <div class="p-3 space-y-2">
                                    <div class="h-3.5 w-3/4 rounded bg-slate-200"></div>
                                    <div class="h-4 w-1/2 rounded bg-slate-200"></div>
                                    <div class="h-3 w-2/3 rounded bg-slate-100"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    <div x-show="visible" style="display: none;" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 flex-1">
                        @foreach ($products as $prod)
                            <x-product-card
                                :product="$prod"
                                :price="$prod->listings_min_discounted_price"
                                :shop-count="$prod->listings_count"
                            />
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Category-Wise Product Sections (Only categories with in-stock products, Lazy-Revealed) -->
            @foreach ($categorySections as $section)
                <section x-data="{ visible: false }"
                         x-init="const io = new IntersectionObserver((e) => { if (e[0].isIntersecting) { setTimeout(() => visible = true, 160); io.disconnect(); } }, { rootMargin: '120px' }); io.observe($el);"
                         class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[2px]">
                    <div class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-fk-border flex items-center justify-between">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-fk-ink">Best of {{ $section['category']->name }}</h2>
                            <p class="text-xs text-fk-muted">In stock at nearby stores</p>
                        </div>
                        <a href="{{ route('web.search', ['q' => Str::before($section['category']->name, ' '), 'category_id' => $section['category']->id]) }}"
                           class="w-7 h-7 rounded-full bg-fk-blue text-white flex items-center justify-center hover:bg-fk-blue-dark transition shrink-0"
                           aria-label="Explore {{ $section['category']->name }}">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <div x-show="!visible" aria-busy="true" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 animate-pulse">
                        @for ($s = 0; $s < 4; $s++)
                            <div class="rounded-xl border border-fk-border/60 bg-white overflow-hidden">
                                <div class="aspect-[4/3] bg-slate-200"></div>
                                <div class="p-3 space-y-2">
                                    <div class="h-3.5 w-3/4 rounded bg-slate-200"></div>
                                    <div class="h-4 w-1/2 rounded bg-slate-200"></div>
                                    <div class="h-3 w-2/3 rounded bg-slate-100"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    <div x-show="visible" style="display: none;" class="p-3 sm:p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4">
                        @foreach ($section['products'] as $prod)
                            <x-product-card
                                :product="$prod"
                                :price="$prod->listings_min_discounted_price"
                                :shop-count="$prod->listings_count"
                            />
                        @endforeach
                    </div>
                </section>
            @endforeach

            <!-- Enhanced Verified Neighbourhood Shops + Trust Highlights (Lazy-Revealed) -->
            <section x-data="{ visible: false }"
                     x-init="const io = new IntersectionObserver((e) => { if (e[0].isIntersecting) { setTimeout(() => visible = true, 160); io.disconnect(); } }, { rootMargin: '120px' }); io.observe($el);"
                     class="bg-white shadow-[0_1px_1px_0_rgba(0,0,0,0.08)] rounded-[4px] overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-fk-border flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-[#F8FAFF] to-white">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-fk-ink">Verified Neighbourhood Shops</h2>
                            <span class="px-2 py-0.5 rounded-full bg-in-stock-container text-on-in-stock-container text-[10px] font-bold uppercase">Live Stock</span>
                        </div>
                        <p class="text-xs text-fk-muted mt-0.5">Trusted local stores around you — check shelf prices &amp; pick up today</p>
                    </div>
                    <a href="{{ route('web.search', ['q' => 'Amul']) }}"
                       class="px-3.5 py-1.5 rounded-full bg-[#F0F5FF] text-fk-blue text-xs font-bold hover:bg-fk-blue hover:text-white transition shrink-0">
                        View All on Map →
                    </a>
                </div>

                <div x-show="!visible" aria-busy="true" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4 animate-pulse">
                    @for ($s = 0; $s < 3; $s++)
                        <div class="rounded-xl border border-fk-border/60 p-4 space-y-3 bg-white">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-lg bg-slate-200"></div>
                                <div class="flex-1 space-y-1.5">
                                    <div class="h-3.5 w-2/3 rounded bg-slate-200"></div>
                                    <div class="h-3 w-1/3 rounded bg-slate-100"></div>
                                </div>
                            </div>
                            <div class="h-3 w-full rounded bg-slate-100"></div>
                            <div class="h-3 w-1/2 rounded bg-slate-200"></div>
                        </div>
                    @endfor
                </div>

                <div x-show="visible" style="display: none;" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                    @foreach ($shops as $shop)
                        <a href="{{ route('web.shop', $shop) }}"
                           class="group rounded-xl border border-fk-border/80 bg-white p-4 flex flex-col justify-between gap-3 hover:border-fk-blue/60 hover:shadow-[0_6px_18px_rgba(40,116,240,0.08)] transition">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-10 h-10 rounded-lg bg-[#F0F5FF] text-fk-blue flex items-center justify-center shrink-0 group-hover:bg-fk-blue group-hover:text-white transition">
                                            <i data-lucide="store" class="w-5 h-5"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-bold text-fk-ink group-hover:text-fk-blue truncate flex items-center gap-1">
                                                <span class="truncate">{{ $shop->name }}</span>
                                                <i data-lucide="badge-check" class="w-3.5 h-3.5 text-fk-blue shrink-0"></i>
                                            </h3>
                                            <div class="text-[11px] text-fk-muted flex items-center gap-1 mt-0.5">
                                                <i data-lucide="clock" class="w-3 h-3 shrink-0"></i>
                                                <span>{{ substr((string) ($shop->opening_time ?? '09:00'), 0, 5) }} – {{ substr((string) ($shop->closing_time ?? '21:00'), 0, 5) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                                        {{ $shop->is_open_now ? 'Open Now' : 'Closed' }}
                                    </span>
                                </div>

                                <p class="text-xs text-fk-muted flex items-start gap-1.5 line-clamp-2">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-fk-muted shrink-0 mt-0.5"></i>
                                    <span>{{ $shop->address }}, {{ $shop->city }}</span>
                                </p>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-2.5 border-t border-fk-border/60">
                                <span class="text-fk-muted inline-flex items-center gap-1">
                                    <i data-lucide="phone" class="w-3 h-3"></i>
                                    <span>{{ $shop->phone ?: 'Verified Store' }}</span>
                                </span>
                                <span class="font-bold text-fk-blue group-hover:translate-x-0.5 transition">{{ $shop->listings_count }} items →</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Pre-Footer Local Shopping Value Strip -->
                <div class="bg-[#F8FAFC] border-t border-fk-border px-4 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-blue-100 text-fk-blue flex items-center justify-center shrink-0">
                            <i data-lucide="tags" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-fk-ink">Compare Local Prices</div>
                            <div class="text-[11px] text-fk-muted">Find the lowest price across nearby shops</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-emerald-100 text-fk-green flex items-center justify-center shrink-0">
                            <i data-lucide="package-check" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-fk-ink">Live Shelf Availability</div>
                            <div class="text-[11px] text-fk-muted">Know what is in stock before you step out</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <i data-lucide="navigation" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-fk-ink">Instant Store Directions</div>
                            <div class="text-[11px] text-fk-muted">Built-in route map to every verified shop</div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </main>
@endsection
