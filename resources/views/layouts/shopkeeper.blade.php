<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="login-url" content="{{ route('shopkeeper.login') }}">
    <title>@yield('title', 'Nearbi Seller Hub')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/nearbi-logo.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    @endif
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/focus@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#FFFFFF] text-slate-900 min-h-screen lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row" x-data="{ mobileNavOpen: false }">

    @php
        $userShop = auth()->user()?->shop;
        $pendingOrdersBadge = $userShop ? $userShop->orders()->where('status', 'pending')->count() : 0;
    @endphp

    <!-- Mobile Top Bar -->
    <div class="lg:hidden flex items-center justify-between px-4 h-14 border-b border-slate-200 bg-[#F8F9FB] sticky top-0 z-30">
        <a href="{{ route('shopkeeper.dashboard') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-6 h-7 object-contain">
            <span class="font-bold text-base text-slate-900">Nearbi Seller</span>
        </a>
        <button type="button" @click="mobileNavOpen = !mobileNavOpen" aria-label="Toggle sidebar"
                class="p-2 rounded-lg text-slate-600 hover:bg-slate-200/60">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Mobile Backdrop -->
    <div x-show="mobileNavOpen" @click="mobileNavOpen = false" style="display: none;"
         class="lg:hidden fixed inset-0 bg-slate-900/40 z-40"></div>

    <!-- Clean Light Sidebar (Fixed Height — Independent of Main Scroll) -->
    <aside :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:static inset-y-0 left-0 z-50 w-60 lg:w-64 lg:h-full bg-[#F7F8FA] border-r border-slate-200/80 flex-shrink-0 flex flex-col transition-transform duration-200">
        <div class="px-5 h-16 flex items-center justify-between border-b border-slate-200/70">
            <a href="{{ route('shopkeeper.dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center shadow-xs">
                    <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-5 h-6 object-contain">
                </div>
                <span class="text-base font-bold tracking-tight text-slate-900">Nearbi Seller</span>
            </a>
            <button type="button" @click="mobileNavOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>

        <div class="flex-1 px-3.5 py-5 space-y-6 overflow-y-auto">
            <!-- Main Menu -->
            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Main Menu</div>
                <nav class="space-y-1 text-[13px]">
                    <a href="{{ route('shopkeeper.dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('shopkeeper.dashboard') ? 'bg-[#2874F0] text-white font-semibold' : 'text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121]' }}">
                        <i data-lucide="layout-grid" class="w-4 h-4 shrink-0"></i>
                        <span>Overview</span>
                    </a>
                    <a href="{{ route('shopkeeper.ads') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('shopkeeper.ads*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121]' }}">
                        <i data-lucide="megaphone" class="w-4 h-4 shrink-0"></i>
                        <span>Shop Ads</span>
                    </a>
                    <a href="{{ route('shopkeeper.listings') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('shopkeeper.listings*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121]' }}">
                        <i data-lucide="tag" class="w-4 h-4 shrink-0"></i>
                        <span>Products</span>
                    </a>
                    <a href="{{ route('shopkeeper.upload') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('shopkeeper.upload*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121]' }}">
                        <i data-lucide="upload-cloud" class="w-4 h-4 shrink-0"></i>
                        <span>Bulk Upload</span>
                    </a>
                    <a href="{{ route('shopkeeper.subscribe') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-lg transition {{ request()->routeIs('shopkeeper.subscribe*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121]' }}">
                        <span class="flex items-center gap-3">
                            <i data-lucide="line-chart" class="w-4 h-4 shrink-0"></i>
                            <span>Price Compare</span>
                        </span>
                        @if ($userShop && $userShop->hasActivePriceCompareSubscription())
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-[#388E3C]">PRO</span>
                        @endif
                    </a>
                    <a href="{{ route('shopkeeper.dashboard') }}#store-settings"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-[#212121]/80 hover:bg-[#E0E0E0]/40 hover:text-[#212121] transition">
                        <i data-lucide="map-pin" class="w-4 h-4 shrink-0"></i>
                        <span>Store &amp; Map Pin</span>
                    </a>
                </nav>
            </div>

            <!-- Sales Channel -->
            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sales Channel</div>
                <nav class="space-y-1 text-[13px]">
                    <a href="{{ $userShop && $userShop->is_verified ? route('web.shop', $userShop) : route('web.home') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-200/40 hover:text-slate-900 transition">
                        <i data-lucide="store" class="w-4 h-4 shrink-0"></i>
                        <span>Online store</span>
                    </a>
                    <a href="{{ route('web.search') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-200/40 hover:text-slate-900 transition">
                        <i data-lucide="compass" class="w-4 h-4 shrink-0"></i>
                        <span>Live Map Search</span>
                    </a>
                    @if ($userShop)
                        <button type="button"
                                onclick="window.shareNearbiShop(@js(route('web.shop', $userShop)), @js($userShop->name), this)"
                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[#2874F0] bg-[#F0F5FF] hover:bg-blue-100/70 font-medium transition text-left">
                            <i data-lucide="share-2" class="w-4 h-4 shrink-0"></i>
                            <span>Share Shop Link</span>
                        </button>
                    @endif
                </nav>
            </div>
        </div>

        <div class="p-4 border-t border-slate-200/80 text-xs space-y-2.5 bg-[#F3F4F6]">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()->name ?? 'SK', 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <div class="font-semibold text-slate-900 truncate">{{ auth()->user()->name ?? 'Shopkeeper' }}</div>
                    <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('shopkeeper.logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-semibold transition">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="flex-1 bg-[#F1F3F6] p-4 sm:p-6 lg:p-8 overflow-y-auto">
        <!-- Persistent Offline Banner -->
        <div x-data="{ offline: typeof navigator !== 'undefined' ? !navigator.onLine : false }"
             @online.window="offline = false"
             @offline.window="offline = true"
             x-show="offline"
             x-cloak
             style="display: none;"
             role="status"
             class="mb-4 p-3 rounded-[4px] bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm font-medium">
            You're offline. Changes will not be saved until your connection returns.
        </div>

        <x-toast-stack />

        @yield('content')
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        document.addEventListener('alpine:initialized', () => {
            const toast = window.Alpine?.store('toast');
            if (!toast) return;
            @if (session('success') || session('status'))
                toast.success(@js(session('success') ?? session('status')));
            @endif
            @if ($errors->any())
                toast.error(@js($errors->first()));
            @endif
        });

        window.shareNearbiShop = async function (url, shopName, btnEl) {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: shopName + ' on Nearbi',
                        text: 'Check live shelf stock and local prices at ' + shopName + ' on Nearbi!',
                        url: url,
                    });
                    return;
                } catch (_) {}
            }

            try {
                await navigator.clipboard?.writeText(url);
                window.Alpine?.store('toast')?.success('Shop link copied to clipboard.');
                if (btnEl) {
                    const label = btnEl.querySelector('span') || btnEl;
                    const prev = label.textContent;
                    label.textContent = 'Link Copied!';
                    setTimeout(() => { label.textContent = prev; }, 1800);
                }
            } catch (_) {
                window.Alpine?.store('toast')?.info('Share link: ' + url);
            }
        };
    </script>
</body>
</html>
