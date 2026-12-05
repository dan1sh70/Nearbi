<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Your Shop — Nearbi Seller Hub</title>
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
                <a href="{{ route('web.home') }}" class="text-[#878787] hover:text-[#2874F0] transition">← Storefront</a>
                <a href="{{ route('shopkeeper.login') }}"
                   class="px-3.5 py-1.5 rounded-[4px] border border-[#2874F0] text-[#2874F0] font-bold hover:bg-[#F0F5FF] transition">
                    Sign In
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl bg-white rounded-xl border border-[#E0E0E0] shadow-sm overflow-hidden">
            <div class="px-6 sm:px-8 py-5 border-b border-[#E0E0E0] bg-white flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-[#212121]">Register Your Store on Nearbi</h1>
                    <p class="text-xs sm:text-sm text-[#878787] mt-0.5">Create your shopkeeper account and list your local store in under 2 minutes.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#E8F5E9] text-[#1B5E20] text-xs font-bold">Free Onboarding</span>
            </div>

            <form method="POST" action="{{ route('shopkeeper.register.submit') }}" class="p-6 sm:p-8 space-y-6">
                @csrf

                @if ($errors->any())
                    <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Column 1: Owner Account Details -->
                    <div class="space-y-4">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#2874F0] border-b border-[#E0E0E0] pb-2">
                            1. Owner Account Details
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Full Name</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Rajesh Sharma"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Email Address</label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="owner@yourstore.com"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+91 98765 43210"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[#212121] mb-1">Password</label>
                                <input type="password" name="password" required minlength="6" placeholder="Min 6 chars"
                                       class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#212121] mb-1">Confirm Password</label>
                                <input type="password" name="password_confirmation" required minlength="6" placeholder="Repeat password"
                                       class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                            </div>
                        </div>
                    </div>

                    <!-- Column 2: Store Details -->
                    <div class="space-y-4">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#2874F0] border-b border-[#E0E0E0] pb-2">
                            2. Store Location &amp; Info
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Shop Name</label>
                            <input type="text" name="shop_name" value="{{ old('shop_name') }}" required placeholder="e.g. Sharma Kirana &amp; General Store"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">City</label>
                            <input type="text" name="city" value="{{ old('city', 'Bengaluru') }}" required placeholder="Bengaluru"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#212121] mb-1">Street Address</label>
                            <input type="text" name="address" value="{{ old('address') }}" required placeholder="Shop No. 12, 100 Feet Road, Indiranagar"
                                   class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-[#212121]">Map Coordinates (Optional)</label>
                                <button type="button" onclick="fillShopGps()"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-[#2874F0] hover:underline">
                                    <i data-lucide="crosshair" class="w-3 h-3"></i>
                                    <span>Use My GPS</span>
                                </button>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <input id="reg-lat" type="number" step="any" name="latitude"
                                       value="{{ old('latitude', config('nearbi.seed.center_lat', 12.9716)) }}"
                                       placeholder="Latitude"
                                       class="w-full px-3 py-2 text-xs font-mono border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                                <input id="reg-lng" type="number" step="any" name="longitude"
                                       value="{{ old('longitude', config('nearbi.seed.center_lng', 77.5946)) }}"
                                       placeholder="Longitude"
                                       class="w-full px-3 py-2 text-xs font-mono border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-[#E0E0E0] flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="text-xs text-[#878787]">
                        Already have an account?
                        <a href="{{ route('shopkeeper.login') }}" class="font-bold text-[#2874F0] hover:underline">Sign In →</a>
                    </div>
                    <button type="submit"
                            class="w-full sm:w-auto px-8 py-3 bg-[#FB641B] hover:opacity-95 text-white text-sm font-bold rounded-[4px] shadow-sm transition">
                        Create Seller Account &amp; Submit Shop
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        function fillShopGps() {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition((pos) => {
                document.getElementById('reg-lat').value = pos.coords.latitude.toFixed(6);
                document.getElementById('reg-lng').value = pos.coords.longitude.toFixed(6);
            });
        }
    </script>
</body>
</html>
