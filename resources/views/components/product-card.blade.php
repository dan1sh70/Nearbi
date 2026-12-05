@props([
'product',
'price' => null,
'mrp' => null,
'discountLabel' => null,
'shopName' => null,
'shopCount' => null,
])

<div class="group rounded-xl bg-white border border-fk-border/70 shadow-[0_1px_4px_rgba(0,0,0,0.04)] hover:shadow-[0_8px_20px_rgba(0,0,0,0.08)] hover:border-fk-blue/40 transition flex flex-col overflow-hidden h-full text-left">
    <a href="{{ route('web.product', $product) }}" class="flex flex-col h-full">
        <!-- Edge-to-Edge Lazy Image + Skeleton Shimmer + Top-Right Heart -->
        <div x-data="{ imgLoaded: false }"
             class="relative aspect-[4/3] bg-[#F8F5F0] overflow-hidden flex items-center justify-center">
            @if ($product->images[0] ?? null)
                <div x-show="!imgLoaded" aria-hidden="true"
                     class="absolute inset-0 bg-gradient-to-r from-slate-200 via-slate-100 to-slate-200 animate-pulse"></div>
                <img src="{{ $product->images[0] }}" alt="{{ $product->name }}"
                     loading="lazy" decoding="async"
                     x-init="imgLoaded = $el.complete && $el.naturalWidth > 0"
                     @load="imgLoaded = true"
                     @error="imgLoaded = true"
                     :class="imgLoaded ? 'opacity-100' : 'opacity-0'"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            @else
                <i data-lucide="package" class="w-10 h-10 text-slate-300"></i>
            @endif

            @if ($discountLabel)
            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full bg-fk-green text-white text-[10px] font-bold uppercase shadow-sm">
                {{ $discountLabel }}
            </span>
            @endif

            <button type="button"
                onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle('text-rose-500'); const svg = this.querySelector('svg'); if (svg) svg.classList.toggle('fill-rose-500');"
                aria-label="Save {{ $product->name }}"
                class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-white/90 backdrop-blur-sm flex items-center justify-center text-fk-ink/70 hover:text-rose-500 shadow-sm transition">
                <i data-lucide="heart" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Clean Minimal Details -->
        <div class="p-3 sm:p-3.5 flex flex-col gap-1 flex-1">
            <h3 class="text-[13px] sm:text-sm font-semibold text-fk-ink group-hover:text-fk-blue line-clamp-1">
                {{ $product->name }}{{ $product->unit ? ' · ' . $product->unit : '' }}
            </h3>

            <div class="flex items-baseline gap-2 tabular-nums">
                <span class="text-sm sm:text-[15px] font-bold text-fk-ink">
                    ₹{{ number_format((float) $price, 0) }}
                </span>
                @if ($mrp && $mrp > $price)
                <span class="text-xs text-fk-muted line-through">
                    ₹{{ number_format((float) $mrp, 0) }}
                </span>
                @endif
            </div>

            <div class="flex items-center gap-1 text-xs text-fk-muted mt-auto pt-0.5 truncate">
                <i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400 shrink-0"></i>
                <span class="font-semibold text-fk-ink">4.{{ 6 + (($product->id ?? 1) % 4) }}</span>
                @if ($shopCount)
                <span class="truncate">({{ $shopCount }} {{ Str::plural('shop', $shopCount) }})</span>
                @elseif ($shopName)
                <span class="truncate">({{ $shopName }})</span>
                @else
                <span class="truncate">({{ $product->brand?->name ?? 'Verified' }})</span>
                @endif
            </div>
        </div>
    </a>
</div>