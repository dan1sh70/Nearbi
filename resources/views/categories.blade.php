@extends('layouts.web')

@section('title', 'Shop by Department — All Categories | Nearbi')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 w-full bg-[#EAEDED] py-4 px-3 sm:px-6 lg:px-10 pb-20 lg:pb-10"
          x-data="{
              query: '',
              selectedId: null,
              matches(id, name, childrenNames) {
                  if (this.selectedId !== null && this.selectedId !== id) return false;
                  const q = this.query.trim().toLowerCase();
                  if (!q) return true;
                  return name.toLowerCase().includes(q) || childrenNames.toLowerCase().includes(q);
              }
          }">
        <div class="max-w-[1440px] mx-auto space-y-4">

            <!-- Amazon-style Top Department Header Bar -->
            <div class="bg-white border border-[#D5D9D9] rounded-[4px] p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-xs">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#2874F0]">Shop by Department</div>
                    <h1 class="text-lg sm:text-2xl font-bold text-[#0F1111] flex items-center gap-2 mt-0.5">
                        <span>All Categories</span>
                        <span class="text-xs font-medium text-[#565959]">({{ $categories->count() }} departments near {{ $loc['label'] ?? 'you' }})</span>
                    </h1>
                </div>

                <div class="relative w-full md:w-80">
                    <i data-lucide="search" class="w-4 h-4 text-[#565959] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" x-model="query" placeholder="Search departments or subcategories..."
                           class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm border border-[#888C8C] rounded-[4px] bg-white focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0] focus:outline-none">
                </div>
            </div>

            <!-- Mobile / Tablet Horizontal Department Pills -->
            <div class="lg:hidden flex items-center gap-2 overflow-x-auto pb-1">
                <button type="button" @click="selectedId = null"
                        :class="selectedId === null ? 'bg-[#232F3E] text-white border-[#232F3E]' : 'bg-white text-[#0F1111] border-[#D5D9D9]'"
                        class="shrink-0 px-3 py-1.5 rounded-full border text-xs font-semibold transition">
                    All Departments
                </button>
                @foreach ($categories as $cat)
                    <button type="button" @click="selectedId = (selectedId === {{ $cat->id }} ? null : {{ $cat->id }})"
                            :class="selectedId === {{ $cat->id }} ? 'bg-[#232F3E] text-white border-[#232F3E]' : 'bg-white text-[#0F1111] border-[#D5D9D9]'"
                            class="shrink-0 px-3 py-1.5 rounded-full border text-xs font-semibold transition">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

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

            <div class="flex flex-col lg:flex-row gap-4 items-start">
                <!-- Amazon-style Left Department Directory Sidebar (Desktop) -->
                <aside class="hidden lg:block w-64 shrink-0 bg-white border border-[#D5D9D9] rounded-[4px] overflow-hidden sticky top-20">
                    <div class="px-4 py-3 bg-[#232F3E] text-white text-xs font-bold uppercase tracking-wider">
                        Departments
                    </div>
                    <nav class="divide-y divide-[#EAEDED] text-xs">
                        <button type="button" @click="selectedId = null"
                                :class="selectedId === null ? 'bg-[#F0F5FF] text-[#2874F0] font-bold' : 'text-[#0F1111] hover:bg-[#F7F8FA]'"
                                class="w-full text-left px-4 py-2.5 flex items-center justify-between transition">
                            <span>All Departments</span>
                            <span class="text-[11px] text-[#565959]">{{ $categories->count() }}</span>
                        </button>
                        @foreach ($categories as $cat)
                            <button type="button" @click="selectedId = (selectedId === {{ $cat->id }} ? null : {{ $cat->id }})"
                                    :class="selectedId === {{ $cat->id }} ? 'bg-[#F0F5FF] text-[#2874F0] font-bold' : 'text-[#0F1111] hover:bg-[#F7F8FA]'"
                                    class="w-full text-left px-4 py-2.5 flex items-center justify-between gap-2 transition">
                                <span class="truncate">{{ $cat->name }}</span>
                                <span class="text-[11px] text-[#565959] shrink-0">{{ $cat->products_count }}</span>
                            </button>
                        @endforeach
                    </nav>
                </aside>

                <!-- Amazon-style Quad-Card Department Grid -->
                <div class="flex-1 min-w-0 w-full">
                    @if ($categories->isEmpty())
                        <div class="bg-white border border-[#D5D9D9] rounded-[4px] p-10 text-center text-sm text-[#565959]">
                            No categories are available right now.
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach ($categories as $cat)
                                @php
                                    $childNames = $cat->children->pluck('name')->implode(' ');
                                    $icon = $iconMap[$cat->slug] ?? 'tag';
                                    $previewProducts = $cat->preview_products ?? collect();
                                @endphp
                                <section x-show="matches({{ $cat->id }}, @js($cat->name), @js($childNames))"
                                         class="bg-white border border-[#D5D9D9] rounded-[4px] p-4 sm:p-5 flex flex-col justify-between hover:shadow-md transition">
                                    <div>
                                        <!-- Card Header -->
                                        <div class="flex items-start justify-between gap-2 mb-3">
                                            <h2 class="text-base sm:text-lg font-bold text-[#0F1111] leading-snug">
                                                {{ $cat->name }}
                                            </h2>
                                            <span class="shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded bg-[#F7F8FA] border border-[#D5D9D9] text-[#565959]">
                                                {{ $cat->products_count }} {{ Str::plural('item', $cat->products_count) }}
                                            </span>
                                        </div>

                                        <!-- Amazon 2x2 Quad Grid -->
                                        @if ($cat->children->isNotEmpty())
                                            <div class="grid grid-cols-2 gap-2.5">
                                                @foreach ($cat->children->take(4) as $child)
                                                    <a href="{{ route('web.search', ['q' => Str::before($child->name, ' '), 'category_id' => $child->id]) }}"
                                                       class="group block">
                                                        <div class="aspect-[4/3] rounded-[2px] bg-[#F7F8FA] border border-[#EAEDED] overflow-hidden flex items-center justify-center p-2">
                                                            @if ($child->image)
                                                                <img src="{{ $child->image }}" alt="{{ $child->name }}" class="w-full h-full object-contain group-hover:scale-105 transition">
                                                            @else
                                                                <i data-lucide="{{ $icon }}" class="w-7 h-7 text-[#2874F0]/80 group-hover:scale-110 transition"></i>
                                                            @endif
                                                        </div>
                                                        <div class="mt-1 text-xs font-medium text-[#0F1111] group-hover:text-[#C7511F] truncate">
                                                            {{ $child->name }}
                                                        </div>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @elseif ($previewProducts->isNotEmpty())
                                            <div class="grid grid-cols-2 gap-2.5">
                                                @foreach ($previewProducts->take(4) as $prod)
                                                    @php
                                                        $thumb = is_array($prod->images) ? ($prod->images[0] ?? null) : null;
                                                    @endphp
                                                    <a href="{{ route('web.product', $prod) }}" class="group block">
                                                        <div class="aspect-[4/3] rounded-[2px] bg-[#F7F8FA] border border-[#EAEDED] overflow-hidden flex items-center justify-center p-2">
                                                            @if ($thumb)
                                                                <img src="{{ $thumb }}" alt="{{ $prod->name }}" class="w-full h-full object-contain group-hover:scale-105 transition">
                                                            @else
                                                                <i data-lucide="{{ $icon }}" class="w-7 h-7 text-[#2874F0]/80"></i>
                                                            @endif
                                                        </div>
                                                        <div class="mt-1 text-xs font-medium text-[#0F1111] group-hover:text-[#C7511F] truncate">
                                                            {{ $prod->name }}
                                                        </div>
                                                        @if ($prod->listings_min_discounted_price)
                                                            <div class="text-[11px] font-bold text-[#0F1111]">
                                                                From ₹{{ number_format((float) $prod->listings_min_discounted_price, 0) }}
                                                            </div>
                                                        @endif
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                                               class="block aspect-[16/9] rounded-[2px] bg-[#F7F8FA] border border-[#EAEDED] flex flex-col items-center justify-center gap-2 text-[#2874F0] hover:bg-[#F0F5FF] transition">
                                                @if ($cat->image)
                                                    <img src="{{ $cat->image }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <i data-lucide="{{ $icon }}" class="w-10 h-10"></i>
                                                    <span class="text-xs font-semibold text-[#565959]">Explore {{ $cat->name }}</span>
                                                @endif
                                            </a>
                                        @endif

                                        <!-- Extra Subcategory Links if > 4 -->
                                        @if ($cat->children->count() > 4)
                                            <div class="mt-3 pt-2.5 border-t border-[#EAEDED] flex flex-wrap gap-1.5">
                                                @foreach ($cat->children->slice(4) as $extra)
                                                    <a href="{{ route('web.search', ['q' => Str::before($extra->name, ' '), 'category_id' => $extra->id]) }}"
                                                       class="text-[11px] text-[#007185] hover:text-[#C7511F] hover:underline">
                                                        {{ $extra->name }}@if (!$loop->last) · @endif
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Amazon-style Bottom Link -->
                                    <div class="mt-4 pt-2 border-t border-[#EAEDED]">
                                        <a href="{{ route('web.search', ['q' => Str::before($cat->name, ' '), 'category_id' => $cat->id]) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-[#007185] hover:text-[#C7511F] hover:underline">
                                            <span>See more in {{ $cat->name }}</span>
                                            <span>→</span>
                                        </a>
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>
@endsection
