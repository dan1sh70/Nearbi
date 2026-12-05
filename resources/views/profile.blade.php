@extends('layouts.web')

@section('title', 'Profile & Account Settings — Nearbi')

@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush

@section('content')
    <main class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-8 py-8 flex flex-col gap-8"
          x-data="profileApp()" x-init="init()">

        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h1 class="font-headline text-3xl font-bold text-light-on-surface">Account settings</h1>
                <p class="text-sm text-light-on-surface-variant">Manage your profile, saved addresses, and alerts.</p>
            </div>
            <a href="{{ route('web.search') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-light-primary hover:underline">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to search</span>
            </a>
        </div>

        <!-- Skeleton loading while fetching profile -->
        <div x-show="loading" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start animate-pulse" aria-busy="true">
            <div class="lg:col-span-3 flex flex-col gap-3">
                <div class="h-20 rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60"></div>
                <div class="h-11 rounded-lg bg-light-surface-container"></div>
                <div class="h-11 rounded-lg bg-light-surface-container"></div>
            </div>
            <div class="lg:col-span-9 h-64 rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60"></div>
        </div>

        <div x-show="!loading && !loggedIn" class="max-w-md mx-auto w-full rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-8 flex flex-col gap-4">
            <h2 class="font-headline text-xl font-bold text-light-on-surface">Sign in to your Nearbi account</h2>
            <p class="text-xs text-light-on-surface-variant">Demo customer: <code>customer@nearbi.com</code> / <code>Customer@1234</code></p>
            <template x-if="error">
                <div class="p-3 rounded-lg bg-light-error-container text-light-on-error-container text-xs" x-text="error"></div>
            </template>
            <form @submit.prevent="login()" class="flex flex-col gap-3">
                <input type="email" x-model="loginEmail" required placeholder="Email" class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                <input type="password" x-model="loginPassword" required placeholder="Password" class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                <button type="submit" class="py-2.5 rounded-full bg-light-primary text-light-on-primary text-sm font-semibold hover:bg-light-primary-container">
                    Sign in
                </button>
            </form>
        </div>

        <div x-show="loggedIn" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <aside class="lg:col-span-3 flex flex-col gap-4">
                <div class="flex items-center gap-3 p-4 rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60">
                    <div class="w-12 h-12 rounded-full bg-light-primary text-light-on-primary flex items-center justify-center font-headline text-lg font-bold shrink-0"
                         x-text="(user.name || 'U').slice(0, 2).toUpperCase()"></div>
                    <div class="min-w-0">
                        <div class="font-title text-base font-semibold text-light-on-surface truncate" x-text="user.name"></div>
                        <div class="text-xs text-light-on-surface-variant truncate" x-text="user.email"></div>
                    </div>
                </div>

                <nav class="flex flex-col gap-1">
                    <button type="button" @click="tab = 'profile'"
                            class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-semibold text-left transition"
                            :class="tab === 'profile' ? 'bg-light-primary/10 text-light-primary' : 'text-light-on-surface-variant hover:bg-light-surface-container-low'">
                        <span>Profile &amp; neighbourhood</span>
                    </button>
                    <button type="button" @click="tab = 'addresses'"
                            class="flex items-center justify-between px-4 py-3 rounded-lg text-sm font-semibold text-left transition"
                            :class="tab === 'addresses' ? 'bg-light-primary/10 text-light-primary' : 'text-light-on-surface-variant hover:bg-light-surface-container-low'">
                        <span>Saved addresses</span>
                        <span class="px-2 py-0.5 rounded-full bg-light-surface-container text-xs" x-text="addresses.length"></span>
                    </button>
                    <button type="button" @click="logout()"
                            class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-semibold text-left text-light-error hover:bg-light-error-container/30 transition">
                        <span>Sign out</span>
                    </button>
                </nav>
            </aside>

            <div class="lg:col-span-9 flex flex-col gap-6">
                <section x-show="tab === 'profile'" class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-6 sm:p-8 flex flex-col gap-6">
                    <div class="border-b border-light-surface-container pb-4 flex items-center justify-between">
                        <div>
                            <h2 class="font-headline text-xl font-bold text-light-on-surface">Personal details</h2>
                            <p class="text-xs text-light-on-surface-variant">Used when reserving items or placing pickup orders.</p>
                        </div>
                        <span x-show="savedMsg" class="text-xs font-semibold text-in-stock" x-text="savedMsg"></span>
                    </div>

                    <form @submit.prevent="saveProfile()" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <label class="flex flex-col gap-1">
                            <span class="text-xs font-semibold text-light-on-surface">Full name</span>
                            <input type="text" x-model="user.name" required class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-xs font-semibold text-light-on-surface">Mobile number</span>
                            <input type="tel" x-model="user.phone" class="rounded px-3 py-2 border border-light-outline-variant text-sm">
                        </label>
                        <div class="md:col-span-2 flex justify-end pt-3 border-t border-light-surface-container">
                            <button type="submit" class="px-6 py-2 rounded-full bg-light-primary text-light-on-primary text-sm font-semibold hover:bg-light-primary-container">
                                Save changes
                            </button>
                        </div>
                    </form>
                </section>

                <section x-show="tab === 'addresses'" class="rounded-xl bg-light-surface-container-lowest border border-light-outline-variant/60 p-6 sm:p-8 flex flex-col gap-4">
                    <h2 class="font-headline text-xl font-bold text-light-on-surface border-b border-light-surface-container pb-4">Saved addresses</h2>
                    <template x-if="addresses.length === 0">
                        <p class="text-sm text-light-on-surface-variant">No saved addresses yet.</p>
                    </template>
                    <template x-for="addr in addresses" :key="addr.id">
                        <div class="py-3 border-b border-light-surface-container last:border-0 flex items-center justify-between gap-4">
                            <div>
                                <span class="font-title text-sm font-semibold text-light-on-surface" x-text="addr.label"></span>
                                <p class="text-xs text-light-on-surface-variant" x-text="addr.address + (addr.city ? ', ' + addr.city : '')"></p>
                            </div>
                            <span x-show="addr.is_default" class="px-2.5 py-0.5 rounded-full bg-in-stock-container text-on-in-stock-container text-xs font-semibold">Default</span>
                        </div>
                    </template>
                </section>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
