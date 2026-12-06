@extends('layouts.shopkeeper')

@section('title', 'Orders — Nearbi Shopkeeper')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3"
         x-data="{
             pendingCount: @js($orders instanceof \Illuminate\Pagination\AbstractPaginator ? $orders->where('status', 'pending')->count() : 0),
             init() {
                 setInterval(async () => {
                     if (document.hidden || !window.http) return;
                     const res = await window.http.get(@js(route('shopkeeper.orders.poll')));
                     if (!res.ok) return;
                     const next = res.data?.pending_count ?? 0;
                     if (next > this.pendingCount) {
                         $store.toast.info(@js(__('messages.order.new_received')), {
                             label: 'Refresh',
                             onClick: () => window.location.reload()
                         });
                     }
                     this.pendingCount = next;
                 }, 20000);
             }
         }">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Shop Orders</h1>
            <p class="text-sm text-slate-500">Confirm, prepare, deliver, or reject orders without leaving the page</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Order #</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr x-data="{
                            status: @js($order->status),
                            orderType: @js($order->type),
                            rejecting: false,
                            reason: '',
                            busy: false,
                            nextStatus() {
                                const map = {
                                    pending: 'confirmed',
                                    confirmed: 'preparing',
                                    preparing: 'ready',
                                    ready: this.orderType === 'delivery' ? 'out_for_delivery' : 'delivered',
                                    out_for_delivery: 'delivered',
                                };
                                return map[this.status] || null;
                            },
                            labelFor(s) {
                                return s ? s.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) : '';
                            },
                            async advanceStatus() {
                                const next = this.nextStatus();
                                if (!next || this.busy) return;
                                const prev = this.status;
                                this.status = next;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('shopkeeper.orders.status', $order)), { status: next });
                                this.busy = false;
                                if (!res.ok) {
                                    this.status = prev;
                                    $store.toast.error(res.message || 'Could not update order status.');
                                    return;
                                }
                                this.status = res.data?.status || next;
                                $store.toast.success(res.message);
                            },
                            async submitReject() {
                                if (!this.reason.trim() || this.busy) return;
                                const ok = await $store.confirm.ask({
                                    title: 'Reject this order?',
                                    message: 'Reject order #{{ $order->order_number }}? The customer will be notified and stock will be restored.',
                                    confirmLabel: 'Reject Order',
                                    cancelLabel: 'Cancel',
                                    tone: 'danger'
                                });
                                if (!ok) return;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('shopkeeper.orders.reject', $order)), { reason: this.reason.trim() });
                                this.busy = false;
                                if (!res.ok) {
                                    $store.toast.error(res.message || 'Could not reject order.');
                                    return;
                                }
                                this.status = res.data?.status || 'rejected';
                                this.rejecting = false;
                                $store.toast.success(res.message);
                            }
                        }">
                        <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $order->order_number }}</td>
                        <td class="px-4 py-3">{{ $order->customer?->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            @foreach ($order->items as $item)
                                <div>{{ $item->quantity }}x {{ $item->product_name }}</div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 font-medium">₹{{ number_format($order->total_amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <span :class="{
                                      'bg-emerald-50 text-emerald-700': status === 'delivered',
                                      'bg-rose-50 text-rose-700': status === 'rejected' || status === 'cancelled',
                                      'bg-amber-50 text-amber-800': status === 'pending',
                                      'bg-blue-50 text-[#2874F0]': !['delivered','rejected','cancelled','pending'].includes(status)
                                  }"
                                  class="px-2 py-0.5 text-xs font-semibold rounded-full"
                                  x-text="labelFor(status)">
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <template x-if="nextStatus()">
                                <form method="POST" action="{{ route('shopkeeper.orders.status', $order) }}"
                                      @submit.prevent="advanceStatus()" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" :value="nextStatus()">
                                    <button type="submit" :disabled="busy"
                                            class="px-2.5 py-1 text-xs bg-emerald-600 text-white rounded hover:bg-emerald-700 disabled:opacity-50"
                                            x-text="busy ? 'Updating...' : ('Mark ' + labelFor(nextStatus()))"></button>
                                </form>
                            </template>

                            <template x-if="['pending', 'confirmed'].includes(status)">
                                <span class="inline">
                                    <button type="button" @click="rejecting = !rejecting"
                                            class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 rounded hover:bg-rose-100">
                                        Reject
                                    </button>
                                    <div x-show="rejecting" x-cloak style="display: none;" class="mt-2 text-left">
                                        <form method="POST" action="{{ route('shopkeeper.orders.reject', $order) }}"
                                              @submit.prevent="submitReject()" class="flex gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="reason" x-model="reason" placeholder="Reason..." required class="flex-1 px-2 py-1 text-xs border rounded">
                                            <button type="submit" :disabled="busy" class="px-2 py-1 text-xs bg-rose-600 text-white rounded disabled:opacity-50">Confirm</button>
                                        </form>
                                    </div>
                                </span>
                            </template>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No orders yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($orders, 'links'))
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
