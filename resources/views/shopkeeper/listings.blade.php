@extends('layouts.shopkeeper')

@section('title', 'Inventory & Listings — Nearbi Shopkeeper')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Inventory & Listings</h1>
        <p class="text-sm text-slate-500">Add products, bulk-upload CSV/XLSX, and tap "Still in Stock" to refresh freshness</p>
    </div>

    @if (! $shop || ! $shop->is_verified)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
            Your shop must be created and approved by an admin before you can manage listings.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="font-semibold text-slate-900 mb-3 text-sm">Add / Update Listing</h2>
                <form method="POST" action="{{ route('shopkeeper.listings.store') }}" class="grid grid-cols-2 gap-3 text-sm">
                    @csrf
                    <select name="product_id" required class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                        <option value="">Select Product</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} {{ $p->unit ? "({$p->unit})" : '' }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="price" placeholder="Price (₹)" required class="px-3 py-2 border border-slate-300 rounded-lg">
                    <input type="number" name="stock_quantity" placeholder="Stock Qty" required class="px-3 py-2 border border-slate-300 rounded-lg">
                    <select name="discount_type" class="px-3 py-2 border border-slate-300 rounded-lg">
                        <option value="none">No Discount</option>
                        <option value="percent">% Off</option>
                        <option value="flat">Flat ₹ Off</option>
                    </select>
                    <input type="number" step="0.01" name="discount_value" value="0" placeholder="Discount Value" class="px-3 py-2 border border-slate-300 rounded-lg">
                    <button type="submit" class="col-span-2 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                        Save Listing
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="font-semibold text-slate-900 mb-3 text-sm">Bulk CSV / Excel Upload</h2>
                <p class="text-xs text-slate-500 mb-3">Columns: barcode, product_name, category, brand, unit, price, stock_quantity, discount_type, discount_value</p>
                <form method="POST" action="{{ route('shopkeeper.upload.csv') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                    @csrf
                    <input type="file" name="file" accept=".csv,.xlsx,.xls" required class="block w-full text-xs text-slate-600">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-lg hover:bg-slate-800">
                        Queue Upload
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">Stock</th>
                        <th class="px-4 py-3">Last Confirmed</th>
                        <th class="px-4 py-3 text-right">Freshness</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($listings as $listing)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $listing->product?->name }}
                                <span class="text-xs text-slate-500">{{ $listing->product?->unit }}</span>
                            </td>
                            <td class="px-4 py-3">
                                ₹{{ number_format($listing->discounted_price, 2) }}
                                @if ($listing->discount_label)
                                    <span class="text-xs text-emerald-600">({{ $listing->discount_label }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $listing->stock_quantity }} ({{ $listing->stock_status }})</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $listing->last_confirmed_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('shopkeeper.listings.confirm', $listing) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1 text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 rounded hover:bg-emerald-100">
                                        Still in Stock ✓
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">No listings yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $listings->links() }}</div>
    @endif
@endsection
