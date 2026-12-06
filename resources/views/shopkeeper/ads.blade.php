@extends('layouts.shopkeeper')

@section('title', 'Shop Ads & Performance — Nearbi Seller Hub')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="bg-white border border-[#E0E0E0] rounded-[4px] px-5 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-[#212121]">Shop Ads &amp; Click Analytics</h1>
                <p class="text-xs text-[#878787] mt-0.5">Promote {{ $shop ? $shop->name : 'your store' }} on Nearbi and track clicks &amp; store visits</p>
            </div>
            @if ($shop)
                <a href="{{ route('web.shop', $shop) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[4px] border border-[#E0E0E0] bg-white text-xs font-semibold text-[#2874F0] hover:bg-[#F0F5FF] transition">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>View Storefront</span>
                </a>
            @endif
        </div>

        <!-- Clicks & Visits KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                <div class="text-[11px] uppercase tracking-wide text-[#878787] font-semibold">Total Ad Clicks</div>
                <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ number_format($totalAdClicks) }}</div>
            </div>
            <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                <div class="text-[11px] uppercase tracking-wide text-[#878787] font-semibold">Store Visits</div>
                <div class="text-2xl font-bold text-[#388E3C] tabular-nums mt-1">{{ number_format($storeViews) }}</div>
            </div>
            <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                <div class="text-[11px] uppercase tracking-wide text-[#878787] font-semibold">Product Views</div>
                <div class="text-2xl font-bold text-[#2874F0] tabular-nums mt-1">{{ number_format($productViews) }}</div>
            </div>
            <div class="bg-white border border-[#E0E0E0] rounded-[4px] p-4">
                <div class="text-[11px] uppercase tracking-wide text-[#878787] font-semibold">Active Ads</div>
                <div class="text-2xl font-bold text-[#212121] tabular-nums mt-1">{{ $ads->where('is_active', true)->count() }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Create Ad Form with Image Upload, Targeting & Destination Link Builder (5 cols) -->
            <section class="lg:col-span-5 bg-white border border-[#E0E0E0] rounded-2xl p-5 sm:p-6"
                     x-data="{
                         destType: 'storefront',
                         destVal: @js($shop?->phone ?? ''),
                         waMsg: 'Hi! I saw your ad on Nearbi.',
                         previewImg: null,
                         shopUrl: @js($shop ? route('web.shop', $shop) : url('/')),
                         get builtUrl() {
                             const v = (this.destVal || '').trim();
                             if (this.destType === 'storefront') return this.shopUrl;
                             if (this.destType === 'whatsapp') {
                                 const digits = v.replace(/\D+/g, '');
                                 const q = this.waMsg.trim() ? '?text=' + encodeURIComponent(this.waMsg.trim()) : '';
                                 return 'https://wa.me/' + (digits || '919876543210') + q;
                             }
                             if (this.destType === 'instagram') {
                                 return 'https://instagram.com/' + v.replace(/^@+/, '').replace(/^https?:\/\/(www\.)?instagram\.com\//i, '');
                             }
                             if (this.destType === 'facebook') {
                                 return 'https://facebook.com/' + v.replace(/^\/+/, '').replace(/^https?:\/\/(www\.)?facebook\.com\//i, '');
                             }
                             if (this.destType === 'call') {
                                 return 'tel:' + v.replace(/[^\d+]/g, '');
                             }
                             return v || this.shopUrl;
                         },
                         handleImage(e) {
                             const file = e.target.files && e.target.files[0];
                             if (file) this.previewImg = URL.createObjectURL(file);
                         }
                     }">
                <h2 class="text-base font-bold text-[#212121] mb-1">Create a Store Ad</h2>
                <p class="text-xs text-[#878787] mb-4">Upload your ad creative, choose your audience, and set where shoppers should land.</p>

                <form method="POST" action="{{ route('shopkeeper.ads.store') }}" enctype="multipart/form-data"
                      x-data="ajaxForm({ resetOnSuccess: true })"
                      @submit.prevent="submit($event)"
                      @ajax-success="if ($event.detail.data?.ad) window.dispatchEvent(new CustomEvent('nearbi:ad-created', { detail: $event.detail.data.ad }))"
                      class="space-y-4 text-sm">
                    @csrf
                    <input type="hidden" name="target_url" :value="builtUrl">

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

                    <!-- Fixed-Dimension Image Upload -->
                    <div class="p-3 rounded-xl bg-[#F1F3F6]/70 border border-[#E0E0E0] space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-[#212121]">Upload Ad Image</label>
                            <span class="text-[10px] font-semibold text-[#2874F0]">Recommended: 600 × 800 px (3:4)</span>
                        </div>
                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" @change="handleImage($event)"
                               class="block w-full text-xs text-[#212121] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#2874F0] file:text-white hover:file:bg-[#1E5BC6]">
                        <p class="text-[11px] text-[#878787]">Images are automatically fitted inside a fixed 3:4 card frame so they never break the layout.</p>
                        <div x-show="previewImg" style="display: none;" class="w-28 aspect-[3/4] rounded-lg overflow-hidden border border-[#E0E0E0] bg-white">
                            <img :src="previewImg" alt="Ad preview" class="w-full h-full object-cover">
                        </div>
                    </div>

                    <!-- Placement & Schedule Dates -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Placement</label>
                            <select name="placement" class="w-full px-2.5 py-2 text-xs border border-[#E0E0E0] rounded-lg focus:border-[#2874F0]">
                                <option value="right">Right Column</option>
                                <option value="left">Left Column</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Start Date</label>
                            <input type="date" name="start_date" value="{{ now()->toDateString() }}"
                                   class="w-full px-2.5 py-2 text-xs border border-[#E0E0E0] rounded-lg focus:border-[#2874F0]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ now()->addDays(14)->toDateString() }}"
                                   class="w-full px-2.5 py-2 text-xs border border-[#E0E0E0] rounded-lg focus:border-[#2874F0]">
                        </div>
                    </div>

                    <!-- Audience Targeting: Location, Age Group & Religion -->
                    <div class="p-3 rounded-xl bg-[#F1F3F6]/70 border border-[#E0E0E0] space-y-3">
                        <div class="text-xs font-bold text-[#212121]">Audience Targeting</div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#212121] mb-1">Target Location / Area</label>
                            <input type="text" name="target_location" value="{{ old('target_location', $shop?->city ?? 'All Locations') }}"
                                   placeholder="e.g. Bengaluru, Indiranagar, or All Locations"
                                   class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#212121] mb-1">Age Group</label>
                                <select name="target_age_group" class="w-full px-2.5 py-1.5 text-xs border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                                    <option value="all">All Ages</option>
                                    <option value="18-24">18 – 24 yrs</option>
                                    <option value="25-34">25 – 34 yrs</option>
                                    <option value="35-44">35 – 44 yrs</option>
                                    <option value="45+">45+ yrs</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#212121] mb-1">Religion / Community</label>
                                <select name="target_religion" class="w-full px-2.5 py-1.5 text-xs border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                                    <option value="all">All Communities</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Muslim">Muslim</option>
                                    <option value="Christian">Christian</option>
                                    <option value="Sikh">Sikh</option>
                                    <option value="Jain">Jain</option>
                                    <option value="Buddhist">Buddhist</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Destination + Link Builder -->
                    <div class="p-3 rounded-xl bg-[#F0F5FF]/70 border border-[#2874F0]/25 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-[#212121] mb-1.5">Where should shoppers be navigated?</label>
                            <select name="destination_type" x-model="destType"
                                    class="w-full px-3 py-2 text-xs font-semibold border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                                <option value="storefront">Nearbi Storefront (Recommended)</option>
                                <option value="whatsapp">WhatsApp Chat</option>
                                <option value="instagram">Instagram Profile</option>
                                <option value="facebook">Facebook Page</option>
                                <option value="call">Direct Phone Call</option>
                                <option value="custom">Other / Custom Link</option>
                            </select>
                        </div>

                        <div x-show="destType !== 'storefront'" style="display: none;" class="space-y-2">
                            <label class="block text-[11px] font-semibold text-[#212121]"
                                   x-text="destType === 'whatsapp' ? 'WhatsApp Number (with country code)' : (destType === 'instagram' ? 'Instagram Username' : (destType === 'facebook' ? 'Facebook Page Username / Slug' : (destType === 'call' ? 'Phone Number' : 'Enter Destination URL')))"></label>
                            <input type="text" name="destination_value" x-model="destVal"
                                   :placeholder="destType === 'whatsapp' ? '919876543210' : (destType === 'instagram' ? 'yourstore.official' : (destType === 'facebook' ? 'yourstorepage' : (destType === 'call' ? '+919876543210' : 'https://...')))"
                                   class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                        </div>

                        <div x-show="destType === 'whatsapp'" style="display: none;">
                            <label class="block text-[11px] font-semibold text-[#212121] mb-1">Pre-filled WhatsApp Message</label>
                            <input type="text" name="whatsapp_message" x-model="waMsg"
                                   class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                        </div>

                        <div class="p-2 rounded bg-white border border-[#E0E0E0] text-[11px]">
                            <span class="font-semibold text-[#878787]">Auto-Generated Link:</span>
                            <div class="font-mono text-[#2874F0] break-all mt-0.5" x-text="builtUrl"></div>
                        </div>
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
                                <th class="px-4 py-3">Targeting &amp; Dates</th>
                                <th class="px-4 py-3">Destination</th>
                                <th class="px-4 py-3">Clicks</th>
                                <th class="px-4 py-3">Visits</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E0E0]/60">
                            @forelse ($ads as $ad)
                                <tr class="hover:bg-[#F1F3F6]/50">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            @if ($ad->image_url)
                                                <img src="{{ $ad->image_url }}" alt="{{ $ad->title }}" class="w-9 h-12 rounded object-cover border border-[#E0E0E0] shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#212121] truncate max-w-[140px]">{{ $ad->title }}</div>
                                                <div class="text-[10px] uppercase font-semibold text-[#2874F0]">{{ $ad->placement }} col</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-[11px] text-[#212121] space-y-0.5">
                                        <div>Loc: <strong>{{ $ad->target_location ?: 'All' }}</strong></div>
                                        <div class="text-[#878787]">
                                            Age: {{ $ad->target_age_group ?: 'all' }} · Rel: {{ $ad->target_religion ?: 'all' }}
                                        </div>
                                        @if ($ad->start_date || $ad->end_date)
                                            <div class="text-[10px] text-[#878787]">
                                                {{ $ad->start_date?->format('d M') ?? 'Now' }} – {{ $ad->end_date?->format('d M') ?? 'Ongoing' }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded bg-[#F0F5FF] text-[#2874F0] text-[10px] font-bold uppercase">
                                            {{ $ad->destination_type ?? 'storefront' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-bold text-sm text-[#212121] tabular-nums">{{ number_format($ad->clicks) }}</td>
                                    <td class="px-4 py-3 font-semibold text-[#388E3C] tabular-nums">{{ number_format($storeViews) }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('shopkeeper.ads.toggle', $ad) }}"
                                              x-data="toggleSwitch({ url: @js(route('shopkeeper.ads.toggle', $ad)), initial: @js((bool) $ad->is_active) })"
                                              @submit.prevent="toggle()">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" :disabled="busy"
                                                    :class="value ? 'bg-[#E8F5E9] text-[#388E3C]' : 'bg-[#F1F3F6] text-[#878787]'"
                                                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold transition disabled:opacity-50"
                                                    x-text="value ? 'Active' : 'Paused'">
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('shopkeeper.ads.destroy', $ad) }}"
                                              x-data="{ deleting: false }"
                                              @submit.prevent="
                                                  if (deleting) return;
                                                  const ok = await $store.confirm.ask({ title: 'Delete this ad?', message: 'This ad will stop showing to nearby shoppers.', confirmLabel: 'Delete Ad', tone: 'danger' });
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
                                    <td colspan="7" class="px-4 py-8 text-center text-[#878787]">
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
