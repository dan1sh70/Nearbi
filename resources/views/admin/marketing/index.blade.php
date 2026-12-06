@extends('layouts.admin')

@section('title', 'Banners & Ads — Nearbi Admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Banners &amp; Ads Setup</h1>
        <p class="text-sm text-slate-500">Manage home page auto-carousel banners and 2-column side ad cards</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- BANNERS -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Carousel Banners</h2>
            <form method="POST" action="{{ route('admin.banners.store') }}"
                  x-data="ajaxForm({ resetOnSuccess: true })"
                  @submit.prevent="submit($event)"
                  class="grid grid-cols-2 gap-3 mb-6 text-sm">
                @csrf
                <input type="text" name="title" placeholder="Banner Title" required class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="subtitle" placeholder="Subtitle" class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="image_url" placeholder="Image URL (https://...)" class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="cta_text" value="Shop Now" placeholder="CTA Text" class="px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="cta_url" value="/search?q=Amul" placeholder="CTA URL" class="px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="bg_color" value="#2874F0" placeholder="Hex Color (#2874F0)" class="px-3 py-2 border border-slate-300 rounded-lg">
                <input type="number" name="sort_order" value="0" placeholder="Order" class="px-3 py-2 border border-slate-300 rounded-lg">
                <button type="submit" class="col-span-2 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700">
                    Add Banner
                </button>
            </form>

            <div class="space-y-3 text-sm">
                @foreach ($banners as $banner)
                    <div class="p-3 rounded-lg border border-slate-200 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($banner->image_url)
                                <img src="{{ $banner->image_url }}" alt="" class="w-14 h-10 rounded object-cover shrink-0">
                            @endif
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 truncate">{{ $banner->title }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ $banner->cta_url }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}"
                                  x-data="toggleSwitch({ url: @js(route('admin.banners.toggle', $banner)), initial: @js((bool) $banner->is_active) })"
                                  @submit.prevent="toggle()">
                                @csrf @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        :class="value ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                        class="px-2 py-1 text-xs rounded disabled:opacity-50"
                                        x-text="value ? 'Active' : 'Hidden'">
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}"
                                  x-data="{ deleting: false }"
                                  @submit.prevent="
                                      if (deleting) return;
                                      const ok = await $store.confirm.ask({ title: 'Delete banner?', message: 'Remove this banner from the home page?', confirmLabel: 'Delete', tone: 'danger' });
                                      if (!ok) return;
                                      deleting = true;
                                      const res = await window.http.delete($el.action);
                                      deleting = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      $el.closest('.p-3').remove();
                                      $store.toast.success(res.message);
                                  ">
                                @csrf @method('DELETE')
                                <button type="submit" :disabled="deleting" class="text-xs text-rose-600 hover:underline disabled:opacity-50">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- ADS -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Product Row Side Ads (2 Cols)</h2>
            <form method="POST" action="{{ route('admin.ads.store') }}"
                  x-data="ajaxForm({ resetOnSuccess: true })"
                  @submit.prevent="submit($event)"
                  class="grid grid-cols-2 gap-3 mb-6 text-sm">
                @csrf
                <input type="text" name="title" placeholder="Ad Title" required class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="subtitle" placeholder="Subtitle / Offer" class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="image_url" placeholder="Image URL (https://...)" class="col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
                <input type="text" name="target_url" value="/search?q=Amul" placeholder="Target URL" class="px-3 py-2 border border-slate-300 rounded-lg">
                <select name="placement" class="px-3 py-2 border border-slate-300 rounded-lg">
                    <option value="right">Right Side (2 cols)</option>
                    <option value="left">Left Side (2 cols)</option>
                </select>
                <input type="text" name="badge_text" value="Sponsored" placeholder="Badge (e.g. Sponsored)" class="px-3 py-2 border border-slate-300 rounded-lg">
                <input type="number" name="sort_order" value="0" placeholder="Order" class="px-3 py-2 border border-slate-300 rounded-lg">
                <button type="submit" class="col-span-2 py-2 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700">
                    Add Ad Card
                </button>
            </form>

            <div class="space-y-3 text-sm">
                @foreach ($ads as $ad)
                    <div class="p-3 rounded-lg border border-slate-200 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($ad->image_url)
                                <img src="{{ $ad->image_url }}" alt="" class="w-12 h-12 rounded object-cover shrink-0">
                            @endif
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900 truncate">{{ $ad->title }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($ad->placement) }} side · {{ $ad->badge_text }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.ads.toggle', $ad) }}"
                                  x-data="toggleSwitch({ url: @js(route('admin.ads.toggle', $ad)), initial: @js((bool) $ad->is_active) })"
                                  @submit.prevent="toggle()">
                                @csrf @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        :class="value ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                        class="px-2 py-1 text-xs rounded disabled:opacity-50"
                                        x-text="value ? 'Active' : 'Hidden'">
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.ads.destroy', $ad) }}"
                                  x-data="{ deleting: false }"
                                  @submit.prevent="
                                      if (deleting) return;
                                      const ok = await $store.confirm.ask({ title: 'Delete ad?', message: 'Remove this sponsored ad?', confirmLabel: 'Delete', tone: 'danger' });
                                      if (!ok) return;
                                      deleting = true;
                                      const res = await window.http.delete($el.action);
                                      deleting = false;
                                      if (!res.ok) { $store.toast.error(res.message); return; }
                                      $el.closest('.p-3').remove();
                                      $store.toast.success(res.message);
                                  ">
                                @csrf @method('DELETE')
                                <button type="submit" :disabled="deleting" class="text-xs text-rose-600 hover:underline disabled:opacity-50">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
