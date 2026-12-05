<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Hub Sign In — Nearbi</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/nearbi-logo.svg') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F1F3F6] text-[#212121] min-h-screen flex flex-col">

    <!-- Top Seller Hub Bar -->
    <header class="bg-white border-b border-[#E0E0E0]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-4">
            <a href="{{ route('web.home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/nearbi-logo.svg') }}" alt="Nearbi" class="w-7 h-8 object-contain">
                <div class="leading-none">
                    <span class="text-lg font-extrabold tracking-tight text-[#212121]">Nearbi</span>
                    <span class="ml-1.5 px-2 py-0.5 rounded bg-[#F0F5FF] text-[#2874F0] text-[10px] font-bold uppercase tracking-wide">Seller Hub</span>
                </div>
            </a>

            <div class="flex items-center gap-4 text-xs font-semibold">
                <a href="{{ route('web.home') }}" class="text-[#878787] hover:text-[#2874F0] transition">← Back to Storefront</a>
                <a href="{{ route('shopkeeper.register') }}"
                   class="px-3.5 py-1.5 rounded-[4px] bg-[#FB641B] text-white font-bold hover:opacity-95 transition">
                    Register Shop
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-5xl bg-white rounded-xl border border-[#E0E0E0] shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            <!-- Left Info + Demo Credentials Panel -->
            <div class="lg:col-span-5 bg-[#2874F0] text-white p-6 sm:p-8 flex flex-col justify-between gap-6">
                <div class="space-y-4">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-[11px] font-bold uppercase tracking-wide">
                        <i data-lucide="store" class="w-3.5 h-3.5 text-[#FFE500]"></i>
                        <span>Nearbi Partner Portal</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">Grow your local store with Nearbi</h1>
                    <p class="text-xs sm:text-sm text-white/85 leading-relaxed">
                        Showcase live shelf prices, upload inventory via CSV or barcode scan, and receive walk-in pickup orders from nearby shoppers.
                    </p>

                    <ul class="space-y-2.5 pt-2 text-xs text-white/90">
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#FFE500] shrink-0"></i>
                            <span>Zero-commission local discovery on the Nearbi map</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#FFE500] shrink-0"></i>
                            <span>Instant inventory &amp; price updates across your radius</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#FFE500] shrink-0"></i>
                            <span>Manage customer pickups from one dashboard</span>
                        </li>
                    </ul>
                </div>

                <!-- Seeded Demo Credentials Box -->
                <div class="rounded-lg bg-[#1E5BC6] border border-white/20 p-4 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold uppercase tracking-wide text-[#FFE500] text-[11px]">Demo Shopkeeper Creds</span>
                        <button type="button" onclick="fillDemoShopkeeper('sharma.store@nearbi.com', 'Shop@1234')"
                                class="px-2.5 py-1 rounded bg-white text-[#2874F0] font-bold text-[11px] hover:bg-[#FFE500] hover:text-[#212121] transition">
                            Auto-Fill
                        </button>
                    </div>
                    <div class="space-y-1 font-mono text-[11px] text-white/95">
                        <div>Email: <strong class="select-all">sharma.store@nearbi.com</strong></div>
                        <div>Password: <strong class="select-all">Shop@1234</strong></div>
                    </div>
                    <div class="pt-1.5 border-t border-white/15 text-[11px] text-white/80">
                        Other seeded shops: <span class="font-mono">patel.mart@nearbi.com</span>, <span class="font-mono">nair.tech@nearbi.com</span> (same password)
                    </div>
                </div>
            </div>

            <!-- Right Login Form -->
            <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
                <div class="max-w-md w-full mx-auto space-y-6">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-[#212121]">Sign in to your Shop</h2>
                        <p class="text-xs sm:text-sm text-[#878787] mt-1">Enter your registered shopkeeper email and password</p>
                    </div>

                    @if ($errors->any())
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('shopkeeper.login.submit') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="sk-email" class="block text-xs font-semibold text-[#212121] mb-1.5">Email Address</label>
                            <input id="sk-email" type="email" name="email" value="{{ old('email') }}" required autofocus
                                   placeholder="sharma.store@nearbi.com"
                                   class="w-full px-3.5 py-2.5 text-sm border border-[#E0E0E0] rounded-[4px] focus:outline-none focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="sk-password" class="block text-xs font-semibold text-[#212121]">Password</label>
                                <button type="button" onclick="toggleSkPassword()" id="sk-toggle-btn"
                                        class="text-[11px] font-semibold text-[#2874F0] hover:underline">Show</button>
                            </div>
                            <input id="sk-password" type="password" name="password" required
                                   placeholder="Enter your password"
                                   class="w-full px-3.5 py-2.5 text-sm border border-[#E0E0E0] rounded-[4px] focus:outline-none focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <label class="flex items-center gap-2 text-xs text-[#878787] cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-[#E0E0E0] text-[#2874F0] focus:ring-[#2874F0]">
                            <span>Keep me signed in on this device</span>
                        </label>

                        <button type="submit"
                                class="w-full py-3 px-4 bg-[#FB641B] hover:opacity-95 text-white text-sm font-bold rounded-[4px] shadow-sm transition">
                            Sign In to Seller Hub
                        </button>
                    </form>

                    <div class="pt-4 border-t border-[#E0E0E0] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <span class="text-[#878787]">New to Nearbi Seller Hub?</span>
                        <a href="{{ route('shopkeeper.register') }}" class="font-bold text-[#2874F0] hover:underline">
                            Create a Shopkeeper Account →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        function fillDemoShopkeeper(email, password) {
            document.getElementById('sk-email').value = email;
            document.getElementById('sk-password').value = password;
        }

        function toggleSkPassword() {
            const input = document.getElementById('sk-password');
            const btn = document.getElementById('sk-toggle-btn');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
        }
    </script>
</body>
</html>
