<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nearbi Admin')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>body { font-family: 'Inter', system-ui, sans-serif; }</style>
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
        @if (session('success'))
            <div class="mb-6 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
