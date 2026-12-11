<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="login-url" content="{{ route('admin.login') }}">
    <title>@yield('title', 'Nearbi Admin')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/focus@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen lg:h-screen lg:overflow-hidden flex">
    <aside class="w-64 lg:h-full bg-[#172337] text-slate-100 flex-shrink-0 flex flex-col">
        <div class="p-6 border-b border-[#454D5E] flex items-center gap-3">
            <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-8 h-9 object-contain bg-white rounded p-0.5">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold tracking-tight text-white">Nearbi Admin</a>
                <p class="text-xs text-[#FFE500] mt-0.5">Hyperlocal Marketplace</p>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1 text-sm">
            <a href="{{ route('admin.dashboard') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.shops.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.shops.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Shops & Verification
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.products.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Product Catalogue
            </a>
            <a href="{{ route('admin.categories.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Categories & Brands
            </a>
            <a href="{{ route('admin.search-insights') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.search-insights') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Search Insights
            </a>
            <a href="{{ route('admin.users.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Users
            </a>
            <a href="{{ route('admin.orders.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.orders.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Orders
            </a>
            <a href="{{ route('admin.marketing.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.marketing.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                Banners &amp; Ads
            </a>
            <a href="{{ route('admin.utm.index') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.utm.*') ? 'bg-[#2874F0] text-white font-semibold' : 'text-slate-300 hover:bg-white/10' }}">
                UTM Setup
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400 space-y-2">
            <a href="{{ url('/') }}" class="block text-emerald-400 hover:underline">← Live Web Search</a>
            <div class="font-medium text-slate-200">{{ auth()->user()->name ?? 'Admin' }}</div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200">
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto">
        <div x-data="{ offline: typeof navigator !== 'undefined' ? !navigator.onLine : false }"
             @online.window="offline = false"
             @offline.window="offline = true"
             x-show="offline"
             x-cloak
             style="display: none;"
             role="status"
             class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-sm font-medium">
            You're offline. Changes will not be saved until your connection returns.
        </div>

        <x-toast-stack />

        @yield('content')
    </main>

    <script>
        document.addEventListener('alpine:initialized', () => {
            const toast = window.Alpine?.store('toast');
            if (!toast) return;
            @if (session('success'))
                toast.success(@js(session('success')));
            @endif
            @if ($errors->any())
                toast.error(@js($errors->first()));
            @endif
        });
    </script>
</body>
</html>
