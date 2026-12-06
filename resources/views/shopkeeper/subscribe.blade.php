@extends('layouts.shopkeeper')

@section('title', 'Subscribe & Competitor Price Compare — Nearbi Seller Hub')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <!-- Header -->
        <div class="bg-white border border-[#E0E0E0] rounded-[4px] px-5 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-[#212121] flex items-center gap-2">
                    <i data-lucide="line-chart" class="w-5 h-5 text-[#2874F0]"></i>
                    <span>Price Intelligence &amp; Competitor Compare</span>
                </h1>
                <p class="text-xs text-[#878787] mt-0.5">
                    Compare your product prices against {{ $otherShopsCount }} verified shops on Nearbi and adjust prices in one click.
                </p>
            </div>
            @if ($isSubscribed)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-[#388E3C] text-xs font-bold">
                    <i data-lucide="badge-check" class="w-4 h-4"></i>
                    <span>Active · {{ ucfirst($shop->price_compare_plan ?? 'monthly') }} Plan</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                    <span>Subscription Required</span>
                </span>
            @endif
        </div>

        @if (! $shop)
            <div class="p-4 rounded-[4px] bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Please create your shop profile from the Overview page before subscribing.
            </div>
        @elseif (! $isSubscribed)
            <!-- Subscription Plans -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Monthly Plan -->
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded bg-[#F0F5FF] text-[#2874F0] text-[11px] font-bold uppercase tracking-wide">Monthly Plan</span>
                        </div>
                        <div class="flex items-baseline gap-1">
                            <span class="text-3xl font-extrabold text-[#212121]">₹199</span>
                            <span class="text-xs text-[#878787]">/ month</span>
                        </div>
                        <p class="text-xs text-[#878787]">
                            Unlock live competitor pricing across your entire catalogue so you never overprice or lose local buyers.
                        </p>
                        <ul class="space-y-2 text-xs text-[#212121] pt-2">
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>See exact prices of other verified shops for your products</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>Distance-aware comparison &amp; lowest/average market price</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>One-click inline price update from the comparison table</span>
                            </li>
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('shopkeeper.subscribe.activate') }}">
                        @csrf
                        <input type="hidden" name="plan" value="monthly">
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-[4px] bg-[#2874F0] hover:bg-[#1E5BC6] text-white text-xs font-bold uppercase tracking-wide transition">
                            Subscribe Monthly (₹199/mo)
                        </button>
                    </form>
                </div>

                <!-- Yearly Plan -->
                <div class="bg-white border-2 border-[#FB641B] rounded-[4px] p-6 flex flex-col justify-between space-y-5 relative">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded bg-[#FFF3EB] text-[#FB641B] text-[11px] font-bold uppercase tracking-wide">Yearly Plan</span>
                            <span class="px-2 py-0.5 rounded bg-[#388E3C] text-white text-[10px] font-bold">SAVE 16%</span>
                        </div>
                        <div class="flex items-baseline gap-1">
                            <span class="text-3xl font-extrabold text-[#212121]">₹1,999</span>
                            <span class="text-xs text-[#878787]">/ year</span>
                        </div>
                        <p class="text-xs text-[#878787]">
                            Best value for active sellers who track local market pricing year-round.
                        </p>
                        <ul class="space-y-2 text-xs text-[#212121] pt-2">
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>Everything in Monthly, billed annually</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>Instant alerts for products where your price is higher</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#388E3C] shrink-0"></i>
                                <span>Cancel anytime from your Seller Hub</span>
                            </li>
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('shopkeeper.subscribe.activate') }}">
                        @csrf
                        <input type="hidden" name="plan" value="yearly">
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-[4px] bg-[#FB641B] hover:opacity-95 text-white text-xs font-bold uppercase tracking-wide transition">
                            Subscribe Yearly (₹1,999/yr)
                        </button>
                    </form>
                </div>
            </div>
        @else
            <!-- Active Subscription Bar -->
            <div class="bg-[#F0F5FF] border border-[#2874F0]/25 rounded-[4px] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-[#212121]">
                    <span class="font-bold text-[#2874F0]">{{ ucfirst($shop->price_compare_plan ?? 'monthly') }} Subscription Active</span>
                    @if ($shop->price_compare_expires_at)
                        <span class="text-[#878787]">· Valid until {{ $shop->price_compare_expires_at->format('d M Y') }}</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('shopkeeper.subscribe.cancel') }}"
                      x-data="{ cancelling: false }"
                      @submit.prevent="
                          if (cancelling) return;
                          const ok = await $store.confirm.ask({ title: 'Cancel subscription?', message: 'You will lose access to competitor prices until you resubscribe.', confirmLabel: 'Cancel Subscription', cancelLabel: 'Keep Plan', tone: 'danger' });
                          if (!ok) return;
                          cancelling = true;
                          const res = await window.http.post($el.action);
                          cancelling = false;
                          if (!res.ok) { $store.toast.error(res.message); return; }
                          $store.toast.success(res.message);
                          setTimeout(() => window.location.reload(), 600);
                      ">
                    @csrf
                    <button type="submit" :disabled="cancelling"
                            class="px-3 py-1.5 rounded-[4px] border border-[#E0E0E0] bg-white hover:bg-red-50 text-xs font-semibold text-red-600 transition disabled:opacity-50">
                        Cancel Subscription
                    </button>
                </form>
            </div>

            <!-- KPI Summary -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase text-[#878787]">Your Listed Products</div>
                    <div class="text-2xl font-bold text-[#212121] mt-1">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase text-[#878787]">Sold by Other Shops</div>
                    <div class="text-2xl font-bold text-[#2874F0] mt-1">{{ $stats['with_competitors'] }}</div>
                </div>
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase text-[#878787]">You Are Lowest</div>
                    <div class="text-2xl font-bold text-[#388E3C] mt-1">{{ $stats['lowest'] }}</div>
                </div>
                <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                    <div class="text-[11px] font-semibold uppercase text-[#878787]">Priced Higher</div>
                    <div class="text-2xl font-bold text-[#FB641B] mt-1">{{ $stats['higher'] }}</div>
                </div>
            </div>

            <!-- Search & Filter Bar -->
            <form method="GET" action="{{ route('shopkeeper.subscribe') }}"
                  class="bg-white border border-[#E0E0E0] rounded-[4px] p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[220px]">
                    <input type="text" name="q" value="{{ $search }}"
                           placeholder="Search your product or brand..."
                           class="w-full sm:w-72 px-3 py-2 text-xs border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0]">
                    <select name="filter" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs border border-[#E0E0E0] rounded-[4px] bg-white">
                        <option value="all" @selected($filter === 'all')>All Products</option>
                        <option value="higher" @selected($filter === 'higher')>Priced Higher Than Market</option>
                        <option value="lower" @selected($filter === 'lower')>Lowest Price in Market</option>
                        <option value="matched" @selected($filter === 'matched')>Matched Lowest Price</option>
                    </select>
                    <button type="submit"
                            class="px-4 py-2 rounded-[4px] bg-[#2874F0] text-white text-xs font-bold hover:bg-[#1E5BC6] transition">
                        Filter
                    </button>
                </div>
            </form>

            <!-- Comparison Table -->
            <div class="bg-white border border-[#E0E0E0] rounded-[4px] overflow-hidden">
                @if ($comparisons->isEmpty())
                    <div class="p-8 text-center text-sm text-[#878787]">
                        No matching products found. Add products to your store in <a href="{{ route('shopkeeper.listings') }}" class="text-[#2874F0] font-semibold hover:underline">Products</a> to compare prices with other shops.
                    </div>
                @else
                    <div class="divide-y divide-[#E0E0E0]">
                        @foreach ($comparisons as $row)
                            @php
                                $listing = $row['listing'];
                                $product = $row['product'];
                                $competitors = $row['competitors'];
                            @endphp
                            <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                <!-- Product & Your Price -->
                                <div class="lg:col-span-4 space-y-2">
                                    <div class="font-bold text-sm text-[#212121]">{{ $product?->name }}</div>
                                    <div class="text-xs text-[#878787]">
                                        {{ $product?->brand?->name ? $product->brand->name . ' · ' : '' }}{{ $product?->unit ?? '' }}
                                        @if ($product?->category?->name)
                                            · {{ $product->category->name }}
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 pt-1">
                                        <span class="text-xs text-[#878787]">Your Price:</span>
                                        <span class="text-base font-extrabold text-[#212121]">₹{{ number_format($row['your_price'], 2) }}</span>
                                        @if ($row['position'] === 'higher')
                                            <span class="px-2 py-0.5 rounded bg-orange-50 border border-orange-200 text-[#FB641B] text-[10px] font-bold">
                                                +₹{{ number_format($row['diff_vs_min'], 2) }} higher
                                            </span>
                                        @elseif ($row['position'] === 'lowest')
                                            <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[#388E3C] text-[10px] font-bold">
                                                Lowest by ₹{{ number_format(abs($row['diff_vs_min']), 2) }}
                                            </span>
                                        @elseif ($row['position'] === 'matched')
                                            <span class="px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-[#2874F0] text-[10px] font-bold">
                                                Matched Lowest
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-[#F1F3F6] text-[#878787] text-[10px] font-semibold">
                                                No competitor listing
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Quick Inline Price Update (AJAX) -->
                                    <form method="POST" action="{{ route('shopkeeper.listings.store') }}"
                                          x-data="ajaxForm()"
                                          @submit.prevent="submit($event)"
                                          class="flex items-center gap-2 pt-1">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $listing->product_id }}">
                                        <input type="hidden" name="discount_type" value="none">
                                        <input type="hidden" name="discount_value" value="0">
                                        <input type="hidden" name="stock_quantity" value="{{ $listing->stock_quantity }}">
                                        <input type="number" step="0.01" min="0.01" name="price"
                                               value="{{ $row['min_price'] ?? $listing->price }}"
                                               class="w-28 px-2.5 py-1 text-xs font-bold border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0]">
                                        <button type="submit" :disabled="submitting"
                                                class="px-3 py-1 rounded-[4px] bg-[#2874F0] hover:bg-[#1E5BC6] text-white text-[11px] font-bold transition disabled:opacity-60">
                                            <span x-text="submitting ? 'Saving...' : 'Update Price'"></span>
                                        </button>
                                    </form>
                                </div>

                                <!-- Market Summary -->
                                <div class="lg:col-span-3 bg-[#F7F8FA] border border-[#E0E0E0] rounded-[4px] p-3 space-y-1 text-xs">
                                    <div class="font-bold text-[#212121] mb-1">Market Summary</div>
                                    @if ($competitors->isEmpty())
                                        <div class="text-[#878787]">No other verified shops currently list this item.</div>
                                    @else
                                        <div class="flex justify-between">
                                            <span class="text-[#878787]">Lowest Price:</span>
                                            <span class="font-bold text-[#388E3C]">₹{{ number_format($row['min_price'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-[#878787]">Average Price:</span>
                                            <span class="font-semibold text-[#212121]">₹{{ number_format($row['avg_price'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-[#878787]">Highest Price:</span>
                                            <span class="font-semibold text-[#212121]">₹{{ number_format($row['max_price'], 2) }}</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Other Shops' Prices -->
                                <div class="lg:col-span-5 space-y-1.5">
                                    <div class="text-xs font-bold text-[#212121]">Other Shops ({{ $competitors->count() }})</div>
                                    @if ($competitors->isEmpty())
                                        <div class="text-xs text-[#878787]">—</div>
                                    @else
                                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                                            @foreach ($competitors as $comp)
                                                <div class="flex items-center justify-between px-3 py-1.5 rounded-[4px] border border-[#E0E0E0] bg-white text-xs">
                                                    <div class="min-w-0">
                                                        <span class="font-semibold text-[#212121]">{{ $comp['shop_name'] }}</span>
                                                        @if ($comp['city'] || $comp['distance_km'] !== null)
                                                            <span class="text-[11px] text-[#878787] ml-1">
                                                                ({{ $comp['distance_km'] !== null ? $comp['distance_km'] . ' km' : $comp['city'] }})
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <span class="text-[10px] px-1.5 py-0.5 rounded {{ $comp['stock_status'] === 'in_stock' ? 'bg-emerald-50 text-[#388E3C]' : 'bg-slate-100 text-slate-500' }}">
                                                            {{ $comp['stock_status'] === 'in_stock' ? 'In Stock' : 'Out' }}
                                                        </span>
                                                        <span class="font-bold text-[#212121]">₹{{ number_format($comp['price'], 2) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
