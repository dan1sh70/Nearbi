@extends('layouts.web')

@section('title', 'Nearbi — Find Anything. Compare Everything. Shop Locally.')

@section('header_search')
    <div class="flex-1"></div>
@endsection

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-8 py-10 flex flex-col gap-12">

        <!-- Hero Search Section -->
        <section aria-label="Discover nearby items" class="flex flex-col items-center text-center gap-6 py-4 max-w-3xl mx-auto w-full">
            <div class="flex flex-col gap-3">
                <h1 class="font-display text-3xl sm:text-[44px] sm:leading-[52px] font-bold tracking-tight text-light-on-surface">
                    Find Anything. Compare Everything. Shop Locally.
                </h1>
                <p class="text-base text-light-on-surface-variant max-w-2xl mx-auto">
                    See which nearby shops have it in stock right now, compare local prices in ₹, and walk over in minutes.
                </p>
            </div>

            <form action="{{ route('web.search') }}" method="GET" role="search"
                  class="flex items-center w-full rounded-full bg-light-surface-container-lowest border border-light-outline-variant shadow-sm focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 pl-5 pr-2 py-2 gap-3 transition">
                <i data-lucide="search" class="w-5 h-5 text-light-on-surface-variant shrink-0"></i>
                <input type="search" name="q" required aria-label="Search for any item near you"
                       placeholder="Search butter, paracetamol, USB-C cables, noodles, or essentials…"
                       class="w-full border-0 bg-transparent py-1 text-base text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-0 focus:outline-none">
                <button type="submit"
                        class="shrink-0 whitespace-nowrap inline-flex items-center justify-center px-6 py-2.5 rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container text-sm font-semibold transition">
                    Search nearby
                </button>
            </form>

            <!-- Quick Popular Pills -->
            <div class="flex items-center justify-center gap-2 flex-wrap">
                <span class="text-xs text-light-on-surface-variant">Popular:</span>
                @foreach (['Amul Butter', 'Paracetamol', 'USB-C Cable', 'Maggi', 'Tata Tea'] as $pill)
                    <a href="{{ route('web.search', ['q' => $pill]) }}"
                       class="px-3 py-1 rounded-full bg-light-surface-container-lowest border border-light-outline-variant/80 text-xs font-semibold text-light-on-surface hover:border-light-primary hover:text-light-primary transition">
                        {{ $pill }}
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Best Local Deals Today -->
        <section aria-label="Best local deals near you" class="flex flex-col gap-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-headline text-2xl font-bold text-light-on-surface">Best local deals today</h2>
                    <p class="text-sm text-light-on-surface-variant">In-stock items with active shop discounts nearby.</p>
                </div>
                <a href="{{ route('web.search', ['q' => 'Amul Butter']) }}"
                   class="inline-flex items-center gap-1 text-sm font-semibold text-light-primary hover:underline shrink-0">
                    <span>Explore on map</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse ($deals as $deal)
                    <a href="{{ route('web.product', $deal->product) }}"
                       class="group flex flex-col rounded-lg bg-light-surface-container-lowest border border-light-outline-variant/60 overflow-hidden hover:border-light-primary transition h-full">
                        <div class="aspect-[4/3] bg-light-surface-container-low overflow-hidden relative flex items-center justify-center">
                            @if ($deal->product?->images[0] ?? null)
                                <img src="{{ $deal->product->images[0] }}" alt="{{ $deal->product->name }}" class="w-full h-full object-cover">
                            @else
                                <i data-lucide="package" class="w-12 h-12 text-light-outline"></i>
                            @endif
                            @if ($deal->discount_label)
                                <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-deal text-on-deal text-xs font-semibold">
                                    {{ $deal->discount_label }}
                                </span>
                            @endif
                        </div>
                        <div class="p-5 flex flex-col gap-2 flex-1 justify-between">
                            <div>
                                <h3 class="font-title text-base font-semibold text-light-on-surface group-hover:text-light-primary transition">
                                    {{ $deal->product?->name }} {{ $deal->product?->unit ? "({$deal->product->unit})" : '' }}
                                </h3>
                                <p class="text-xs text-light-on-surface-variant mt-0.5">{{ $deal->shop?->name }} · {{ $deal->shop?->city }}</p>
                            </div>
                            <div class="flex items-baseline justify-between pt-3 border-t border-light-surface-container tabular-nums">
                                <div class="flex items-baseline gap-2">
                                    <span class="font-title text-lg font-bold text-light-on-surface">₹{{ number_format($deal->discounted_price, 0) }}</span>
                                    @if ($deal->discounted_price < $deal->price)
                                        <span class="text-xs text-light-on-surface-variant line-through">₹{{ number_format($deal->price, 0) }}</span>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-in-stock">{{ ucfirst(str_replace('_', ' ', $deal->stock_status)) }}</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="col-span-3 p-8 text-center rounded-lg bg-light-surface-container-lowest border border-light-outline-variant text-sm text-light-on-surface-variant">
                        No active deals seeded yet. Run <code>php artisan migrate --seed</code> to populate sample stores.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Popular Neighbourhood Shops -->
        <section aria-label="Popular shops nearby" class="flex flex-col gap-6">
            <div>
                <h2 class="font-headline text-2xl font-bold text-light-on-surface">Popular neighbourhood shops</h2>
                <p class="text-sm text-light-on-surface-variant">Verified local stores with live shelf inventory.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($shops as $shop)
                    <a href="{{ route('web.shop', $shop) }}"
                       class="group p-5 rounded-lg bg-light-surface-container-lowest border border-light-outline-variant/60 hover:border-light-primary flex flex-col gap-3 justify-between transition h-full">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-title text-base font-semibold text-light-on-surface group-hover:text-light-primary transition">{{ $shop->name }}</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $shop->is_open_now ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-out-of-stock-container text-on-out-of-stock-container' }}">
                                    {{ $shop->is_open_now ? 'Open now' : 'Closed' }}
                                </span>
                            </div>
                            <p class="text-xs text-light-on-surface-variant">{{ $shop->address }}, {{ $shop->city }}</p>
                        </div>
                        <div class="flex items-center justify-between text-xs text-light-on-surface-variant tabular-nums pt-3 border-t border-light-surface-container">
                            <span>{{ $shop->phone }}</span>
                            <span class="text-light-primary font-semibold">{{ $shop->listings_count }} items stocked →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    </main>
@endsection
