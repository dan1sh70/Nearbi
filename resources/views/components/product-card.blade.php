@props([
    'product',
    'price' => null,
    'mrp' => null,
    'discountLabel' => null,
    'shopName' => null,
    'shopCount' => null,
])

<a href="{{ route('web.product', $product) }}"
   class="group rounded-xl bg-white border border-slate-200/80 shadow-[0_1px_4px_rgba(0,0,0,0.05)] hover:shadow-[0_6px_18px_rgba(0,0,0,0.09)] hover:border-slate-300 transition flex flex-col overflow-hidden h-full text-left">
    <!-- Clean Studio Image Stage -->
    <div class="relative aspect-[4/3] bg-white overflow-hidden flex items-center justify-center p-2.5 sm:p-3">
        @if ($product->images[0] ?? null)
            <img src="{{ $product->images[0] }}" alt="{{ $product->name }}"
                 class="w-full h-full object-cover rounded-lg group-hover:scale-105 transition duration-300">
        @else
            <div class="w-full h-full rounded-lg bg-slate-50 flex items-center justify-center">
                <i data-lucide="package" class="w-10 h-10 text-slate-300"></i>
            </div>
        @endif

        @if ($discountLabel)
            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-[#5B8DEF] text-white text-[11px] font-semibold shadow-sm">
                {{ $discountLabel }}
            </span>
        @elseif ($shopCount && $shopCount >= 2)
            <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-[#6C47FF] text-white text-[11px] font-semibold shadow-sm">
                Best Seller
            </span>
        @endif
    </div>

    <!-- Card Details -->
    <div class="px-3 sm:px-3.5 pb-3.5 pt-1 flex flex-col gap-1.5 flex-1">
        <!-- Brand / Unit / Store Dots Row -->
        <div class="flex items-center gap-1.5 text-[11px] text-slate-500 min-w-0">
            <span class="inline-flex items-center -space-x-1 shrink-0" aria-hidden="true">
                <span class="w-3 h-3 rounded-full bg-slate-200 border border-white"></span>
                <span class="w-3 h-3 rounded-full bg-blue-200 border border-white"></span>
                <span class="w-3 h-3 rounded-full bg-indigo-200 border border-white"></span>
            </span>
            <span class="truncate">
                {{ $product->brand?->name ?? $product->category?->name ?? 'Nearbi' }}@if ($product->unit) · {{ $product->unit }}@endif
            </span>
        </div>

        <!-- Product Title -->
        <h3 class="text-[13px] sm:text-sm font-bold text-slate-900 group-hover:text-fk-blue leading-snug line-clamp-1">
            {{ $product->name }}
        </h3>

        <!-- Bottom Price + Shop Info Row -->
        <div class="flex items-center justify-between gap-2 pt-0.5 mt-auto text-xs">
            <div class="tabular-nums truncate">
                <span class="text-slate-500">From:</span>
                <span class="font-bold text-[#5B47E0]">₹{{ number_format((float) $price, 0) }}</span>
                @if ($mrp && $mrp > $price)
                    <span class="text-[11px] text-slate-400 line-through ml-1">₹{{ number_format((float) $mrp, 0) }}</span>
                @endif
            </div>

            @if ($shopCount)
                <span class="text-[11px] text-slate-500 shrink-0">{{ $shopCount }} {{ Str::plural('shop', $shopCount) }}</span>
            @elseif ($shopName)
                <span class="text-[11px] text-slate-500 truncate max-w-[95px]">{{ $shopName }}</span>
            @endif
        </div>
    </div>
</a>
