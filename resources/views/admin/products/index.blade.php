@extends('layouts.admin')

@section('title', 'Product Catalogue — Nearbi Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Product Catalogue</h1>
            <p class="text-sm text-slate-500">Verify shopkeeper proposals, add products, or merge duplicates</p>
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..."
                   class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-white">
            <select name="verified" class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-white">
                <option value="">All Status</option>
                <option value="0" @selected(request('verified') === '0')>Unverified</option>
                <option value="1" @selected(request('verified') === '1')>Verified</option>
            </select>
            <button type="submit" class="px-3 py-1.5 text-sm bg-slate-900 text-white rounded-lg">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6" x-data="{ open: false }">
        <button type="button" @click="open = !open" class="text-sm font-semibold text-emerald-700 hover:underline">
            + Add New Catalogue Product
        </button>
        <form x-show="open" method="POST" action="{{ route('admin.products.store') }}"
              x-data="ajaxForm({ resetOnSuccess: true })"
              @submit.prevent="submit($event)"
              @ajax-success="open = false"
              class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <input type="text" name="name" placeholder="Product Name" required class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
            <input type="text" name="unit" placeholder="Unit (e.g. 500g, 1L)" class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
            <input type="text" name="barcode" placeholder="Barcode (optional)" class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
            <select name="category_id" required class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
                <option value="">Select Category</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="brand_id" class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
                <option value="">Select Brand (optional)</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
            <input type="text" name="image_url" placeholder="Product Image URL (https://...)" class="px-3 py-2 text-sm border border-slate-300 rounded-lg">
            <button type="submit" class="md:col-span-3 px-4 py-2 text-sm bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">Save Product</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Category / Brand</th>
                    <th class="px-4 py-3">Barcode</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($products as $product)
                    <tr x-data="{ merging: false, editing: false, verified: @js((bool) $product->is_verified), busy: false }">
                        <td class="px-4 py-3 flex items-center gap-3">
                            @if ($product->images[0] ?? null)
                                <img src="{{ $product->images[0] }}" alt="" class="w-10 h-10 rounded object-cover border border-slate-200 shrink-0">
                            @endif
                            <div>
                                <div class="font-medium text-slate-900">{{ $product->name }}</div>
                                <div class="text-xs text-slate-500">{{ $product->unit }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <div>{{ $product->category?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $product->brand?->name ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $product->barcode ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span :class="verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                  class="px-2 py-0.5 text-xs rounded-full"
                                  x-text="verified ? 'Verified' : 'Unverified'"></span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <form x-show="!verified" method="POST" action="{{ route('admin.products.verify', $product) }}"
                                  @submit.prevent="
                                      if (busy) return;
                                      busy = true;
                                      const res = await window.http.patch($el.action);
                                      busy = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      verified = true;
                                      $store.toast.success(res.message);
                                  "
                                  class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" :disabled="busy" class="px-2.5 py-1 text-xs bg-emerald-600 text-white rounded hover:bg-emerald-700 disabled:opacity-50">
                                    Verify
                                </button>
                            </form>

                            <button type="button" @click="editing = !editing" class="px-2.5 py-1 text-xs bg-blue-50 text-blue-700 rounded hover:bg-blue-100">
                                Edit
                            </button>

                            <button type="button" @click="merging = !merging" class="px-2.5 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200">
                                Merge
                            </button>

                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                  @submit.prevent="
                                      if (busy) return;
                                      const ok = await $store.confirm.ask({ title: 'Delete product?', message: 'Delete {{ addslashes($product->name) }} from the central catalogue?', confirmLabel: 'Delete', tone: 'danger' });
                                      if (!ok) return;
                                      busy = true;
                                      const res = await window.http.delete($el.action);
                                      busy = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      $el.closest('tr').remove();
                                      $store.toast.success(res.message);
                                  "
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" :disabled="busy" class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 rounded hover:bg-rose-100 disabled:opacity-50">Delete</button>
                            </form>

                            <div x-show="editing" x-cloak style="display: none;" class="mt-2 text-left">
                                <form method="POST" action="{{ route('admin.products.update', $product) }}"
                                      x-data="ajaxForm()"
                                      @submit.prevent="submit($event)"
                                      @ajax-success="editing = false"
                                      class="grid grid-cols-2 md:grid-cols-6 gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $product->name }}" required class="px-2 py-1 text-xs border border-slate-300 rounded">
                                    <input type="text" name="unit" value="{{ $product->unit }}" placeholder="Unit" class="px-2 py-1 text-xs border border-slate-300 rounded">
                                    <input type="text" name="barcode" value="{{ $product->barcode }}" placeholder="Barcode" class="px-2 py-1 text-xs border border-slate-300 rounded">
                                    <select name="category_id" required class="px-2 py-1 text-xs border border-slate-300 rounded">
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}" @selected($product->category_id === $cat->id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="brand_id" class="px-2 py-1 text-xs border border-slate-300 rounded">
                                        <option value="">No Brand</option>
                                        @foreach ($brands as $brand)
                                            <option value="{{ $brand->id }}" @selected($product->brand_id === $brand->id)>{{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="image_url" value="{{ $product->images[0] ?? '' }}" placeholder="Image URL" class="col-span-2 md:col-span-5 px-2 py-1 text-xs border border-slate-300 rounded">
                                    <button type="submit" :disabled="submitting" class="px-2.5 py-1 text-xs bg-blue-600 text-white rounded disabled:opacity-50">
                                        <span x-text="submitting ? 'Saving...' : 'Save'"></span>
                                    </button>
                                </form>
                            </div>

                            <div x-show="merging" x-cloak style="display: none;" class="mt-2 text-left">
                                <form method="POST" action="{{ route('admin.products.merge', $product) }}"
                                      x-data="ajaxForm()"
                                      @submit.prevent="submit($event)"
                                      @ajax-success="$el.closest('tr').remove()"
                                      class="flex gap-2">
                                    @csrf
                                    <select name="target_product_id" required class="flex-1 px-2 py-1 text-xs border border-slate-300 rounded">
                                        <option value="">Merge into target product...</option>
                                        @foreach ($allProducts as $target)
                                            @if ($target->id !== $product->id)
                                                <option value="{{ $target->id }}">{{ $target->name }} {{ $target->unit }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button type="submit" :disabled="submitting" class="px-2.5 py-1 text-xs bg-slate-900 text-white rounded disabled:opacity-50">
                                        <span x-text="submitting ? 'Merging...' : 'Merge'"></span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection
