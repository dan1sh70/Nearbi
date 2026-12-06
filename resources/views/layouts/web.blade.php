<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Nearbi — Shop Locally at Best Prices')</title>
    @stack('meta')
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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('head')
</head>
<body class="bg-fk-bg text-fk-ink font-body antialiased min-h-screen flex flex-col pb-16 lg:pb-0">

    <!-- Flipkart-Style Crisp White Top Header -->
    <header class="sticky top-0 z-40 bg-white border-b border-fk-border shadow-[0_1px_3px_0_rgba(0,0,0,0.06)]">
        <div class="max-w-[1440px] mx-auto px-3 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3 sm:gap-6">
            <!-- Brand Logo + Wordmark -->
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('web.home') }}" class="hidden lg:flex items-center gap-2 group">
                    <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-8 h-9 object-contain">
                    <div class="flex flex-col leading-none">
                        <span class="text-[22px] font-extrabold tracking-tight text-fk-ink">Nearbi</span>
                        <span class="text-[10px] font-semibold italic text-fk-muted flex items-center gap-0.5">
                            Explore <span class="text-fk-orange">Local</span>
                        </span>
                    </div>
                </a>
                <div class="flex lg:hidden items-center gap-2">
                    <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-7 h-8 object-contain">
                    <div class="flex flex-col leading-none">
                        <span class="text-[19px] font-extrabold tracking-tight text-fk-ink">Nearbi</span>
                        <span class="text-[9px] font-semibold italic text-fk-muted flex items-center gap-0.5">
                            Explore <span class="text-fk-orange">Local</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Flipkart-Style Soft Blue Search Input (Desktop lg+ only; mobile/tablet use sticky bottom nav) -->
            <div class="hidden lg:block flex-1 max-w-2xl">
                @hasSection('header_search')
                    @yield('header_search')
                @else
                    <div class="relative" x-data="{ q: @js(request('q', '')), items: [], open: false, async suggest() { if (this.q.trim().length < 2) { this.items = []; return; } try { const r = await fetch('/api/search/suggest?q=' + encodeURIComponent(this.q.trim())); const j = await r.json(); this.items = j.data || []; this.open = this.items.length > 0; } catch (_) {} } }">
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
            </div>

            <!-- Right Utility Actions -->
            <nav aria-label="Primary navigation" class="flex items-center gap-3 sm:gap-5 shrink-0 text-sm font-medium text-fk-ink">
                <!-- Hamburger Menu Button (sm & md only) -->
                <button type="button" id="mobile-menu-open-btn" aria-label="Open navigation menu" onclick="window.nearbiOffcanvas?.open()"
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-[4px] text-fk-ink hover:bg-[#F0F5FF] hover:text-fk-blue transition">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>

                <button type="button" id="header-location-btn" onclick="window.nearbiLocationPicker?.open()"
                        class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-[4px] bg-[#F0F5FF] text-xs font-semibold text-fk-blue hover:bg-blue-100/70 transition max-w-[220px]">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0"></i>
                    <span id="header-location-label" class="truncate">Bengaluru</span>
                    <i data-lucide="chevron-down" class="w-3 h-3 shrink-0"></i>
                </button>

                <div class="hidden lg:block relative group">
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
                   class="hidden lg:inline-flex items-center gap-1.5 hover:text-fk-blue transition">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span>My Pickups</span>
                </a>

                <a href="{{ route('shopkeeper.login') }}"
                   class="hidden lg:inline-flex items-center gap-1.5 hover:text-fk-blue transition">
                    <i data-lucide="store" class="w-4 h-4"></i>
                    <span>Become a Seller</span>
                </a>
            </nav>
        </div>
    </header>

    <!-- Offcanvas Menu Drawer (sm & md screens) -->
    <div id="mobile-offcanvas-menu" class="hidden lg:hidden fixed inset-0 z-50">
        <div id="mobile-offcanvas-backdrop" onclick="window.nearbiOffcanvas?.close()" class="fixed inset-0 bg-slate-900/50 transition-opacity"></div>
        <aside aria-label="Mobile menu"
               class="fixed top-0 right-0 bottom-0 w-72 max-w-[85vw] bg-white shadow-2xl z-10 flex flex-col">
            <div class="px-4 py-3.5 border-b border-fk-border flex items-center justify-between bg-fk-blue text-white">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-6 h-7 object-contain bg-white rounded p-0.5">
                    <span class="font-bold text-base tracking-tight">Nearbi Menu</span>
                </div>
                <button type="button" onclick="window.nearbiOffcanvas?.close()" aria-label="Close menu"
                        class="p-1 rounded hover:bg-white/15 text-white text-xl leading-none">&times;</button>
            </div>

            <div class="p-4 space-y-4 overflow-y-auto flex-1">
                <!-- Location Selector inside Offcanvas -->
                <div class="p-3 rounded-[4px] bg-[#F0F5FF] border border-fk-blue/20 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-fk-muted">Your Location</div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 text-sm font-semibold text-fk-ink min-w-0">
                            <i data-lucide="map-pin" class="w-4 h-4 text-fk-blue shrink-0"></i>
                            <span id="offcanvas-location-label" class="truncate">Bengaluru</span>
                        </div>
                        <button type="button" onclick="window.nearbiOffcanvas?.close(); window.nearbiLocationPicker?.open();"
                                class="px-2.5 py-1 rounded-[2px] bg-fk-blue text-white text-xs font-semibold shrink-0 hover:bg-fk-blue-dark">
                            Change
                        </button>
                    </div>
                </div>

                <!-- Menu Links -->
                <div class="divide-y divide-fk-border/60 border border-fk-border rounded-[4px]">
                    <a href="{{ route('web.categories') }}"
                       class="flex items-center gap-3 px-3.5 py-3 text-sm font-medium text-fk-ink hover:bg-[#F0F5FF] transition">
                        <i data-lucide="layout-grid" class="w-4 h-4 text-fk-blue"></i>
                        <span>All Categories</span>
                    </a>
                    <a href="{{ route('web.orders') }}"
                       class="flex items-center gap-3 px-3.5 py-3 text-sm font-medium text-fk-ink hover:bg-[#F0F5FF] transition">
                        <i data-lucide="shopping-bag" class="w-4 h-4 text-fk-blue"></i>
                        <span>My Pickups &amp; Orders</span>
                    </a>
                    <a href="{{ route('shopkeeper.login') }}"
                       class="flex items-center gap-3 px-3.5 py-3 text-sm font-medium text-fk-ink hover:bg-[#F0F5FF] transition">
                        <i data-lucide="store" class="w-4 h-4 text-fk-blue"></i>
                        <span>Become a Seller (Shopkeeper Portal)</span>
                    </a>
                    <a href="{{ route('admin.login') }}"
                       class="flex items-center gap-3 px-3.5 py-3 text-sm font-medium text-fk-ink hover:bg-[#F0F5FF] transition">
                        <i data-lucide="shield" class="w-4 h-4 text-fk-muted"></i>
                        <span>Admin Console</span>
                    </a>
                </div>
            </div>
        </aside>
    </div>

    @yield('content')

    <!-- Flipkart-Style Utilitarian Dark Slate Footer (#172337) -->
    <footer class="bg-fk-footer text-white mt-auto">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-12 py-10 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-12 gap-8 text-xs">
            <div class="lg:col-span-2">
                <div class="text-[#878787] uppercase font-semibold tracking-wider mb-3 text-[11px]">About</div>
                <ul class="space-y-2 text-white/90 font-medium">
                    <li><a href="{{ route('web.home') }}" class="hover:underline">Home</a></li>
                    <li><a href="{{ route('web.search', ['q' => 'Amul Butter']) }}" class="hover:underline">Nearby Shop Map</a></li>
                    <li><a href="{{ route('admin.login') }}" class="hover:underline">Admin Console</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <div class="text-[#878787] uppercase font-semibold tracking-wider mb-3 text-[11px]">Customer</div>
                <ul class="space-y-2 text-white/90 font-medium">
                    <li><a href="{{ route('web.orders') }}" class="hover:underline">My Pickups &amp; Orders</a></li>
                    <li><a href="{{ route('web.profile') }}" class="hover:underline">Account Settings</a></li>
                    <li><button type="button" onclick="window.nearbiLocationPicker?.open()" class="hover:underline text-left">Set Location &amp; Radius</button></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <div class="text-[#878787] uppercase font-semibold tracking-wider mb-3 text-[11px]">For Sellers</div>
                <ul class="space-y-2 text-white/90 font-medium">
                    <li><a href="{{ route('shopkeeper.login') }}" class="hover:underline">Shopkeeper Login</a></li>
                    <li><a href="{{ route('shopkeeper.listings') }}" class="hover:underline">Manage Inventory</a></li>
                    <li><a href="{{ route('shopkeeper.orders') }}" class="hover:underline">Shop Orders</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <div class="text-[#878787] uppercase font-semibold tracking-wider mb-3 text-[11px]">Discover</div>
                <ul class="space-y-2 text-white/90 font-medium">
                    <li><a href="{{ route('web.search', ['sort' => 'price']) }}" class="hover:underline">Lowest Local Prices</a></li>
                    <li><a href="{{ route('web.search', ['sort' => 'distance']) }}" class="hover:underline">Closest Stores</a></li>
                </ul>
            </div>

            <div class="col-span-2 sm:col-span-4 lg:col-span-4 lg:border-l lg:border-[#454D5E] lg:pl-8 space-y-2">
                <div class="text-[#878787] uppercase font-semibold tracking-wider mb-2 text-[11px]">Nearbi Hyperlocal Marketplace</div>
                <p class="text-slate-300 leading-relaxed">
                    Nearbi connects shoppers with verified neighbourhood stores for live shelf stock, transparent price comparison, and fast walk-in pickup.
                </p>
                <p class="text-slate-400 pt-1">
                    Bengaluru, India · <span class="text-slate-300">support@nearbi.com</span>
                </p>
            </div>
        </div>

        <div class="border-t border-[#454D5E]">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-12 py-4 flex flex-wrap items-center justify-between gap-4 text-xs text-white/90">
                <div class="flex flex-wrap items-center gap-6">
                    <a href="{{ route('shopkeeper.login') }}" class="inline-flex items-center gap-1.5 hover:underline">
                        <i data-lucide="store" class="w-3.5 h-3.5 text-fk-yellow"></i>
                        <span>Become a Seller</span>
                    </a>
                    <a href="{{ route('web.search') }}" class="inline-flex items-center gap-1.5 hover:underline">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-fk-yellow"></i>
                        <span>Store Map</span>
                    </a>
                </div>
                <div class="text-slate-400">© {{ date('Y') }} Nearbi.com</div>
            </div>
        </div>
    </footer>

    <!-- Sticky Bottom Navigation (sm & md screens only) -->
    <nav id="mobile-bottom-nav" aria-label="Quick navigation"
         class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-fk-border shadow-[0_-2px_10px_rgba(0,0,0,0.08)]">
        <div class="grid grid-cols-4 h-14 max-w-md mx-auto">
            <a href="{{ route('web.home') }}"
               class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition {{ request()->routeIs('web.home') ? 'text-fk-blue' : 'text-fk-muted hover:text-fk-ink' }}">
                @if (request()->routeIs('web.home'))
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-fk-blue rounded-b"></span>
                @endif
                <i data-lucide="home" class="w-5 h-5"></i>
                <span>Home</span>
            </a>

            <a href="{{ route('web.categories') }}"
               class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition {{ request()->routeIs('web.categories') ? 'text-fk-blue' : 'text-fk-muted hover:text-fk-ink' }}">
                @if (request()->routeIs('web.categories'))
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-fk-blue rounded-b"></span>
                @endif
                <i data-lucide="layout-grid" class="w-5 h-5"></i>
                <span>Categories</span>
            </a>

            <a href="{{ route('web.search') }}"
               class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition {{ request()->routeIs('web.search') ? 'text-fk-blue' : 'text-fk-muted hover:text-fk-ink' }}">
                @if (request()->routeIs('web.search'))
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-fk-blue rounded-b"></span>
                @endif
                <i data-lucide="search" class="w-5 h-5"></i>
                <span>Search</span>
            </a>

            <a href="{{ route('web.profile') }}"
               class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition {{ request()->routeIs('web.profile') ? 'text-fk-blue' : 'text-fk-muted hover:text-fk-ink' }}">
                @if (request()->routeIs('web.profile'))
                    <span class="absolute top-0 inset-x-4 h-0.5 bg-fk-blue rounded-b"></span>
                @endif
                <i data-lucide="user-circle" class="w-5 h-5"></i>
                <span>Profile</span>
            </a>
        </div>
    </nav>

    <!-- Location Picker Modal -->
    <div id="location-picker-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-[4px] shadow-2xl border border-fk-border w-full max-w-xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-4 sm:px-5 py-3 border-b border-fk-border flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-fk-ink">Choose Your Location</h2>
                    <p class="text-[11px] sm:text-xs text-fk-muted">Search an area, use GPS, or click/drag the pin on the map</p>
                </div>
                <button type="button" onclick="window.nearbiLocationPicker.close()" class="text-fk-muted hover:text-fk-ink text-xl leading-none">&times;</button>
            </div>

            <div class="p-3 sm:p-4 space-y-3 overflow-y-auto">
                <div class="flex flex-col sm:flex-row gap-2">
                    <div class="flex gap-2 flex-1">
                        <div class="relative flex-1">
                            <input type="text" id="loc-search-input" placeholder="Search city, area or street..."
                                   class="w-full px-3 py-2 text-sm border border-fk-border rounded-[2px] focus:border-fk-blue focus:ring-1 focus:ring-fk-blue">
                            <div id="loc-search-results" class="hidden absolute left-0 right-0 mt-1 bg-white border border-fk-border rounded-[2px] shadow-lg z-50 max-h-44 overflow-y-auto text-xs"></div>
                        </div>
                        <button type="button" id="loc-search-btn"
                                class="px-3.5 py-2 bg-fk-blue text-white text-xs font-bold rounded-[2px] hover:bg-fk-blue-dark shrink-0">
                            Search
                        </button>
                    </div>
                    <button type="button" id="loc-gps-btn"
                            class="px-3 py-2 bg-[#F0F5FF] text-fk-blue border border-fk-blue/30 text-xs font-bold rounded-[2px] hover:bg-blue-100 whitespace-nowrap flex items-center justify-center gap-1">
                        <i data-lucide="crosshair" class="w-3.5 h-3.5"></i>
                        <span>Get My Location</span>
                    </button>
                </div>

                <div id="header-picker-map" class="w-full h-52 sm:h-60 rounded-[2px] border border-fk-border z-10"></div>

                <!-- Search Radius Selector -->
                <div class="p-3 rounded-[4px] bg-[#F8FAFC] border border-fk-border space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <label for="loc-radius-input" class="font-bold text-fk-ink uppercase tracking-wide text-[11px]">Search Radius</label>
                        <span id="loc-radius-preview" class="px-2 py-0.5 rounded bg-[#F0F5FF] text-fk-blue font-bold tabular-nums">5 km</span>
                    </div>
                    <input type="range" id="loc-radius-input" min="1" max="100" step="1" value="5"
                           class="w-full accent-[#2874F0] cursor-pointer">
                    <div class="flex items-center justify-between gap-1.5 flex-wrap">
                        @foreach ([2, 5, 10, 25, 50, 100] as $presetKm)
                            <button type="button" data-radius="{{ $presetKm }}"
                                    class="loc-radius-preset flex-1 min-w-[44px] py-1 rounded-[2px] border border-fk-border bg-white text-[11px] font-semibold text-fk-ink hover:border-fk-blue hover:text-fk-blue transition">
                                {{ $presetKm }} km
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2 pt-1">
                    <div class="text-xs text-fk-muted font-mono" id="loc-coords-preview"></div>
                    <div class="flex gap-2 justify-end">
                        <button type="button" onclick="window.nearbiLocationPicker.close()"
                                class="px-4 py-2 border border-fk-border rounded-[2px] text-xs font-semibold text-fk-ink">
                            Cancel
                        </button>
                        <button type="button" id="loc-apply-btn"
                                class="px-5 py-2 bg-fk-orange text-white rounded-[2px] text-xs font-bold hover:opacity-95">
                            Apply Location
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();

            const sessionLoc = @json(session('nearbi_location'));
            const defaultLat = {{ (float) config('nearbi.seed.center_lat', 12.9716) }};
            const defaultLng = {{ (float) config('nearbi.seed.center_lng', 77.5946) }};
            const defaultRadius = {{ (float) config('nearbi.discovery.default_radius_km', 5) }};
            let saved = null;
            try { saved = JSON.parse(localStorage.getItem('nearbi_user_location') || 'null'); } catch (_) {}

            let currentLat = saved?.lat ?? sessionLoc?.lat ?? defaultLat;
            let currentLng = saved?.lng ?? sessionLoc?.lng ?? defaultLng;
            let currentLabel = saved?.label ?? sessionLoc?.label ?? 'Bengaluru';
            let currentRadius = Number(saved?.radius ?? sessionLoc?.radius ?? defaultRadius) || 5;

            const labelEl = document.getElementById('header-location-label');
            const offcanvasLabelEl = document.getElementById('offcanvas-location-label');
            const radiusInput = document.getElementById('loc-radius-input');
            const radiusPreview = document.getElementById('loc-radius-preview');

            function updateLocationLabels() {
                const display = `${currentLabel} · ${currentRadius} km`;
                if (labelEl) labelEl.textContent = display;
                if (offcanvasLabelEl) offcanvasLabelEl.textContent = display;
                if (radiusInput) radiusInput.value = String(currentRadius);
                if (radiusPreview) radiusPreview.textContent = `${currentRadius} km`;
                document.querySelectorAll('.loc-radius-preset').forEach((btn) => {
                    const active = Number(btn.dataset.radius) === Number(currentRadius);
                    btn.classList.toggle('bg-fk-blue', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('border-fk-blue', active);
                    btn.classList.toggle('bg-white', !active);
                    btn.classList.toggle('text-fk-ink', !active);
                });
            }
            updateLocationLabels();

            async function persistLocationToServer(payload) {
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    await fetch('/location', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                        },
                        body: JSON.stringify(payload),
                    });
                } catch (_) {}
            }

            // If localStorage has a saved location that differs from session, sync session on load
            if (saved && (!sessionLoc || sessionLoc.lat !== saved.lat || sessionLoc.lng !== saved.lng || Number(sessionLoc.radius) !== Number(currentRadius))) {
                persistLocationToServer({ lat: currentLat, lng: currentLng, label: currentLabel, radius: currentRadius });
            }

            window.nearbiSyncLocation = async function (partial) {
                if (typeof partial.lat === 'number') currentLat = partial.lat;
                if (typeof partial.lng === 'number') currentLng = partial.lng;
                if (typeof partial.label === 'string' && partial.label.trim()) currentLabel = partial.label.trim();
                if (typeof partial.radius === 'number') currentRadius = partial.radius;
                const payload = { lat: currentLat, lng: currentLng, label: currentLabel, radius: currentRadius };
                localStorage.setItem('nearbi_user_location', JSON.stringify(payload));
                updateLocationLabels();
                await persistLocationToServer(payload);
            };

            const offcanvasEl = document.getElementById('mobile-offcanvas-menu');
            window.nearbiOffcanvas = {
                open() { offcanvasEl?.classList.remove('hidden'); },
                close() { offcanvasEl?.classList.add('hidden'); }
            };

            const modal = document.getElementById('location-picker-modal');
            const preview = document.getElementById('loc-coords-preview');
            const resultsBox = document.getElementById('loc-search-results');
            const searchInput = document.getElementById('loc-search-input');
            let pickerMap = null;
            let pickerMarker = null;
            let pickerCircle = null;

            function updatePreview() {
                if (preview) preview.textContent = `${Number(currentLat).toFixed(5)}, ${Number(currentLng).toFixed(5)} · ${currentRadius} km`;
                updateLocationLabels();
            }

            function syncMapPin() {
                if (pickerMarker && pickerMap) {
                    pickerMarker.setLatLng([currentLat, currentLng]);
                    if (pickerCircle) {
                        pickerCircle.setLatLng([currentLat, currentLng]);
                        pickerCircle.setRadius(currentRadius * 1000);
                    }
                    pickerMap.setView([currentLat, currentLng], currentRadius >= 60 ? 9 : (currentRadius >= 30 ? 10 : (currentRadius >= 15 ? 11 : (currentRadius >= 8 ? 12 : 13))));
                }
                updatePreview();
            }

            window.nearbiLocationPicker = {
                open() {
                    modal.classList.remove('hidden');
                    updateLocationLabels();
                    if (!pickerMap) {
                        pickerMap = L.map('header-picker-map').setView([currentLat, currentLng], 13);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap contributors',
                            maxZoom: 19,
                        }).addTo(pickerMap);
                        pickerCircle = L.circle([currentLat, currentLng], {
                            radius: currentRadius * 1000,
                            color: '#2874F0',
                            fillColor: '#2874F0',
                            fillOpacity: 0.1,
                            weight: 1.5,
                        }).addTo(pickerMap);
                        pickerMarker = L.marker([currentLat, currentLng], { draggable: true }).addTo(pickerMap);
                        pickerMarker.on('dragend', () => {
                            const p = pickerMarker.getLatLng();
                            currentLat = Number(p.lat.toFixed(6));
                            currentLng = Number(p.lng.toFixed(6));
                            currentLabel = `${currentLat.toFixed(3)}, ${currentLng.toFixed(3)}`;
                            syncMapPin();
                        });
                        pickerMap.on('click', (e) => {
                            currentLat = Number(e.latlng.lat.toFixed(6));
                            currentLng = Number(e.latlng.lng.toFixed(6));
                            currentLabel = `${currentLat.toFixed(3)}, ${currentLng.toFixed(3)}`;
                            syncMapPin();
                        });
                    } else {
                        setTimeout(() => pickerMap.invalidateSize(), 100);
                        syncMapPin();
                    }
                    updatePreview();
                },
                close() {
                    modal.classList.add('hidden');
                    resultsBox.classList.add('hidden');
                }
            };

            radiusInput?.addEventListener('input', (e) => {
                currentRadius = Number(e.target.value) || 5;
                syncMapPin();
            });
            document.querySelectorAll('.loc-radius-preset').forEach((btn) => {
                btn.addEventListener('click', () => {
                    currentRadius = Number(btn.dataset.radius) || 5;
                    syncMapPin();
                });
            });

            document.getElementById('loc-gps-btn')?.addEventListener('click', () => {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition((pos) => {
                    currentLat = Number(pos.coords.latitude.toFixed(6));
                    currentLng = Number(pos.coords.longitude.toFixed(6));
                    currentLabel = 'My GPS Location';
                    syncMapPin();
                });
            });

            async function searchPlaces() {
                const q = searchInput.value.trim();
                if (!q) return;
                try {
                    const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=5&q=${encodeURIComponent(q)}`);
                    const places = await res.json();
                    resultsBox.innerHTML = '';
                    if (!places.length) {
                        resultsBox.innerHTML = '<div class="p-2.5 text-fk-muted">No locations found.</div>';
                    } else {
                        places.forEach((pl) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'w-full text-left px-3 py-2 hover:bg-[#F0F5FF] border-b border-fk-border/50 last:border-0';
                            btn.textContent = pl.display_name;
                            btn.onclick = () => {
                                currentLat = Number(parseFloat(pl.lat).toFixed(6));
                                currentLng = Number(parseFloat(pl.lon).toFixed(6));
                                currentLabel = pl.display_name.split(',')[0];
                                resultsBox.classList.add('hidden');
                                syncMapPin();
                            };
                            resultsBox.appendChild(btn);
                        });
                    }
                    resultsBox.classList.remove('hidden');
                } catch (_) {}
            }

            document.getElementById('loc-search-btn')?.addEventListener('click', searchPlaces);
            searchInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); searchPlaces(); }
            });

            document.getElementById('loc-apply-btn')?.addEventListener('click', async () => {
                const payload = { lat: currentLat, lng: currentLng, label: currentLabel, radius: currentRadius };
                localStorage.setItem('nearbi_user_location', JSON.stringify(payload));
                updateLocationLabels();
                await persistLocationToServer(payload);
                window.dispatchEvent(new CustomEvent('nearbi-location-changed', { detail: payload }));
                window.nearbiLocationPicker.close();
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