<script>
    function profileApp() {
        return {
            tab: 'profile',
            loading: true,
            loggedIn: false,
            loginEmail: 'customer@nearbi.com',
            loginPassword: 'Customer@1234',
            error: null,
            savedMsg: '',
            user: {},
            addresses: [],
            async init() {
                const token = localStorage.getItem('nearbi_web_token');
                if (!token) {
                    this.loading = false;
                    return;
                }
                await this.loadProfile(token);
            },
            async login() {
                this.error = null;
                const res = await fetch('/api/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ email: this.loginEmail, password: this.loginPassword }),
                });
                const json = await res.json();
                if (!res.ok) {
                    this.error = json.message || 'Sign in failed';
                    return;
                }
                localStorage.setItem('nearbi_web_token', json.token);
                await this.loadProfile(json.token);
            },
            async loadProfile(token) {
                this.loading = true;
                try {
                    const [meRes, addrRes] = await Promise.all([
                        fetch('/api/auth/me', { headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' } }),
                        fetch('/api/customer/addresses', { headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' } }),
                    ]);
                    if (!meRes.ok) {
                        localStorage.removeItem('nearbi_web_token');
                        this.loggedIn = false;
                        return;
                    }
                    const meJson = await meRes.json();
                    this.user = meJson.user || {};
                    if (addrRes.ok) {
                        const addrJson = await addrRes.json();
                        this.addresses = addrJson.data || [];
                    }
                    this.loggedIn = true;
                } finally {
                    this.loading = false;
                }
            },
            async saveProfile() {
                const token = localStorage.getItem('nearbi_web_token');
                const res = await fetch('/api/auth/me', {
                    method: 'PUT',
                    headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ name: this.user.name, phone: this.user.phone }),
                });
                if (res.ok) {
                    this.savedMsg = 'Saved ✓';
                    setTimeout(() => { this.savedMsg = ''; }, 2000);
                }
            },
            logout() {
                localStorage.removeItem('nearbi_web_token');
                this.loggedIn = false;
                this.user = {};
            }
        };
    }
</script>
@endpush
