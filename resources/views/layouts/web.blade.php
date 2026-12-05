<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nearbi — Shop Locally at Best Prices')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/nearbi-logo.svg') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        globalThis.tailwind = globalThis.tailwind || {};
        globalThis.tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'fk-blue': '#2874F0',
                        'fk-blue-dark': '#1E5BC6',
                        'fk-yellow': '#FFE500',
                        'fk-orange': '#FB641B',
                        'fk-green': '#388E3C',
                        'fk-bg': '#F1F3F6',
                        'fk-ink': '#212121',
                        'fk-muted': '#878787',
                        'fk-border': '#E0E0E0',
                        'fk-footer': '#172337',
                        'deal': '#BA0035',
                        'deal-container': '#FFEDEC',
                        'on-deal-container': '#68001A',
                        'in-stock': '#388E3C',
                        'in-stock-container': '#E8F5E9',
                        'on-in-stock-container': '#1B5E20',
                        'limited': '#B45309',
                        'limited-container': '#FEF3C7',
                        'on-limited-container': '#78350F',
                        'out-of-stock-container': '#F4F4F5',
                        'on-out-of-stock-container': '#27272A',
                        'open-now': '#2874F0',
                        'closed': '#C62828',
                        'light-primary': '#2874F0',
                        'light-on-primary': '#FFFFFF',
                        'light-primary-container': '#1E5BC6',
                        'light-surface': '#F1F3F6',
                        'light-surface-container-lowest': '#FFFFFF',
                        'light-surface-container-low': '#F5F7FA',
                        'light-surface-container': '#EAECEF',
                        'light-surface-container-high': '#E0E0E0',
                        'light-on-surface': '#212121',
                        'light-surface-variant': '#F0F5FF',
                        'light-on-surface-variant': '#878787',
                        'light-outline-variant': '#E0E0E0',
                        'light-error': '#C62828',
                        'light-error-container': '#FFEBEE',
                        'light-on-error-container': '#B71C1C',
                    },
                    fontFamily: {
                        'display': ['"Inter"', 'sans-serif'],
                        'headline': ['"Inter"', 'sans-serif'],
                        'title': ['"Inter"', 'sans-serif'],
                        'body': ['"Inter"', 'sans-serif'],
                        'label': ['"Inter"', 'sans-serif'],
                        'mono': ['"JetBrains Mono"', 'monospace'],
                    },
                },
            },
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('head')
</head>
<body class="bg-fk-bg text-fk-ink font-body antialiased min-h-screen flex flex-col">

    <!-- Flipkart-Style Crisp White Top Header -->
    <header class="sticky top-0 z-40 bg-white border-b border-fk-border shadow-[0_1px_3px_0_rgba(0,0,0,0.06)]">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4 sm:gap-6">
            <!-- Brand Logo + Wordmark -->
            <a href="{{ route('web.home') }}" class="flex items-center gap-2 shrink-0 group">
                <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-8 h-9 object-contain">
                <div class="flex flex-col leading-none">
                    <span class="text-[22px] font-extrabold tracking-tight text-fk-ink">Nearbi</span>
                    <span class="text-[10px] font-semibold italic text-fk-muted flex items-center gap-0.5">
                        Explore <span class="text-fk-orange">Local</span>
                    </span>
                </div>
            </a>

            <!-- Flipkart-Style Soft Blue Search Input with Live Autocomplete -->
            @hasSection('header_search')
                @yield('header_search')
            @else
                <div class="flex-1 max-w-2xl relative" x-data="{ q: @js(request('q', '')), items: [], open: false, async suggest() { if (this.q.trim().length < 2) { this.items = []; return; } try { const r = await fetch('/api/search/suggest?q=' + encodeURIComponent(this.q.trim())); const j = await r.json(); this.items = j.data || []; this.open = this.items.length > 0; } catch (_) {} } }">
                    <form action="{{ route('web.search') }}" method="GET" role="search"
                          class="flex items-center w-full h-10 rounded-lg bg-[#F0F5FF] px-3 gap-2.5 focus-within:ring-1 focus-within:ring-fk-blue focus-within:bg-white transition">
                        <i data-lucide="search" class="w-4 h-4 text-[#717478] shrink-0"></i>
                        <input type="search" name="q" x-model="q" @input.debounce.250ms="suggest()" @focus="open = items.length > 0"
                               placeholder="Search for Products, Brands and Nearby Shops"
                               class="w-full border-0 bg-transparent p-0 text-sm text-fk-ink placeholder:text-[#717478] focus:ring-0 focus:outline-none">
                    </form>
                    <div x-show="open && items.length > 0" @click.away="open = false" style="display:none;"
                         class="absolute left-0 right-0 mt-1 bg-white border border-fk-border rounded-[4px] shadow-lg z-50 overflow-hidden">
                        <template x-for="item in items" :key="item">
                            <a :href="'/search?q=' + encodeURIComponent(item)"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-fk-ink hover:bg-[#F0F5FF] border-b border-fk-border/50 last:border-0">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-fk-muted"></i>
                                <span x-text="item"></span>
                            </a>
                        </template>
                    </div>
                </div>
            @endif

            <!-- Right Utility Actions -->
            <nav aria-label="Primary navigation" class="flex items-center gap-3 sm:gap-5 shrink-0 text-sm font-medium text-fk-ink">
                <button type="button" id="header-location-btn"
                        class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-[4px] bg-[#F0F5FF] text-xs font-semibold text-fk-blue hover:bg-blue-100/70 transition">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                    <span id="header-location-label">Bengaluru</span>
                </button>

                <div class="relative group">
                    <a href="{{ route('web.profile') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[4px] hover:bg-fk-blue hover:text-white transition">
                        <i data-lucide="user-circle" class="w-4 h-4"></i>
                        <span>Account</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </a>
                    <div class="hidden group-hover:block absolute right-0 mt-0 w-48 bg-white border border-fk-border rounded-[4px] shadow-lg py-1 text-xs z-50">
                        <a href="{{ route('web.profile') }}" class="block px-4 py-2 text-fk-ink hover:bg-[#F0F5FF]">My Profile</a>
                        <a href="{{ route('web.orders') }}" class="block px-4 py-2 text-fk-ink hover:bg-[#F0F5FF]">Orders &amp; Pickups</a>
                        <a href="{{ route('shopkeeper.login') }}" class="block px-4 py-2 text-fk-ink hover:bg-[#F0F5FF]">Shopkeeper Portal</a>
                        <a href="{{ route('admin.login') }}" class="block px-4 py-2 text-fk-ink hover:bg-[#F0F5FF]">Admin Console</a>
                    </div>
                </div>

                <a href="{{ route('web.orders') }}"
                   class="hidden sm:inline-flex items-center gap-1.5 hover:text-fk-blue transition">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span>My Pickups</span>
                </a>

                <a href="{{ route('shopkeeper.login') }}"
                   class="hidden md:inline-flex items-center gap-1.5 hover:text-fk-blue transition">
                    <i data-lucide="store" class="w-4 h-4"></i>
                    <span>Become a Seller</span>
                </a>
            </nav>
        </div>
    </header>

    @yield('content')

    <!-- Flipkart-Style Dark Slate Footer (#172337) -->
    <footer class="bg-fk-footer text-white mt-auto">
        <div class="max-w-[1440px] mx-auto px-6 py-10 grid grid-cols-2 md:grid-cols-4 gap-8 text-xs">
            <div>
                <div class="text-[#878787] uppercase font-semibold tracking-wide mb-3 text-[11px]">About</div>
                <ul class="space-y-2">
                    <li><a href="{{ route('web.home') }}" class="hover:underline">Home</a></li>
                    <li><a href="{{ route('web.search', ['q' => 'Amul Butter']) }}" class="hover:underline">Nearby Shop Map</a></li>
                    <li><a href="{{ route('admin.login') }}" class="hover:underline">Admin Console</a></li>
                </ul>
            </div>
            <div>
                <div class="text-[#878787] uppercase font-semibold tracking-wide mb-3 text-[11px]">Customer</div>
                <ul class="space-y-2">
                    <li><a href="{{ route('web.orders') }}" class="hover:underline">My Pickups &amp; Orders</a></li>
                    <li><a href="{{ route('web.profile') }}" class="hover:underline">Account Settings</a></li>
                </ul>
            </div>
            <div>
                <div class="text-[#878787] uppercase font-semibold tracking-wide mb-3 text-[11px]">For Shops</div>
                <ul class="space-y-2">
                    <li><a href="{{ route('shopkeeper.login') }}" class="hover:underline">Seller Portal Login</a></li>
                    <li><a href="{{ route('shopkeeper.listings') }}" class="hover:underline">Manage Inventory</a></li>
                    <li><a href="{{ route('shopkeeper.orders') }}" class="hover:underline">Shop Orders</a></li>
                </ul>
            </div>
            <div>
                <div class="text-[#878787] uppercase font-semibold tracking-wide mb-3 text-[11px]">Hyperlocal Coverage</div>
                <p class="text-slate-300 leading-relaxed">
                    Nearbi connects you with verified local stores around your GPS location for live stock and best local prices.
                </p>
            </div>
        </div>
        <div class="border-t border-[#454D5E] py-4 text-center text-xs text-slate-400">
            © {{ date('Y') }} Nearbi.com · Hyperlocal Marketplace
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
    @stack('scripts')
</body>
</html>
