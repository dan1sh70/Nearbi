@extends('layouts.shopkeeper')

@section('title', 'Shop Ads & Performance — Nearbi Seller Hub')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#212121]">Shop Ads &amp; Click Analytics</h1>
                <p class="text-xs sm:text-sm text-[#878787] mt-0.5">Promote {{ $shop ? $shop->name : 'your store' }} on the Nearbi homepage and track ad clicks &amp; store visits</p>
            </div>
            @if ($shop)
                <a href="{{ route('web.shop', $shop) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-[#E0E0E0] bg-white text-xs font-semibold text-[#2874F0] hover:bg-[#F0F5FF] transition">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>View Storefront</span>
                </a>
            @endif
        </div>

        <!-- Clicks & Visits KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <div class="bg-[#F1F3F6] border border-[#E0E0E0] rounded-2xl p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white border border-[#E0E0E0] flex items-center justify-center text-[#2874F0] shrink-0">
                    <i data-lucide="mouse-pointer-click" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="text-xs text-[#878787] font-medium">Total Ad Clicks</div>
                    <div class="text-xl sm:text-2xl font-bold text-[#212121] tabular-nums mt-0.5">{{ number_format($totalAdClicks) }}</div>
                </div>
            </div>

            <div class="bg-[#F1F3F6] border border-[#E0E0E0] rounded-2xl p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white border border-[#E0E0E0] flex items-center justify-center text-[#388E3C] shrink-0">
                    <i data-lucide="eye" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="text-xs text-[#878787] font-medium">Store Visits</div>
                    <div class="text-xl sm:text-2xl font-bold text-[#212121] tabular-nums mt-0.5">{{ number_format($storeViews) }}</div>
                </div>
            </div>

            <div class="bg-[#F1F3F6] border border-[#E0E0E0] rounded-2xl p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white border border-[#E0E0E0] flex items-center justify-center text-[#FB641B] shrink-0">
                    <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="text-xs text-[#878787] font-medium">Product Views</div>
                    <div class="text-xl sm:text-2xl font-bold text-[#212121] tabular-nums mt-0.5">{{ number_format($productViews) }}</div>
                </div>
            </div>

            <div class="bg-[#F1F3F6] border border-[#E0E0E0] rounded-2xl p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white border border-[#E0E0E0] flex items-center justify-center text-[#2874F0] shrink-0">
                    <i data-lucide="megaphone" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="text-xs text-[#878787] font-medium">Active Ads</div>
                    <div class="text-xl sm:text-2xl font-bold text-[#212121] tabular-nums mt-0.5">{{ $ads->where('is_active', true)->count() }}</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Create Ad Form (5 cols) -->
            <section class="lg:col-span-5 bg-white border border-[#E0E0E0] rounded-2xl p-5 sm:p-6">
                <h2 class="text-base font-bold text-[#212121] mb-1">Create a Store Ad</h2>
                <p class="text-xs text-[#878787] mb-4">Your ad will appear beside product rows on the Nearbi homepage.</p>

                <form method="POST" action="{{ route('shopkeeper.ads.store') }}" class="space-y-3.5 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Ad Headline *</label>
                        <input type="text" name="title" required placeholder="e.g. Weekend Dairy Deals"
                               class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Subtitle (optional)</label>
                        <input type="text" name="subtitle" placeholder="Up to 25% off on fresh stock today"
                               class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Badge Text</label>
                            <input type="text" name="badge_text" value="Sponsored" placeholder="Sponsored"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Placement</label>
                            <select name="placement" class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                                <option value="right">Right Column</option>
                                <option value="left">Left Column</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Image URL (optional)</label>
                        <input type="text" name="image_url" placeholder="https://images.unsplash.com/..."
                               class="w-full px-3 py-2 text-xs font-mono border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#212121] mb-1">Destination URL</label>
                        <input type="text" name="target_url" value="{{ $shop ? route('web.shop', $shop) : '/' }}"
                               class="w-full px-3 py-2 text-xs font-mono border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-lg bg-[#FB641B] hover:opacity-95 text-white text-xs font-bold uppercase tracking-wide transition">
                        Publish Store Ad
                    </button>
                </form>
            </section>

            <!-- Right: Shop Ads Performance Table (7 cols) -->
            <section class="lg:col-span-7 bg-white border border-[#E0E0E0] rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E0E0E0] flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#212121]">Your Ads Performance</h2>
                        <p class="text-xs text-[#878787]">Clicks tracked per ad alongside your {{ number_format($storeViews) }} store visits</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F1F3F6] border-b border-[#E0E0E0] text-[#878787] uppercase">
                            <tr>
                                <th class="px-4 py-3">Ad</th>
                                <th class="px-4 py-3">Placement</th>
                                <th class="px-4 py-3">Clicks</th>
                                <th class="px-4 py-3">Store Visits</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E0E0]/60">
                            @forelse ($ads as $ad)
                                <tr class="hover:bg-[#F1F3F6]/50">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#212121]">{{ $ad->title }}</div>
                                        @if ($ad->subtitle)
                                            <div class="text-[11px] text-[#878787] truncate max-w-[200px]">{{ $ad->subtitle }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 uppercase font-semibold text-[#2874F0]">{{ $ad->placement }}</td>
                                    <td class="px-4 py-3 font-bold text-sm text-[#212121] tabular-nums">{{ number_format($ad->clicks) }}</td>
                                    <td class="px-4 py-3 font-semibold text-[#388E3C] tabular-nums">{{ number_format($storeViews) }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('shopkeeper.ads.toggle', $ad) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $ad->is_active ? 'bg-[#E8F5E9] text-[#388E3C]' : 'bg-[#F1F3F6] text-[#878787]' }}">
                                                {{ $ad->is_active ? 'Active' : 'Paused' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('shopkeeper.ads.destroy', $ad) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline font-semibold">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-[#878787]">
                                        No ads created yet. Use the form on the left to promote your store on Nearbi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
