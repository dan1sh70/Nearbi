@extends('layouts.admin')

@section('title', 'Dashboard — Nearbi Admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
        <p class="text-sm text-slate-500">Platform overview and pending actions</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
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
            <div class="text-xs font-medium text-slate-500 uppercase">Active Listings</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['listings_total'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $stats['orders_total'] }} total orders</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Users</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['users_total'] }}</div>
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
                        <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div>
                                <div class="font-medium text-slate-900">{{ $shop->name }}</div>
                                <div class="text-xs text-slate-500">{{ $shop->city }} · {{ $shop->user?->email }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.shops.approve', $shop) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
                                    Approve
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
    </div>
@endsection
