@extends('layouts.shopkeeper')

@section('title', 'My Shop — Nearbi Shopkeeper')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $shop ? $shop->name : 'Register Your Shop' }}</h1>
            <p class="text-sm text-slate-500">Store profile, hours, and today's summary</p>
        </div>
        @if ($shop)
            <span class="px-3 py-1 text-xs rounded-full font-medium
                {{ $shop->is_verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $shop->is_verified ? 'Verified & Live' : 'Pending Admin Approval' }}
            </span>
        @endif
    </div>

    @if ($shop)
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500 uppercase">Listings</div>
                <div class="text-2xl font-bold mt-1">{{ $stats['listings_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500 uppercase">Low Stock</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['low_stock_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500 uppercase">Pending Orders</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $stats['pending_orders'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500 uppercase">Total Orders</div>
                <div class="text-2xl font-bold mt-1">{{ $stats['total_orders'] }}</div>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Shop Details & Location</h2>
        <form method="POST" action="{{ route('shopkeeper.shop.save') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-slate-700 font-medium mb-1">Shop Name</label>
                <input type="text" name="name" value="{{ old('name', $shop?->name) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $shop?->phone) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div class="md:col-span-2">
                <label class="block text-slate-700 font-medium mb-1">Address</label>
                <input type="text" name="address" value="{{ old('address', $shop?->address) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">City</label>
                <input type="text" name="city" value="{{ old('city', $shop?->city) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div class="flex items-center gap-2 pt-6">
                <input type="checkbox" name="supports_ordering" value="1" id="supports_ordering"
                       @checked(old('supports_ordering', $shop?->supports_ordering)) class="rounded border-slate-300 text-emerald-600">
                <label for="supports_ordering" class="text-slate-700">Accept online orders from Nearbi</label>
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">Latitude</label>
                <input type="number" step="any" name="latitude" value="{{ old('latitude', $shop?->latitude ?? 12.9716) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">Longitude</label>
                <input type="number" step="any" name="longitude" value="{{ old('longitude', $shop?->longitude ?? 77.5946) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">Opening Time (HH:MM:SS)</label>
                <input type="text" name="opening_time" value="{{ old('opening_time', $shop?->opening_time ?? '08:00:00') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block text-slate-700 font-medium mb-1">Closing Time (HH:MM:SS)</label>
                <input type="text" name="closing_time" value="{{ old('closing_time', $shop?->closing_time ?? '22:00:00') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg">
                    {{ $shop ? 'Update Shop' : 'Create Shop' }}
                </button>
            </div>
        </form>
    </div>
@endsection
