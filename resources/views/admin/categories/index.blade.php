@extends('layouts.admin')

@section('title', 'Categories & Brands — Nearbi Admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Categories & Brands</h1>
        <p class="text-sm text-slate-500">Manage catalogue taxonomy</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Categories</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}"
                  x-data="ajaxForm({ resetOnSuccess: true })"
                  @submit.prevent="submit($event)"
                  class="grid grid-cols-2 gap-2 mb-4">
                @csrf
                <input type="text" name="name" placeholder="Category name" required @input="clearError('name')" class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg">
                <select name="parent_id" class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg">
                    <option value="">Root Category</option>
                    @foreach ($categories as $root)
                        <option value="{{ $root->id }}">Subcategory of {{ $root->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="image" placeholder="Image URL (optional)" class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg">
                <div class="flex gap-2">
                    <input type="number" name="sort_order" value="0" placeholder="Order" class="w-20 px-2 py-1.5 text-sm border border-slate-300 rounded-lg">
                    <button type="submit" :disabled="submitting" class="flex-1 px-3 py-1.5 text-sm bg-emerald-600 text-white rounded-lg disabled:opacity-50">
                        <span x-text="submitting ? 'Adding...' : 'Add'"></span>
                    </button>
                </div>
            </form>

            <div class="space-y-3 text-sm">
                @foreach ($categories as $root)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between font-semibold text-slate-900">
                            <span>{{ $root->name }}</span>
                            <form method="POST" action="{{ route('admin.categories.destroy', $root) }}"
                                  x-data="{ deleting: false }"
                                  @submit.prevent="
                                      if (deleting) return;
                                      const ok = await $store.confirm.ask({ title: 'Delete category?', message: 'Delete {{ addslashes($root->name) }}?', confirmLabel: 'Delete', tone: 'danger' });
                                      if (!ok) return;
                                      deleting = true;
                                      const res = await window.http.delete($el.action);
                                      deleting = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      $el.closest('.p-3').remove();
                                      $store.toast.success(res.message);
                                  ">
                                @csrf
                                @method('DELETE')
                                <button type="submit" :disabled="deleting" class="text-xs text-rose-600 hover:underline disabled:opacity-50">Delete</button>
                            </form>
                        </div>
                        @if ($root->children->isNotEmpty())
                            <div class="mt-2 pl-4 space-y-1 text-slate-600">
                                @foreach ($root->children as $child)
                                    <div class="flex items-center justify-between">
                                        <span>↳ {{ $child->name }}</span>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $child) }}"
                                              x-data="{ deleting: false }"
                                              @submit.prevent="
                                                  if (deleting) return;
                                                  const ok = await $store.confirm.ask({ title: 'Delete subcategory?', message: 'Delete {{ addslashes($child->name) }}?', confirmLabel: 'Delete', tone: 'danger' });
                                                  if (!ok) return;
                                                  deleting = true;
                                                  const res = await window.http.delete($el.action);
                                                  deleting = false;
                                                  if (!res.ok) { $store.toast.error(res.message); return; }
                                                  $el.closest('div').remove();
                                                  $store.toast.success(res.message);
                                              ">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" :disabled="deleting" class="text-xs text-rose-500 hover:underline disabled:opacity-50">Delete</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Brands</h2>
            <form method="POST" action="{{ route('admin.brands.store') }}"
                  x-data="ajaxForm({ resetOnSuccess: true })"
                  @submit.prevent="submit($event)"
                  class="flex gap-2 mb-4">
                @csrf
                <input type="text" name="name" placeholder="Brand name" required @input="clearError('name')" class="flex-1 px-3 py-1.5 text-sm border border-slate-300 rounded-lg">
                <button type="submit" :disabled="submitting" class="px-3 py-1.5 text-sm bg-emerald-600 text-white rounded-lg disabled:opacity-50">
                    <span x-text="submitting ? 'Adding...' : 'Add'"></span>
                </button>
            </form>

            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($brands as $brand)
                    <li class="py-2 flex items-center justify-between">
                        <span class="font-medium text-slate-800">{{ $brand->name }}</span>
                        <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}"
                              x-data="{ deleting: false }"
                              @submit.prevent="
                                  if (deleting) return;
                                  const ok = await $store.confirm.ask({ title: 'Delete brand?', message: 'Delete {{ addslashes($brand->name) }}?', confirmLabel: 'Delete', tone: 'danger' });
                                  if (!ok) return;
                                  deleting = true;
                                  const res = await window.http.delete($el.action);
                                  deleting = false;
                                  if (!res.ok) { $store.toast.error(res.message); return; }
                                  $el.closest('li').remove();
                                  $store.toast.success(res.message);
                              ">
                            @csrf
                            @method('DELETE')
                            <button type="submit" :disabled="deleting" class="text-xs text-rose-600 hover:underline disabled:opacity-50">Delete</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
