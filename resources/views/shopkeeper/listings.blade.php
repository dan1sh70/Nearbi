@extends('layouts.shopkeeper')

@section('title', 'Inventory & Barcode Scanner — Nearbi Seller Hub')

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#212121]">Inventory &amp; Barcode Scanner</h1>
                <p class="text-xs sm:text-sm text-[#878787] mt-0.5">Scan a product barcode to auto-fetch details &amp; image, set your price now, or save as draft to price later.</p>
            </div>
        </div>

        @if (! $shop || ! $shop->is_verified)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Your shop must be created and approved by an admin before you can manage listings.
            </div>
        @else
            <!-- Barcode Pricing Mode Setting -->
            <section class="bg-[#F1F3F6] border border-[#E0E0E0] rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-white border border-[#E0E0E0] flex items-center justify-center text-[#2874F0] shrink-0">
                        <i data-lucide="settings-2" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-[#212121]">Barcode Scanning Price Setting</h2>
                        <p class="text-xs text-[#878787]">Choose whether to enter the product price right when scanning or save scanned items as drafts to price later.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('shopkeeper.listings.barcode-settings') }}" class="flex flex-wrap items-center gap-2 shrink-0">
                    @csrf
                    @method('PATCH')
                    <select name="barcode_pricing_mode" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs font-semibold border border-[#E0E0E0] rounded-lg bg-white text-[#212121] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                        <option value="immediate" @selected(($shop->barcode_pricing_mode ?? 'immediate') === 'immediate')>
                            Set price while scanning
                        </option>
                        <option value="later" @selected(($shop->barcode_pricing_mode ?? 'immediate') === 'later')>
                            Save as draft &amp; set price later
                        </option>
                    </select>
                </form>
            </section>

            <!-- Barcode Scanner & Auto-Fetch Card -->
            <section class="bg-white border border-[#E0E0E0] rounded-2xl p-5 sm:p-6 space-y-4"
                     x-data="barcodeScannerApp(@js($shop->barcode_pricing_mode ?? 'immediate'))">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#212121] flex items-center gap-2">
                            <i data-lucide="scan-barcode" class="w-4 h-4 text-[#2874F0]"></i>
                            <span>Scan Barcode to Add Product</span>
                        </h2>
                        <p class="text-xs text-[#878787]">Fetches product name, brand, unit, description &amp; image automatically via free barcode databases (Open Food Facts / UPCitemdb).</p>
                    </div>
                    <button type="button" @click="toggleCamera()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#E0E0E0] bg-[#F0F5FF] text-[#2874F0] text-xs font-bold hover:bg-blue-100/70 transition">
                        <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                        <span x-text="cameraOpen ? 'Stop Camera' : 'Camera Scan'"></span>
                    </button>
                </div>

                <!-- Optional Camera Preview -->
                <div x-show="cameraOpen" style="display: none;" class="rounded-xl overflow-hidden border border-[#E0E0E0] bg-black max-w-md relative">
                    <video x-ref="video" class="w-full h-52 object-cover" autoplay playsinline muted></video>
                    <div class="p-2 bg-black/70 text-white text-[11px] text-center" x-text="cameraStatus"></div>
                </div>

                <!-- Barcode Input Bar -->
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <input type="text" x-model="barcode" @keydown.enter.prevent="lookup()"
                               placeholder="Scan or type barcode (e.g. 8901058000290 or 3017620422003)..."
                               class="w-full px-3.5 py-2.5 text-sm font-mono border border-[#E0E0E0] rounded-lg focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
                    </div>
                    <button type="button" @click="lookup()" :disabled="loading"
                            class="px-5 py-2.5 rounded-lg bg-[#2874F0] hover:bg-[#1E5BC6] text-white text-xs font-bold uppercase tracking-wide transition disabled:opacity-60">
                        <span x-show="!loading">Fetch Product</span>
                        <span x-show="loading" style="display: none;">Looking up...</span>
                    </button>
                </div>

                <div x-show="errorMsg" style="display: none;" class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs" x-text="errorMsg"></div>

                <!-- Fetched / Manual Product Form -->
                <form x-show="fetched" style="display: none;" method="POST" action="{{ route('shopkeeper.listings.barcode-save') }}"
                      class="rounded-xl border border-[#E0E0E0] bg-[#F1F3F6]/50 p-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    @csrf
                    <input type="hidden" name="barcode" :value="product.barcode">
                    <input type="hidden" name="product_id" :value="product.product_id || ''">
                    <input type="hidden" name="brand" :value="product.brand || ''">
                    <input type="hidden" name="category" :value="product.category || ''">
                    <input type="hidden" name="unit" :value="product.unit || ''">
                    <input type="hidden" name="description" :value="product.description || ''">
                    <input type="hidden" name="image" :value="product.image || ''">
                    <input type="hidden" name="save_as_draft" :value="saveAsDraft ? 1 : 0">

                    <!-- Product Image Preview -->
                    <div class="md:col-span-3">
                        <div class="aspect-square rounded-xl bg-white border border-[#E0E0E0] overflow-hidden flex items-center justify-center p-2">
                            <img x-show="product.image" :src="product.image" :alt="product.name" class="w-full h-full object-contain">
                            <i x-show="!product.image" data-lucide="package" class="w-10 h-10 text-slate-300"></i>
                        </div>
                        <div class="mt-1.5 text-center">
                            <span class="px-2 py-0.5 rounded bg-[#F0F5FF] text-[#2874F0] text-[10px] font-bold" x-text="product.source || 'Manual Entry'"></span>
                        </div>
                    </div>

                    <!-- Product Details + Price-Only Input -->
                    <div class="md:col-span-9 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Product Name</label>
                                <input type="text" name="name" x-model="product.name" required
                                       class="w-full px-3 py-2 text-sm font-semibold border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                            </div>
                            <div class="text-xs text-[#212121] sm:col-span-2 flex flex-wrap gap-3">
                                <span>Brand: <strong x-text="product.brand || '—'"></strong></span>
                                <span>Unit: <strong x-text="product.unit || '—'"></strong></span>
                                <span>Barcode: <strong class="font-mono" x-text="product.barcode"></strong></span>
                            </div>
                            <div x-show="product.description" class="sm:col-span-2 text-xs text-[#878787] line-clamp-2" x-text="product.description"></div>
                        </div>

                        <div class="pt-3 border-t border-[#E0E0E0] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-bold text-[#212121] mb-1">
                                    Your Price (₹) <span x-show="mode === 'immediate'" class="text-[#FB641B]">*</span>
                                </label>
                                <input type="number" step="0.01" min="0" name="price" x-model="price"
                                       :required="mode === 'immediate' && !saveAsDraft"
                                       :placeholder="mode === 'later' ? 'Optional (Draft)' : 'Enter ₹ price'"
                                       class="w-full px-3 py-2 text-sm font-bold border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-[#212121] mb-1">Stock Qty</label>
                                <input type="number" min="0" name="stock_quantity" x-model="stockQty"
                                       class="w-full px-3 py-2 text-sm border border-[#E0E0E0] rounded-lg bg-white focus:border-[#2874F0]">
                            </div>
                            <div class="sm:col-span-5 flex items-center gap-2">
                                <button type="submit" @click="saveAsDraft = (mode === 'later' && !price)"
                                        class="flex-1 py-2.5 px-4 rounded-lg bg-[#FB641B] hover:opacity-95 text-white text-xs font-bold uppercase tracking-wide transition">
                                    <span x-text="(mode === 'later' && !price) ? 'Save as Draft' : 'Add & Publish'"></span>
                                </button>
                                <button type="submit" x-show="mode === 'immediate'" @click="saveAsDraft = true"
                                        class="py-2.5 px-3 rounded-lg border border-[#E0E0E0] bg-white hover:bg-[#F1F3F6] text-xs font-semibold text-[#212121] transition">
                                    Draft
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Manual Add & Bulk Upload Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-[#E0E0E0] p-5">
                    <h2 class="font-bold text-[#212121] mb-3 text-sm">Add / Update Listing from Catalogue</h2>
                    <form method="POST" action="{{ route('shopkeeper.listings.store') }}" class="grid grid-cols-2 gap-3 text-sm">
                        @csrf
                        <select name="product_id" required class="col-span-2 px-3 py-2 border border-[#E0E0E0] rounded-lg text-sm">
                            <option value="">Select Product</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} {{ $p->unit ? "({$p->unit})" : '' }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" name="price" placeholder="Price (₹)" required class="px-3 py-2 border border-[#E0E0E0] rounded-lg">
                        <input type="number" name="stock_quantity" placeholder="Stock Qty" required class="px-3 py-2 border border-[#E0E0E0] rounded-lg">
                        <select name="discount_type" class="px-3 py-2 border border-[#E0E0E0] rounded-lg">
                            <option value="none">No Discount</option>
                            <option value="percent">% Off</option>
                            <option value="flat">Flat ₹ Off</option>
                        </select>
                        <input type="number" step="0.01" name="discount_value" value="0" placeholder="Discount Value" class="px-3 py-2 border border-[#E0E0E0] rounded-lg">
                        <button type="submit" class="col-span-2 py-2.5 bg-[#2874F0] text-white rounded-lg hover:bg-[#1E5BC6] font-bold text-xs uppercase">
                            Save Listing
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl border border-[#E0E0E0] p-5">
                    <h2 class="font-bold text-[#212121] mb-2 text-sm">Bulk CSV / Excel Upload</h2>
                    <p class="text-xs text-[#878787] mb-3">Columns: barcode, product_name, category, brand, unit, price, stock_quantity, discount_type, discount_value</p>
                    <form method="POST" action="{{ route('shopkeeper.upload.csv') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                        @csrf
                        <input type="file" name="file" accept=".csv,.xlsx,.xls" required class="block w-full text-xs text-[#212121]">
                        <button type="submit" class="px-4 py-2 bg-[#212121] text-white rounded-lg hover:opacity-90 text-xs font-bold uppercase">
                            Queue Upload
                        </button>
                    </form>
                </div>
            </div>

            <!-- Inventory Table with Draft Filter Tabs -->
            <div class="bg-white rounded-2xl border border-[#E0E0E0] shadow-xs overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b border-[#E0E0E0] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs font-semibold">
                        <a href="{{ route('shopkeeper.listings', ['status' => 'all']) }}"
                           class="px-3 py-1.5 rounded-lg {{ ($statusFilter ?? 'all') === 'all' ? 'bg-[#2874F0] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            All
                        </a>
                        <a href="{{ route('shopkeeper.listings', ['status' => 'active']) }}"
                           class="px-3 py-1.5 rounded-lg {{ ($statusFilter ?? 'all') === 'active' ? 'bg-[#2874F0] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            Live
                        </a>
                        <a href="{{ route('shopkeeper.listings', ['status' => 'draft']) }}"
                           class="px-3 py-1.5 rounded-lg {{ ($statusFilter ?? 'all') === 'draft' ? 'bg-[#FB641B] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            Drafts ({{ $draftsCount ?? 0 }})
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F1F3F6] border-b border-[#E0E0E0] text-xs uppercase text-[#878787]">
                            <tr>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">Price</th>
                                <th class="px-4 py-3">Stock</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E0E0E0]/60">
                            @forelse ($listings as $listing)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-[#212121]">
                                        <div class="flex items-center gap-2.5">
                                            @if ($listing->product?->images[0] ?? null)
                                                <img src="{{ $listing->product->images[0] }}" alt="{{ $listing->product->name }}" class="w-9 h-9 rounded object-cover border border-[#E0E0E0] shrink-0">
                                            @endif
                                            <div>
                                                <div class="font-semibold">{{ $listing->product?->name }}</div>
                                                <div class="text-[11px] text-[#878787]">{{ $listing->product?->unit }} {{ $listing->product?->barcode ? '· ' . $listing->product->barcode : '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        @if ($listing->is_draft)
                                            <span class="text-xs font-semibold text-amber-700">Price not set</span>
                                        @else
                                            <span class="font-bold text-[#212121]">₹{{ number_format($listing->discounted_price, 2) }}</span>
                                            @if ($listing->discount_label)
                                                <span class="text-xs text-[#388E3C]">({{ $listing->discount_label }})</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs">{{ $listing->stock_quantity }} ({{ $listing->stock_status }})</td>
                                    <td class="px-4 py-3">
                                        @if ($listing->is_draft)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Draft</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-[#E8F5E9] text-[#388E3C] text-[11px] font-bold">Live</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($listing->is_draft)
                                            <form method="POST" action="{{ route('shopkeeper.listings.publish', $listing) }}" class="inline-flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" step="0.01" min="0.01" name="price" required placeholder="₹ Price"
                                                       class="w-24 px-2 py-1 text-xs border border-[#E0E0E0] rounded">
                                                <button type="submit" class="px-2.5 py-1 text-xs bg-[#FB641B] text-white rounded font-bold hover:opacity-95">
                                                    Publish
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('shopkeeper.listings.confirm', $listing) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1 text-xs bg-[#E8F5E9] text-[#388E3C] border border-[#388E3C]/30 rounded hover:opacity-90 font-semibold">
                                                    Still in Stock ✓
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-[#878787]">No listings yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $listings->links() }}</div>
        @endif
    </div>

    <script>
        function barcodeScannerApp(initialMode) {
            return {
                mode: initialMode || 'immediate',
                barcode: '',
                loading: false,
                fetched: false,
                errorMsg: '',
                price: '',
                stockQty: 10,
                saveAsDraft: false,
                cameraOpen: false,
                cameraStatus: 'Point camera at a barcode...',
                stream: null,
                product: {
                    product_id: null,
                    barcode: '',
                    name: '',
                    brand: '',
                    category: '',
                    unit: '',
                    description: '',
                    image: '',
                    source: '',
                },
                async lookup() {
                    const code = this.barcode.trim();
                    if (!code) return;
                    this.loading = true;
                    this.errorMsg = '';
                    try {
                        const res = await fetch(@js(route('shopkeeper.listings.barcode-lookup')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': @js(csrf_token()),
                            },
                            body: JSON.stringify({ barcode: code }),
                        });
                        const data = await res.json();
                        this.fetched = true;
                        if (data.found) {
                            this.product = data;
                        } else {
                            this.errorMsg = data.message || 'Not found online — you can enter the product name and price manually.';
                            this.product = {
                                product_id: null,
                                barcode: code,
                                name: '',
                                brand: '',
                                category: '',
                                unit: '',
                                description: '',
                                image: '',
                                source: 'Manual Entry',
                            };
                        }
                    } catch (_) {
                        this.errorMsg = 'Could not reach barcode service. Please try again.';
                    } finally {
                        this.loading = false;
                    }
                },
                async toggleCamera() {
                    if (this.cameraOpen) {
                        this.stopCamera();
                        return;
                    }
                    if (!navigator.mediaDevices?.getUserMedia) {
                        this.errorMsg = 'Camera access is not supported in this browser. Type or scan with a USB scanner.';
                        return;
                    }
                    try {
                        this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                        this.$refs.video.srcObject = this.stream;
                        this.cameraOpen = true;
                        if ('BarcodeDetector' in window) {
                            const detector = new window.BarcodeDetector();
                            const scanLoop = async () => {
                                if (!this.cameraOpen) return;
                                try {
                                    const codes = await detector.detect(this.$refs.video);
                                    if (codes.length > 0) {
                                        this.barcode = codes[0].rawValue;
                                        this.stopCamera();
                                        this.lookup();
                                        return;
                                    }
                                } catch (_) {}
                                requestAnimationFrame(scanLoop);
                            };
                            requestAnimationFrame(scanLoop);
                        } else {
                            this.cameraStatus = 'Camera active. If auto-detect is unsupported in this browser, type the barcode above.';
                        }
                    } catch (_) {
                        this.errorMsg = 'Unable to open camera. Please allow camera permission or type the barcode.';
                    }
                },
                stopCamera() {
                    this.cameraOpen = false;
                    if (this.stream) {
                        this.stream.getTracks().forEach((t) => t.stop());
                        this.stream = null;
                    }
                }
            };
        }
    </script>
@endsection
