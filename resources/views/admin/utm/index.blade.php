@extends('layouts.admin')

@section('title', 'UTM Setup & Campaign Tracking — Nearbi Admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">UTM Setup &amp; Campaign Tracking</h1>
            <p class="text-sm text-slate-500 mt-1">Generate trackable UTM links for flyers, social media, and ads, and monitor click counts automatically.</p>
        </div>
        <div class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-sm text-xs">
            <span class="text-slate-500">Total Tracked Clicks:</span>
            <strong class="ml-1 text-base text-emerald-700 tabular-nums">{{ number_format($totalClicks) }}</strong>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- UTM Link Builder Form (5 cols) -->
        <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-6"
                 x-data="{
                     base: '{{ url('/') }}',
                     path: '/',
                     source: 'instagram',
                     medium: 'social',
                     campaign: 'local_launch',
                     term: '',
                     content: '',
                     slugify(v) { return (v || '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, ''); },
                     get previewUrl() {
                         const cleanPath = '/' + (this.path || '/').replace(/^\/+/, '');
                         const sep = cleanPath.includes('?') ? '&' : '?';
                         const params = new URLSearchParams();
                         if (this.source) params.set('utm_source', this.slugify(this.source));
                         if (this.medium) params.set('utm_medium', this.slugify(this.medium));
                         if (this.campaign) params.set('utm_campaign', this.slugify(this.campaign));
                         if (this.term) params.set('utm_term', this.slugify(this.term));
                         if (this.content) params.set('utm_content', this.slugify(this.content));
                         return this.base + cleanPath + sep + params.toString();
                     }
                 }">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Create UTM Tracking Link</h2>

            <form method="POST" action="{{ route('admin.utm.store') }}"
                  x-data="ajaxForm({ resetOnSuccess: true })"
                  @submit.prevent="submit($event)"
                  class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Campaign Label</label>
                    <input type="text" name="name" required placeholder="e.g. Instagram Weekend Grocery Push"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Path</label>
                    <input type="text" name="destination_path" x-model="path" required placeholder="/ or /search?q=Amul or /shops/sharma-general-store"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">utm_source *</label>
                        <input type="text" name="utm_source" x-model="source" required placeholder="instagram, whatsapp, qr"
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">utm_medium *</label>
                        <input type="text" name="utm_medium" x-model="medium" required placeholder="social, cpc, flyer"
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">utm_campaign *</label>
                    <input type="text" name="utm_campaign" x-model="campaign" required placeholder="summer_deals_2026"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">utm_term (optional)</label>
                        <input type="text" name="utm_term" x-model="term" placeholder="dairy, butter"
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">utm_content (optional)</label>
                        <input type="text" name="utm_content" x-model="content" placeholder="story_banner"
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">Live URL Preview</div>
                    <div class="text-xs font-mono text-emerald-700 break-all" x-text="previewUrl"></div>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg transition">
                    Save UTM Link
                </button>
            </form>
        </section>

        <!-- Saved UTM Links Table (7 cols) -->
        <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Saved UTM Campaigns ({{ $utmLinks->count() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Campaign</th>
                            <th class="px-4 py-3">UTM Tags</th>
                            <th class="px-4 py-3">Clicks</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($utmLinks as $utm)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $utm->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 truncate max-w-[220px]" title="{{ $utm->full_url }}">
                                        {{ $utm->destination_path }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div class="font-mono text-[11px] text-slate-700">
                                        src: <strong>{{ $utm->utm_source }}</strong> · med: <strong>{{ $utm->utm_medium }}</strong>
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-500">
                                        cmp: {{ $utm->utm_campaign }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-bold text-sm text-slate-900 tabular-nums">
                                    {{ number_format($utm->clicks) }}
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.utm.toggle', $utm) }}"
                                          x-data="toggleSwitch({ url: @js(route('admin.utm.toggle', $utm)), initial: @js((bool) $utm->is_active) })"
                                          @submit.prevent="toggle()">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" :disabled="busy"
                                                :class="value ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                                                class="px-2.5 py-1 rounded-full text-[11px] font-semibold disabled:opacity-50"
                                                x-text="value ? 'Active' : 'Paused'">
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button"
                                            onclick="navigator.clipboard?.writeText(@js($utm->full_url)); window.Alpine?.store('toast')?.success('Campaign URL copied.');"
                                            class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                                        Copy URL
                                    </button>
                                    <form method="POST" action="{{ route('admin.utm.destroy', $utm) }}"
                                          x-data="{ deleting: false }"
                                          @submit.prevent="
                                              if (deleting) return;
                                              const ok = await $store.confirm.ask({ title: 'Delete UTM link?', message: 'Delete {{ addslashes($utm->name) }}?', confirmLabel: 'Delete', tone: 'danger' });
                                              if (!ok) return;
                                              deleting = true;
                                              const res = await window.http.delete($el.action);
                                              deleting = false;
                                              if (!res.ok) { $store.toast.error(res.message); return; }
                                              $el.closest('tr').remove();
                                              $store.toast.success(res.message);
                                          "
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="deleting" class="text-rose-600 hover:underline font-semibold disabled:opacity-50">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                    No UTM links created yet. Use the builder on the left to create your first trackable campaign URL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
