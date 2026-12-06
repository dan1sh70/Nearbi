@extends('layouts.admin')

@section('title', 'Dashboard — Nearbi Admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-sm text-slate-500">Platform overview and pending actions</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Verified Shops</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['shops_verified'] }}</div>
            <div class="text-xs text-amber-600 mt-1">{{ $stats['shops_pending'] }} pending approval</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Catalogue Products</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['products_total'] }}</div>
            <div class="text-xs text-amber-600 mt-1">{{ $stats['products_unverified'] }} unverified proposals</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Store Views</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['store_views_total']) }}</div>
            <div class="text-xs text-emerald-600 mt-1">Across verified stores</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Product Views</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['product_views_total']) }}</div>
            <div class="text-xs text-rose-600 mt-1">{{ $stats['searches_not_found'] }} zero-result searches</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Pending Shop Approvals</h2>
                <a href="{{ route('admin.shops.index', ['status' => 'pending']) }}" class="text-sm text-emerald-600 hover:underline">View all</a>
            </div>
            @if ($pendingShops->isEmpty())
                <p class="text-sm text-slate-500">No shops waiting for approval.</p>
            @else
                <div class="space-y-3">
                    @foreach ($pendingShops as $shop)
                        <div x-data="{ busy: false, approved: false }" x-show="!approved"
                             class="flex items-center justify-between p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div>
                                <div class="font-medium text-slate-900">{{ $shop->name }}</div>
                                <div class="text-xs text-slate-500">{{ $shop->city }} · {{ $shop->user?->email }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.shops.approve', $shop) }}"
                                  @submit.prevent="
                                      if (busy) return;
                                      busy = true;
                                      const res = await window.http.patch($el.action);
                                      busy = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      approved = true;
                                      $store.toast.success(res.message);
                                  ">
                                @csrf
                                @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-3 py-1.5 text-xs font-medium bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 disabled:opacity-50">
                                    <span x-text="busy ? 'Approving...' : 'Approve'"></span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Top "Not Found" Searches</h2>
                <a href="{{ route('admin.search-insights') }}" class="text-sm text-emerald-600 hover:underline">Full insights</a>
            </div>
            @if ($topMisses->isEmpty())
                <p class="text-sm text-slate-500">No zero-result searches logged yet.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($topMisses as $miss)
                        <li class="py-2.5 flex items-center justify-between">
                            <span class="font-medium text-slate-800">{{ $miss->query }}</span>
                            <span class="px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700">{{ $miss->miss_count }} misses</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Top Viewed Products</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($topViewedProducts as $vp)
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <span class="font-medium text-slate-800 truncate">{{ $vp->name }}</span>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 tabular-nums shrink-0">{{ number_format($vp->views_count) }} views</span>
                    </li>
                @empty
                    <li class="py-4 text-slate-400 text-xs">No product views yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Top Viewed Stores</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($topViewedShops as $vs)
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <span class="font-medium text-slate-800 truncate">{{ $vs->name }}</span>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 tabular-nums shrink-0">{{ number_format($vs->views_count) }} views</span>
                    </li>
                @empty
                    <li class="py-4 text-slate-400 text-xs">No store views yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
