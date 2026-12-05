<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nearbi Shopkeeper')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>body { font-family: 'Inter', system-ui, sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex">
    <aside class="w-64 bg-emerald-950 text-emerald-50 flex-shrink-0 flex flex-col">
        <div class="p-6 border-b border-emerald-900 flex items-center gap-3">
            <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-8 h-9 object-contain">
            <div>
                <a href="{{ route('shopkeeper.dashboard') }}" class="text-xl font-bold tracking-tight text-emerald-300">Nearbi Store</a>
                <p class="text-xs text-emerald-300/70 mt-0.5">Shopkeeper Portal</p>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1 text-sm">
            <a href="{{ route('shopkeeper.dashboard') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('shopkeeper.dashboard') ? 'bg-emerald-700 text-white' : 'text-emerald-100/80 hover:bg-emerald-900' }}">
                My Shop & Stats
            </a>
            <a href="{{ route('shopkeeper.listings') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('shopkeeper.listings') ? 'bg-emerald-700 text-white' : 'text-emerald-100/80 hover:bg-emerald-900' }}">
                Inventory & Listings
            </a>
            <a href="{{ route('shopkeeper.orders') }}"
               class="block px-3 py-2 rounded-lg {{ request()->routeIs('shopkeeper.orders') ? 'bg-emerald-700 text-white' : 'text-emerald-100/80 hover:bg-emerald-900' }}">
                Orders
            </a>
        </nav>

        <div class="p-4 border-t border-emerald-900 text-xs text-emerald-200/80 space-y-2">
            <a href="{{ url('/') }}" class="block text-emerald-300 hover:underline">← Live Web Search</a>
            <div class="font-medium text-white">{{ auth()->user()->name ?? 'Shopkeeper' }}</div>
            <form method="POST" action="{{ route('shopkeeper.logout') }}">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-1.5 rounded bg-emerald-900 hover:bg-emerald-800 text-white">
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
