@props([
    'product',
    'price' => null,
    'mrp' => null,
    'discountLabel' => null,
    'shopName' => null,
    'shopCount' => null,
])

<div class="group border border-fk-border rounded-[4px] bg-white hover:shadow-[0_4px_12px_rgba(0,0,0,0.08)] hover:border-fk-blue/50 transition flex flex-col justify-between overflow-hidden h-full text-left">
    <a href="{{ route('web.product', $product) }}" class="block">
        <!-- Image Stage -->
        <div class="relative aspect-[4/3] bg-[#F7F8FA] overflow-hidden flex items-center justify-center p-3">
            @if ($product->images[0] ?? null)
                <img src="{{ $product->images[0] }}" alt="{{ $product->name }}"
                     class="w-full h-full object-cover rounded-[2px] group-hover:scale-105 transition duration-300">
            @else
                <i data-lucide="package" class="w-10 h-10 text-slate-300"></i>
            @endif

            @if ($discountLabel)
                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-[2px] bg-fk-green text-white text-[10px] font-bold uppercase shadow-sm">
                    {{ $discountLabel }}
                </span>
            @endif

            @if ($shopCount)
                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-[2px] bg-white/95 border border-fk-border text-[10px] font-bold text-fk-ink shadow-sm">
                    {{ $shopCount }} {{ Str::plural('shop', $shopCount) }}
                </span>
            @endif
        </div>

        <!-- Product Meta -->
        <div class="px-3.5 pt-3 pb-2 space-y-1">
            <div class="flex items-center justify-between gap-2 text-[11px] text-fk-muted font-medium">
                <span class="truncate">{{ $product->brand?->name ?? $product->category?->name ?? 'Nearbi' }}</span>
                @if ($product->unit)
                    <span class="shrink-0 px-1.5 py-0.5 rounded-[2px] bg-slate-100 text-fk-ink text-[10px] font-semibold">{{ $product->unit }}</span>
                @endif
            </div>
            <h3 class="text-[13px] leading-[18px] font-semibold text-fk-ink group-hover:text-fk-blue line-clamp-2 min-h-[36px]">
                {{ $product->name }}
            </h3>
            @if ($shopName)
                <div class="text-[11px] text-fk-muted truncate flex items-center gap-1">
                    <i data-lucide="store" class="w-3 h-3 text-fk-blue shrink-0"></i>
                    <span class="truncate">{{ $shopName }}</span>
                </div>
            @endif
        </div>
    </a>

    <!-- Bottom Price + Compare Action -->
    <div class="px-3.5 py-2.5 border-t border-fk-border/60 bg-white flex items-center justify-between gap-2 mt-auto">
        <div class="tabular-nums leading-tight">
            <div class="text-sm font-extrabold text-fk-ink">
                ₹{{ number_format((float) $price, 0) }}
            </div>
            @if ($mrp && $mrp > $price)
                <div class="text-[11px] text-fk-muted line-through">₹{{ number_format((float) $mrp, 0) }}</div>
            @endif
        </div>
        <a href="{{ route('web.product', $product) }}"
           class="px-3 py-1 rounded-[2px] border border-fk-blue text-fk-blue hover:bg-fk-blue hover:text-white text-[11px] font-bold transition shrink-0">
            Compare
        </a>
    </div>
</div>
