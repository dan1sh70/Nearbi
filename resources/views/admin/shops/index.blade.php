@extends('layouts.admin')

@section('title', 'Shops & Verification — Nearbi Admin')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Shops & Verification</h1>
            <p class="text-sm text-slate-500">Approve pending shops, reject with reason, or toggle active status</p>
        </div>
        <div class="flex gap-2 text-sm">
            @foreach ([null => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.shops.index', $key ? ['status' => $key] : []) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $status === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Shop</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shops as $shop)
                    <tr x-data="{
                            status: @js($shop->verification_status),
                            isActive: @js((bool) $shop->is_active),
                            rejecting: false,
                            reason: '',
                            busy: false,
                            async approveShop() {
                                if (this.busy) return;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('admin.shops.approve', $shop)));
                                this.busy = false;
                                if (!res.ok) { $store.toast.error(res.message); return; }
                                this.status = 'approved';
                                this.isActive = true;
                                $store.toast.success(res.message);
                            },
                            async toggleShop() {
                                if (this.busy) return;
                                if (this.isActive) {
                                    const ok = await $store.confirm.ask({ title: 'Deactivate shop?', message: 'Deactivating {{ addslashes($shop->name) }} hides all its listings from customers.', confirmLabel: 'Deactivate', tone: 'danger' });
                                    if (!ok) return;
                                }
                                const prev = this.isActive;
                                this.isActive = !prev;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('admin.shops.toggle-active', $shop)));
                                this.busy = false;
                                if (!res.ok) {
                                    this.isActive = prev;
                                    $store.toast.error(res.message);
                                    return;
                                }
                                $store.toast.success(res.message);
                            },
                            async rejectShop() {
                                if (!this.reason.trim() || this.busy) return;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('admin.shops.reject', $shop)), { reason: this.reason.trim() });
                                this.busy = false;
                                if (!res.ok) { $store.toast.error(res.message); return; }
                                this.status = 'rejected';
                                this.isActive = false;
                                this.rejecting = false;
                                $store.toast.success(res.message);
                            }
                        }">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shops.show', $shop) }}" class="font-medium text-emerald-700 hover:underline">{{ $shop->name }}</a>
                            <div class="text-xs text-slate-500">{{ $shop->address }}, {{ $shop->city }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <div>{{ $shop->user?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $shop->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ $shop->map_url }}" target="_blank" class="text-xs text-emerald-600 hover:underline">
                                {{ number_format($shop->latitude, 4) }}, {{ number_format($shop->longitude, 4) }} ↗
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="{
                                      'bg-emerald-100 text-emerald-800': status === 'approved',
                                      'bg-rose-100 text-rose-800': status === 'rejected',
                                      'bg-amber-100 text-amber-800': status === 'pending'
                                  }"
                                  class="px-2 py-0.5 text-xs rounded-full font-medium"
                                  x-text="status.charAt(0).toUpperCase() + status.slice(1)">
                            </span>
                            <span :class="isActive ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-600'"
                                  class="ml-1 px-2 py-0.5 text-xs rounded-full"
                                  x-text="isActive ? 'Active' : 'Inactive'"></span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <form x-show="status !== 'approved'" method="POST" action="{{ route('admin.shops.approve', $shop) }}"
                                  @submit.prevent="approveShop()" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-2.5 py-1 text-xs bg-emerald-600 text-white rounded hover:bg-emerald-700 disabled:opacity-50">
                                    Approve
                                </button>
                            </form>

                            <button type="button" @click="rejecting = !rejecting"
                                    class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 border border-rose-200 rounded hover:bg-rose-100">
                                Reject
                            </button>

                            <form method="POST" action="{{ route('admin.shops.toggle-active', $shop) }}"
                                  @submit.prevent="toggleShop()" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-2.5 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200 disabled:opacity-50"
                                        x-text="isActive ? 'Deactivate' : 'Activate'"></button>
                            </form>

                            <div x-show="rejecting" x-cloak style="display: none;" class="mt-2 text-left">
                                <form method="POST" action="{{ route('admin.shops.reject', $shop) }}"
                                      @submit.prevent="rejectShop()" class="flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="reason" x-model="reason" placeholder="Rejection reason..." required
                                           class="flex-1 px-2 py-1 text-xs border border-slate-300 rounded">
                                    <button type="submit" :disabled="busy" class="px-2.5 py-1 text-xs bg-rose-600 text-white rounded disabled:opacity-50">Confirm</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No shops found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $shops->links() }}</div>
@endsection
