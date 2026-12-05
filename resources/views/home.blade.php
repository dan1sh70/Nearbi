@extends('layouts.web')

@section('title', 'Nearbi — Find Anything. Compare Everything. Shop Locally.')

@section('content')
    <main class="flex-1 w-full pb-12">

        <!-- Amazon / Flipkart Inspired Hero Banner + Overlapping 4-Column Feature Cards -->
        <section class="bg-gradient-to-b from-[#004AC6] via-[#2563EB] to-[#F1F3F6] pt-8 pb-6">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6">
                <!-- Hero Banner -->
                <div class="rounded-2xl bg-gradient-to-r from-[#0F172A] via-[#1E293B] to-[#004AC6] text-white p-6 sm:p-10 shadow-lg grid grid-cols-1 lg:grid-cols-12 gap-6 items-center mb-6">
                    <div class="lg:col-span-8 space-y-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-bold uppercase tracking-wide">
                            ⚡ Hyperlocal Live Inventory
                        </span>
                        <h1 class="font-display text-2xl sm:text-4xl font-bold leading-tight">
                            Find Anything. Compare Everything. Shop Locally.
                        </h1>
                        <p class="text-sm sm:text-base text-slate-200 max-w-2xl">
                            Compare live prices across verified neighbourhood stores around you, check real-time stock, and get instant walking directions.
                        </p>
                        <div class="pt-2 flex flex-wrap gap-3">
                            <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}"
                               class="px-5 py-2.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 text-sm font-bold transition">
                                Explore Nearby Deals →
                            </a>
                            <a href="{{ route('web.search', ['q' => 'Paracetamol']) }}"
                               class="px-5 py-2.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-sm font-semibold border border-white/20 transition">
                                Search Pharmacy &amp; Essentials
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-4 hidden lg:grid grid-cols-2 gap-3 text-xs">
                        <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/15">
                            <div class="text-2xl font-bold text-amber-300">{{ $shops->count() }}+</div>
                            <div class="text-slate-200 mt-1">Verified Local Shops</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/15">
                            <div class="text-2xl font-bold text-emerald-300">Live</div>
                            <div class="text-slate-200 mt-1">Shelf Stock &amp; Hours</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/15">
                            <div class="text-2xl font-bold text-white">5 km</div>
                            <div class="text-slate-200 mt-1">Default Radius</div>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-xl p-4 border border-white/15">
                            <div class="text-2xl font-bold text-rose-300">Best ₹</div>
                            <div class="text-slate-200 mt-1">Instant Price Compare</div>
                        </div>
                    </div>
                </div>

                <!-- 4-Column Amazon-Style Category Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($categories->take(4) as $cat)
                        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-3 hover:shadow-md transition">
                            <div>
                                <h2 class="font-title text-base font-bold text-slate-900">{{ $cat->name }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Available at shops near you</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                @foreach ($cat->children->take(4) as $child)
                                    <a href="{{ route('web.search', ['q' => Str::before($child->name, ' '), 'category_id' => $child->id]) }}"
                                       class="p-2.5 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-light-primary font-medium truncate border border-slate-100">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                            <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                               class="text-xs font-semibold text-light-primary hover:underline">
                                Shop {{ Str::before($cat->name, ' &') }} →
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 space-y-8 mt-4">

            <!-- Flipkart / Amazon Style "Today's Top Local Deals" Strip -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between gap-4 mb-5 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-3">
                        <h2 class="font-headline text-xl font-bold text-slate-900">Today's Top Local Deals</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-deal-container text-on-deal-container text-xs font-bold">Live Discounts</span>
                    </div>
                    <a href="{{ route('web.search', ['q' => 'Amul', 'sort' => 'price']) }}" class="text-xs font-semibold text-light-primary hover:underline">
                        View all deals →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @forelse ($deals as $deal)
                        <a href="{{ route('web.product', $deal->product) }}"
                           class="group rounded-xl border border-slate-200 hover:border-light-primary p-4 flex flex-col justify-between gap-3 transition bg-white">
                            <div>
                                <div class="aspect-[4/3] rounded-lg bg-slate-50 overflow-hidden relative flex items-center justify-center mb-3">
                                    @if ($deal->product?->images[0] ?? null)
                                        <img src="{{ $deal->product->images[0] }}" alt="{{ $deal->product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                    @else
                                        <i data-lucide="package" class="w-10 h-10 text-slate-400"></i>
                                    @endif
                                    @if ($deal->discount_label)
                                        <span class="absolute top-2 left-2 px-2.5 py-0.5 rounded bg-deal text-white text-[11px] font-bold">
                                            {{ $deal->discount_label }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 font-medium">{{ $deal->product?->brand?->name ?? 'Local' }}</div>
                                <h3 class="font-title text-sm font-semibold text-slate-900 group-hover:text-light-primary line-clamp-2">
                                    {{ $deal->product?->name }} {{ $deal->product?->unit ? "({$deal->product->unit})" : '' }}
                                </h3>
                                <div class="text-xs text-slate-500 mt-1 truncate">{{ $deal->shop?->name }}</div>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-baseline justify-between tabular-nums">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-lg font-extrabold text-slate-900">₹{{ number_format($deal->discounted_price, 0) }}</span>
                                    @if ($deal->discounted_price < $deal->price)
                                        <span class="text-xs text-slate-400 line-through">₹{{ number_format($deal->price, 0) }}</span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-semibold text-in-stock">In stock</span>
                            </div>
                        </a>
                    @empty
                        <div class="col-span-4 text-center py-6 text-sm text-slate-500">No deals available yet.</div>
                    @endforelse
                </div>
            </section>

            <!-- Amazon / Flipkart Style Popular Products Grid -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between gap-4 mb-5 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="font-headline text-xl font-bold text-slate-900">Popular Products Near You</h2>
                        <p class="text-xs text-slate-500">Compare prices across multiple neighbourhood shops</p>
                    </div>
                    <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}" class="text-xs font-semibold text-light-primary hover:underline">
                        Open Shop Map →
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach ($products as $prod)
                        <div class="rounded-xl border border-slate-200 hover:border-light-primary p-4 flex flex-col justify-between gap-3 transition bg-white">
                            <a href="{{ route('web.product', $prod) }}" class="block">
                                <div class="aspect-square rounded-lg bg-slate-50 overflow-hidden flex items-center justify-center mb-3">
                                    @if ($prod->images[0] ?? null)
                                        <img src="{{ $prod->images[0] }}" alt="{{ $prod->name }}" class="w-full h-full object-cover">
                                    @else
                                        <i data-lucide="shopping-bag" class="w-10 h-10 text-slate-400"></i>
                                    @endif
                                </div>
                                <div class="text-[11px] text-light-primary font-semibold">{{ $prod->brand?->name ?? $prod->category?->name }}</div>
                                <h3 class="font-title text-sm font-semibold text-slate-900 line-clamp-2 mt-0.5">
                                    {{ $prod->name }} {{ $prod->unit ? "({$prod->unit})" : '' }}
                                </h3>
                            </a>
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div class="tabular-nums">
                                    <div class="text-base font-extrabold text-slate-900">₹{{ number_format((float) $prod->listings_min_discounted_price, 0) }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $prod->listings_count }} {{ Str::plural('shop', $prod->listings_count) }}</div>
                                </div>
                                <a href="{{ route('web.product', $prod) }}"
                                   class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-bold">
                                    Compare
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Verified Neighbourhood Shops Strip -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between gap-4 mb-5 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="font-headline text-xl font-bold text-slate-900">Verified Neighbourhood Stores</h2>
                        <p class="text-xs text-slate-500">Browse live shelf stock directly from local stores</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($shops as $shop)
                        <a href="{{ route('web.shop', $shop) }}"
                           class="p-4 rounded-xl border border-slate-200 hover:border-light-primary bg-slate-50/50 hover:bg-white flex flex-col justify-between gap-3 transition">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-title text-base font-bold text-slate-900">{{ $shop->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                                        {{ $shop->is_open_now ? 'Open now' : 'Closed' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">{{ $shop->address }}, {{ $shop->city }}</p>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-200/60">
                                <span class="text-slate-600 font-medium">{{ $shop->phone }}</span>
                                <span class="font-bold text-light-primary">{{ $shop->listings_count }} items stocked →</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </main>
@endsection
