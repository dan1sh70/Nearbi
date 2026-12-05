<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nearbi — Find Anything. Compare Everything. Shop Locally.')</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        globalThis.tailwind = globalThis.tailwind || {};
        globalThis.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'brand-cobalt': '#2563EB',
                        'brand-coral': '#E11D48',
                        'deal': '#BA0035',
                        'on-deal': '#FFFFFF',
                        'deal-container': '#FFEDEC',
                        'on-deal-container': '#68001A',
                        'in-stock': '#15803D',
                        'on-in-stock': '#FFFFFF',
                        'in-stock-container': '#DCFCE7',
                        'on-in-stock-container': '#14532D',
                        'limited': '#B45309',
                        'on-limited': '#FFFFFF',
                        'limited-container': '#FEF3C7',
                        'on-limited-container': '#78350F',
                        'out-of-stock': '#52525B',
                        'on-out-of-stock': '#FFFFFF',
                        'out-of-stock-container': '#F4F4F5',
                        'on-out-of-stock-container': '#27272A',
                        'open-now': '#004AC6',
                        'closed': '#BA1A1A',
                        'light-primary': '#004AC6',
                        'light-on-primary': '#FFFFFF',
                        'light-primary-container': '#2563EB',
                        'light-error': '#BA1A1A',
                        'light-error-container': '#FFDAD6',
                        'light-on-error-container': '#93000A',
                        'light-surface': '#F1F3F6',
                        'light-surface-container-lowest': '#FFFFFF',
                        'light-surface-container-low': '#F3F3FE',
                        'light-surface-container': '#EDEDF9',
                        'light-surface-container-high': '#E7E7F3',
                        'light-on-surface': '#191B23',
                        'light-surface-variant': '#DFE1F4',
                        'light-on-surface-variant': '#434655',
                        'light-outline': '#737686',
                        'light-outline-variant': '#C3C6D7',
                    },
                    fontFamily: {
                        'display': ['"Bricolage Grotesque"', 'sans-serif'],
                        'headline': ['"Bricolage Grotesque"', 'sans-serif'],
                        'title': ['"Inter"', 'sans-serif'],
                        'body': ['"Inter"', 'sans-serif'],
                        'label': ['"Inter"', 'sans-serif'],
                        'mono': ['"JetBrains Mono"', 'monospace'],
                    },
                },
            },
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('head')
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased min-h-screen flex flex-col">

    <!-- Amazon / Flipkart Inspired Two-Tier Hyperlocal Header -->
    <header class="sticky top-0 z-40 shadow-sm">
        <!-- Main Deep Navy / Cobalt Bar -->
        <div class="bg-[#0F172A] text-white">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3 sm:gap-5">
                <!-- Brand + Location -->
                <div class="flex items-center gap-4 shrink-0">
                    <a href="{{ route('web.home') }}" class="flex items-center gap-2 focus:outline-none">
                        <svg width="30" height="30" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                            <path d="M16 2C9.925 2 5 6.925 5 13c0 7.5 9.35 15.85 10.35 16.72a1 1 0 0 0 1.3 0C17.65 28.85 27 20.5 27 13c0-6.075-4.925-11-11-11Z" fill="#2563EB"></path>
                            <circle cx="16" cy="13" r="4.5" fill="#FFFFFF"></circle>
                            <circle cx="23.5" cy="7.5" r="3.5" fill="#E11D48" stroke="#0F172A" stroke-width="1.5"></circle>
                        </svg>
                        <div class="leading-none">
                            <span class="font-headline text-xl font-bold tracking-tight text-white">Nearbi</span>
                            <span class="block text-[10px] text-amber-300 font-semibold tracking-wider uppercase">Hyperlocal</span>
                        </div>
                    </a>

                    <button type="button" id="header-location-btn"
                            class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-700 hover:border-slate-500 text-left transition">
                        <i data-lucide="map-pin" class="w-4 h-4 text-amber-400 shrink-0"></i>
                        <div class="leading-tight">
                            <div class="text-[10px] text-slate-400">Shopping near</div>
                            <div class="text-xs font-semibold text-white" id="header-location-label">Bengaluru · Use GPS</div>
                        </div>
                    </button>
                </div>

                <!-- Wide Amazon/Flipkart Style Search Bar -->
                @hasSection('header_search')
                    @yield('header_search')
                @else
                    <div class="flex-1 max-w-2xl">
                        <form action="{{ route('web.search') }}" method="GET" role="search"
                              class="flex items-stretch w-full rounded-lg overflow-hidden bg-white shadow-sm focus-within:ring-2 focus-within:ring-amber-400">
                            <select name="category_id" aria-label="Category"
                                    class="hidden sm:block bg-slate-100 border-0 border-r border-slate-200 text-xs font-medium text-slate-700 px-3 focus:ring-0">
                                <option value="">All</option>
                                @foreach (\App\Models\Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get() as $navCat)
                                    <option value="{{ $navCat->id }}" @selected(request('category_id') == $navCat->id)>{{ Str::before($navCat->name, ' &') }}</option>
                                @endforeach
                            </select>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search Amul butter, paracetamol, USB-C cables, shops..."
                                   class="flex-1 border-0 bg-transparent px-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none">
                            <button type="submit" aria-label="Search"
                                    class="px-5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-semibold flex items-center justify-center transition">
                                <i data-lucide="search" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                @endif

                <!-- Utility Links -->
                <nav aria-label="Primary navigation" class="flex items-center gap-3 sm:gap-5 shrink-0 text-xs">
                    <a href="{{ route('web.profile') }}" class="hidden sm:block hover:text-amber-300 leading-tight">
                        <span class="block text-[10px] text-slate-400">Hello, Customer</span>
                        <span class="font-semibold text-white">Account &amp; Lists</span>
                    </a>
                    <a href="{{ route('web.orders') }}" class="hover:text-amber-300 leading-tight">
                        <span class="block text-[10px] text-slate-400">Returns &amp;</span>
                        <span class="font-semibold text-white">My Pickups</span>
                    </a>
                    <a href="{{ route('shopkeeper.login') }}" class="hidden lg:inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-semibold">
                        <i data-lucide="store" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span>Sell on Nearbi</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- Secondary Category Strip (Amazon/Flipkart Sub-nav) -->
        <div class="bg-[#1E293B] text-slate-200 border-t border-slate-700/60">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-1.5 flex items-center gap-5 overflow-x-auto text-xs font-medium whitespace-nowrap">
                <a href="{{ route('web.search', ['q' => 'Amul']) }}" class="inline-flex items-center gap-1 text-amber-300 font-semibold hover:underline">
                    <i data-lucide="map" class="w-3.5 h-3.5"></i>
                    <span>Live Shop Map</span>
                </a>
                @foreach (\App\Models\Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get() as $subCat)
                    <a href="{{ route('web.search', ['q' => Str::before($subCat->name, ' '), 'category_id' => $subCat->id]) }}"
                       class="hover:text-white transition">
                        {{ $subCat->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </header>

    @yield('content')

    <!-- E-Commerce Footer -->
    <footer class="bg-[#0F172A] text-slate-300 mt-auto">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-8 py-10 grid grid-cols-2 md:grid-cols-4 gap-8 text-xs">
            <div>
                <div class="font-headline text-base font-bold text-white mb-3">Nearbi</div>
                <p class="text-slate-400 leading-relaxed">Find Anything. Compare Everything. Shop Locally. Live neighbourhood inventory &amp; price comparison.</p>
            </div>
            <div>
                <div class="font-semibold text-white mb-3">For Customers</div>
                <ul class="space-y-2 text-slate-400">
                    <li><a href="{{ route('web.home') }}" class="hover:text-white">Home &amp; Deals</a></li>
                    <li><a href="{{ route('web.search', ['q' => 'Amul Butter']) }}" class="hover:text-white">Live Shop Map</a></li>
                    <li><a href="{{ route('web.orders') }}" class="hover:text-white">My Pickups &amp; Orders</a></li>
                    <li><a href="{{ route('web.profile') }}" class="hover:text-white">Account Settings</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-white mb-3">For Local Shops</div>
                <ul class="space-y-2 text-slate-400">
                    <li><a href="{{ route('shopkeeper.login') }}" class="hover:text-white">Shopkeeper Portal</a></li>
                    <li><a href="{{ route('shopkeeper.listings') }}" class="hover:text-white">Inventory &amp; Bulk CSV</a></li>
                    <li><a href="{{ route('shopkeeper.orders') }}" class="hover:text-white">Manage Orders</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold text-white mb-3">Platform</div>
                <ul class="space-y-2 text-slate-400">
                    <li><a href="{{ route('admin.login') }}" class="hover:text-white">Admin Console</a></li>
                    <li><a href="{{ url('/api/categories') }}" class="hover:text-white">Public Categories API</a></li>
                    <li><a href="{{ url('/api/brands') }}" class="hover:text-white">Public Brands API</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-[11px] text-slate-500">
            © {{ date('Y') }} Nearbi Hyperlocal Marketplace · Powered by Laravel, Meilisearch &amp; OpenStreetMap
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
