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
                        'light-on-primary-container': '#EEEFFF',
                        'light-secondary': '#BA0035',
                        'light-on-secondary': '#FFFFFF',
                        'light-error': '#BA1A1A',
                        'light-on-error': '#FFFFFF',
                        'light-error-container': '#FFDAD6',
                        'light-on-error-container': '#93000A',
                        'light-background': '#FAF8FF',
                        'light-surface': '#FAF8FF',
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
                    borderRadius: {
                        'sm': '6px',
                        'DEFAULT': '10px',
                        'md': '12px',
                        'lg': '16px',
                        'xl': '24px',
                        'full': '9999px',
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

    <!-- Shared Top Navigation Header (Stitch Shell) -->
    <header class="sticky top-0 z-40 bg-light-surface-container-lowest border-b border-light-outline-variant">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-8 py-3 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6 shrink-0">
                <a href="{{ route('web.home') }}" class="flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <path d="M16 2C9.925 2 5 6.925 5 13c0 7.5 9.35 15.85 10.35 16.72a1 1 0 0 0 1.3 0C17.65 28.85 27 20.5 27 13c0-6.075-4.925-11-11-11Z" fill="#004AC6"></path>
                        <circle cx="16" cy="13" r="4.5" fill="#FAF8FF"></circle>
                        <circle cx="23.5" cy="7.5" r="3.5" fill="#E11D48" stroke="#FFFFFF" stroke-width="1.5"></circle>
                    </svg>
                    <span class="font-headline text-xl font-bold text-light-on-surface tracking-tight">Nearbi</span>
                </a>

                <button type="button" id="header-location-btn"
                        class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-light-surface-container-low border border-light-outline-variant hover:border-light-primary text-[13px] text-light-on-surface transition">
                    <i data-lucide="map-pin" class="w-4 h-4 text-light-primary shrink-0"></i>
                    <span class="font-label text-xs font-semibold" id="header-location-label">Bengaluru</span>
                    <span class="font-label text-xs font-semibold text-light-primary">GPS</span>
                </button>
            </div>

            @hasSection('header_search')
                @yield('header_search')
            @else
                <div class="flex-1 max-w-xl hidden md:block">
                    <form action="{{ route('web.search') }}" method="GET" role="search"
                          class="flex items-center w-full rounded-full bg-light-surface-container-low border border-light-outline-variant focus-within:bg-light-surface-container-lowest focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 px-4 py-1 gap-2 transition">
                        <i data-lucide="search" class="w-4 h-4 text-light-on-surface-variant shrink-0"></i>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search for any item near you…"
                               class="w-full border-0 bg-transparent py-1 text-sm text-light-on-surface placeholder:text-light-on-surface-variant focus:ring-0 focus:outline-none">
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container text-xs font-semibold shrink-0">
                            Search
                        </button>
                    </form>
                </div>
            @endif

            <nav aria-label="Primary navigation" class="flex items-center gap-4 shrink-0">
                <a href="{{ route('web.orders') }}" class="text-sm font-semibold {{ request()->routeIs('web.orders') ? 'text-light-primary' : 'text-light-on-surface-variant hover:text-light-on-surface' }} hidden md:inline">
                    My pickups
                </a>
                <a href="{{ route('shopkeeper.login') }}" class="text-sm font-semibold text-light-on-surface-variant hover:text-light-on-surface hidden md:inline">
                    For shops
                </a>
                <a href="{{ route('web.profile') }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border {{ request()->routeIs('web.profile') ? 'border-light-primary bg-light-primary/10 text-light-primary' : 'border-light-outline-variant bg-light-surface-container-lowest text-light-on-surface hover:bg-light-surface-container-low' }} text-sm font-semibold transition">
                    <i data-lucide="user" class="w-4 h-4"></i>
                    <span>Account</span>
                </a>
            </nav>
        </div>
    </header>

    @yield('content')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
    @stack('scripts')
</body>
</html>
