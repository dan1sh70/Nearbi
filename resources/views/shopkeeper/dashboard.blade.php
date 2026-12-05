@extends('layouts.shopkeeper')

@section('title', 'My Shop — Nearbi Shopkeeper')

@section('content')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $shop ? $shop->name : 'Register Your Shop' }}</h1>
            <p class="text-sm text-slate-500">Store profile, interactive map pin, hours, and today's summary</p>
        </div>
        @if ($shop)
            <span class="px-3 py-1 text-xs rounded-full font-semibold
                {{ $shop->is_verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $shop->is_verified ? 'Verified & Live' : 'Pending Admin Approval' }}
            </span>
        @endif
    </div>

    @if ($shop)
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Listings</div>
                <div class="text-2xl font-bold mt-1">{{ $stats['listings_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Low Stock</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['low_stock_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Pending Orders</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $stats['pending_orders'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-xs text-slate-500 uppercase">Total Orders</div>
                <div class="text-2xl font-bold mt-1">{{ $stats['total_orders'] }}</div>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6"
         x-data="shopMapPicker({{ old('latitude', $shop?->latitude ?? config('nearbi.seed.center_lat', 12.9716)) }}, {{ old('longitude', $shop?->longitude ?? config('nearbi.seed.center_lng', 77.5946)) }})"
         x-init="initMap()">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Shop Details & Map Pin</h2>
        <form method="POST" action="{{ route('shopkeeper.shop.save') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 text-sm">
            @csrf
            <div class="lg:col-span-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-slate-700 font-medium mb-1">Shop Name</label>
                    <input type="text" name="name" value="{{ old('name', $shop?->name) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $shop?->phone) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">City</label>
                    <input type="text" name="city" value="{{ old('city', $shop?->city) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-slate-700 font-medium mb-1">Address</label>
                    <input type="text" name="address" value="{{ old('address', $shop?->address) }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">Latitude</label>
                    <input type="number" step="any" name="latitude" x-model.number="lat" @change="syncMarker()" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">Longitude</label>
                    <input type="number" step="any" name="longitude" x-model.number="lng" @change="syncMarker()" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono text-xs">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">Opening Time</label>
                    <input type="text" name="opening_time" value="{{ old('opening_time', $shop?->opening_time ?? '08:00:00') }}" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block text-slate-700 font-medium mb-1">Closing Time</label>
                    <input type="text" name="closing_time" value="{{ old('closing_time', $shop?->closing_time ?? '22:00:00') }}" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div class="md:col-span-2 flex items-center gap-2 pt-1">
                    <input type="checkbox" name="supports_ordering" value="1" id="supports_ordering"
                           @checked(old('supports_ordering', $shop?->supports_ordering)) class="rounded border-slate-300 text-emerald-600">
                    <label for="supports_ordering" class="text-slate-700">Accept online orders from Nearbi</label>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl">
                        {{ $shop ? 'Update Shop' : 'Create Shop' }}
                    </button>
                </div>
            </div>

            <div class="lg:col-span-6 flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium text-slate-600">Click or drag pin on map to set exact shop location</span>
                    <button type="button" @click="useMyLocation()" class="px-2.5 py-1 text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg hover:bg-emerald-100">
                        Use Current GPS
                    </button>
                </div>
                <div id="shop-picker-map" class="w-full h-80 rounded-xl border border-slate-200 z-10"></div>
            </div>
        </form>
    </div>

    <script>
        function shopMapPicker(initialLat, initialLng) {
            return {
                lat: Number(initialLat),
                lng: Number(initialLng),
                map: null,
                marker: null,
                initMap() {
                    this.map = L.map('shop-picker-map').setView([this.lat, this.lng], 15);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(this.map);

                    this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                    this.marker.on('dragend', () => {
                        const pos = this.marker.getLatLng();
                        this.lat = Number(pos.lat.toFixed(6));
                        this.lng = Number(pos.lng.toFixed(6));
                    });
                    this.map.on('click', (e) => {
                        this.lat = Number(e.latlng.lat.toFixed(6));
                        this.lng = Number(e.latlng.lng.toFixed(6));
                        this.marker.setLatLng([this.lat, this.lng]);
                    });
                },
                syncMarker() {
                    if (this.marker && this.map) {
                        this.marker.setLatLng([this.lat, this.lng]);
                        this.map.setView([this.lat, this.lng]);
                    }
                },
                useMyLocation() {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.lat = Number(pos.coords.latitude.toFixed(6));
                        this.lng = Number(pos.coords.longitude.toFixed(6));
                        this.syncMarker();
                    });
                }
            };
        }
    </script>
@endsection
