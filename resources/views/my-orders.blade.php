@extends('layouts.web')

@section('title', 'My Orders & Pickups — Nearbi')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-8 py-8 flex flex-col gap-8"
          x-data="myOrdersApp()" x-init="init()">

        <div class="flex items-end justify-between gap-4 flex-wrap">
            <div>
                <h1 class="font-headline text-3xl font-bold text-light-on-surface">My pickups &amp; orders</h1>
                <p class="text-sm text-light-on-surface-variant">Track reserved items ready for walk-in pickup or delivery at nearby shops.</p>
            </div>

            <div x-show="loggedIn" class="flex items-center gap-2">
                <button type="button" @click="tab = 'active'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition"
                        :class="tab === 'active' ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface'">
                    Active (<span x-text="activeOrders.length"></span>)
                </button>
                <button type="button" @click="tab = 'past'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition"
                        :class="tab === 'past' ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface'">
                    Completed (<span x-text="pastOrders.length"></span>)
                </button>
            </div>
        </div>

        <!-- Skeleton loading while fetching orders -->
        <div x-show="loading" class="flex flex-col gap-5" aria-busy="true">
            <template x-for="n in [1, 2]" :key="n">
                <div class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-6 flex flex-col gap-4 animate-pulse">
                    <div class="flex items-center justify-between pb-4 border-b border-light-surface-container">
                        <div class="flex gap-3">
                            <div class="h-6 w-28 rounded-full bg-light-surface-container-high"></div>
                            <div class="h-6 w-24 rounded-full bg-light-surface-container"></div>
                        </div>
                        <div class="h-5 w-16 rounded-full bg-light-surface-container-high"></div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col gap-2">
                            <div class="h-4 w-44 rounded-full bg-light-surface-container-high"></div>
                            <div class="h-3 w-64 rounded-full bg-light-surface-container"></div>
                        </div>
                        <div class="h-8 w-28 rounded-full bg-light-surface-container-high"></div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Sign-in prompt if not authenticated -->
        <div x-show="!loading && !loggedIn" class="max-w-md mx-auto w-full rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-8 flex flex-col gap-4">
            <h2 class="font-headline text-xl font-bold text-light-on-surface">Sign in to view your orders</h2>
            <p class="text-xs text-light-on-surface-variant">Demo customer: <code>customer@nearbi.com</code> / <code>Customer@1234</code></p>
            <template x-if="error">
                <div class="p-3 rounded-lg bg-light-error-container text-light-on-error-container text-xs" x-text="error"></div>
            </template>
            <form @submit.prevent="login()" class="flex flex-col gap-3">
                <input type="email" x-model="email" required placeholder="Email" class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                <input type="password" x-model="password" required placeholder="Password" class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                <button type="submit" class="py-2.5 rounded-full bg-light-primary text-light-on-primary text-sm font-semibold hover:bg-light-primary-container">
                    Sign in
                </button>
            </form>
        </div>

        <!-- Active Orders -->
        <section x-show="loggedIn && tab === 'active'" class="flex flex-col gap-5">
            <template x-if="activeOrders.length === 0">
                <div class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-8 text-center text-sm text-light-on-surface-variant">
                    No active orders. <a href="{{ route('web.search') }}" class="text-light-primary font-semibold hover:underline">Search nearby shops →</a>
                </div>
            </template>
            <template x-for="order in activeOrders" :key="order.id">
                <div class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-6 flex flex-col gap-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap border-b border-light-surface-container pb-4">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold"
                                  :class="order.status === 'ready' ? 'bg-in-stock-container text-on-in-stock-container' : 'bg-limited-container text-on-limited-container'"
                                  x-text="order.status.replaceAll('_', ' ')"></span>
                            <span class="font-mono text-xs text-light-on-surface-variant" x-text="'Order #' + order.order_number"></span>
                        </div>
                        <span class="font-title text-base font-bold text-light-on-surface tabular-nums" x-text="'₹' + order.total_amount"></span>
                    </div>
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <div class="font-title text-base font-semibold text-light-on-surface" x-text="order.shop?.name"></div>
                            <div class="text-xs text-light-on-surface-variant" x-text="(order.items || []).map(i => i.quantity + 'x ' + i.product_name).join(', ')"></div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="'/shops/' + order.shop_id" class="px-4 py-1.5 rounded-full border border-light-outline-variant text-xs font-semibold text-light-on-surface hover:bg-light-surface-container-low">View shop</a>
                            <a :href="order.shop?.directions_url" target="_blank" class="px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary text-xs font-semibold hover:bg-light-primary-container">Directions</a>
                        </div>
                    </div>
                </div>
            </template>
        </section>

        <!-- Completed Orders -->
        <section x-show="loggedIn && tab === 'past'" class="flex flex-col gap-5">
            <template x-for="order in pastOrders" :key="order.id">
                <div class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-6 flex items-center justify-between gap-4 flex-wrap">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant text-xs font-semibold" x-text="order.status"></span>
                        <span class="ml-2 font-mono text-xs text-light-on-surface-variant" x-text="'#' + order.order_number"></span>
                        <div class="font-title text-base font-semibold text-light-on-surface mt-1" x-text="order.shop?.name"></div>
                        <div class="text-xs text-light-on-surface-variant tabular-nums" x-text="'₹' + order.total_amount"></div>
                    </div>
                    <a :href="'/shops/' + order.shop_id" class="px-4 py-1.5 rounded-full border border-light-outline-variant text-xs font-semibold text-light-on-surface">View shop</a>
                </div>
            </template>
        </section>
    </main>
@endsection

@push('scripts')
<script>
    function myOrdersApp() {
        return {
            tab: 'active',
            loading: true,
            loggedIn: false,
            email: 'customer@nearbi.com',
            password: 'Customer@1234',
            error: null,
            orders: [],
            get activeOrders() {
                return this.orders.filter(o => !['delivered', 'cancelled', 'rejected'].includes(o.status));
            },
            get pastOrders() {
                return this.orders.filter(o => ['delivered', 'cancelled', 'rejected'].includes(o.status));
            },
            async init() {
                const token = localStorage.getItem('nearbi_web_token');
                if (!token) {
                    this.loading = false;
                    return;
                }
                await this.fetchOrders(token);
            },
            async login() {
                this.error = null;
                const res = await fetch('/api/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ email: this.email, password: this.password }),
                });
                const json = await res.json();
                if (!res.ok) {
                    this.error = json.message || 'Sign in failed';
                    return;
                }
                localStorage.setItem('nearbi_web_token', json.token);
                await this.fetchOrders(json.token);
            },
            async fetchOrders(token) {
                this.loading = true;
                try {
                    const res = await fetch('/api/customer/orders', {
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' },
                    });
                    if (!res.ok) {
                        localStorage.removeItem('nearbi_web_token');
                        this.loggedIn = false;
                        return;
                    }
                    const json = await res.json();
                    this.orders = json.data || [];
                    this.loggedIn = true;
                } finally {
                    this.loading = false;
                }
            }
        };
    }
</script>
@endpush
