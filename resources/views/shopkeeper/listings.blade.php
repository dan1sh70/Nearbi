@extends('layouts.shopkeeper')

@section('title', 'Inventory & Barcode Scanner — Nearbi Seller Hub')

@section('content')
    <script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="bg-white border border-[#E0E0E0] rounded-[4px] px-5 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-[#212121]">Inventory &amp; Barcode Scanner</h1>
                <p class="text-xs text-[#878787] mt-0.5">Scan a barcode to fetch product details, set your price now, or save as draft.</p>
            </div>
            <a href="{{ route('shopkeeper.upload') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[4px] border border-[#E0E0E0] bg-white text-xs font-semibold text-[#2874F0] hover:bg-[#F0F5FF] transition">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                <span>Bulk Product Upload</span>
            </a>
        </div>

        @if (! $shop || ! $shop->is_verified)
            <div class="p-4 rounded-[4px] bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Your shop must be created and approved by an admin before you can manage listings.
            </div>
        @else
            <!-- Barcode Pricing Mode Setting -->
            <section class="bg-white border border-[#E0E0E0] rounded-[4px] p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-[#212121]">Barcode Scanning Price Setting</h2>
                    <p class="text-xs text-[#878787] mt-0.5">Choose whether to enter the product price right when scanning or save scanned items as drafts to price later.</p>
                </div>

                <form method="POST" action="{{ route('shopkeeper.listings.barcode-settings') }}" class="flex flex-wrap items-center gap-2 shrink-0">
                    @csrf
                    @method('PATCH')
                    <select name="barcode_pricing_mode" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs font-semibold border border-[#E0E0E0] rounded-[4px] bg-white text-[#212121] focus:border-[#2874F0] focus:ring-1 focus:ring-[#2874F0]">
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
            <section class="bg-white border border-[#E0E0E0] rounded-[4px] p-5 space-y-4"
                     x-data="barcodeScannerApp(@js($shop->barcode_pricing_mode ?? 'immediate'))">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#212121] flex items-center gap-2">
                            <i data-lucide="scan-barcode" class="w-4 h-4 text-[#2874F0]"></i>
                            <span>Scan Barcode to Add Product</span>
                        </h2>
                        <p class="text-xs text-[#878787]">Fetches product name, brand, unit, description &amp; image automatically via free barcode databases (Open Food Facts / UPCitemdb).</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="startManualEntry()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#E0E0E0] bg-white text-[#212121] text-xs font-bold hover:bg-[#F1F3F6] transition">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-[#FB641B]"></i>
                            <span>Add Without Barcode</span>
                        </button>
                        <button type="button" @click="toggleCamera()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#E0E0E0] bg-[#F0F5FF] text-[#2874F0] text-xs font-bold hover:bg-blue-100/70 transition">
                            <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                            <span x-text="cameraOpen ? 'Stop Camera' : 'Camera Scan'"></span>
                        </button>
                    </div>
                </div>

                <!-- Camera Preview with Red -> Green Barcode Target Rectangle -->
                <div x-show="cameraOpen" style="display: none;" class="rounded-[4px] overflow-hidden border border-[#E0E0E0] bg-black max-w-lg relative">
                    <video x-ref="video" class="w-full h-72 object-cover" autoplay playsinline muted></video>
                    <div class="absolute inset-0 bottom-8 flex items-center justify-center pointer-events-none">
                        <div id="barcode-scan-frame"
                             :class="scanSuccess ? 'border-[#388E3C] bg-[#388E3C]/15' : 'border-red-500 bg-red-500/5'"
                             class="w-[82%] max-w-[320px] h-36 border-2 rounded-[4px] shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] transition-colors duration-200 flex items-center justify-center relative">
                            <div :class="scanSuccess ? 'bg-[#388E3C]' : 'bg-red-500/80'"
                                 class="w-[90%] h-0.5 transition-colors duration-200"></div>
                        </div>
                    </div>
                    <div class="relative z-10 p-2 bg-black/85 text-white text-[11px] text-center font-medium"
                         :class="scanSuccess ? 'text-emerald-300 font-bold' : 'text-white'"
                         x-text="cameraStatus"></div>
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

                <div x-show="errorMsg" style="display: none;" class="p-3 rounded-[4px] bg-amber-50 border border-amber-200 text-amber-800 text-xs flex flex-wrap items-center justify-between gap-2">
                    <span x-text="errorMsg"></span>
                    <a :href="'https://www.google.com/search?q=' + encodeURIComponent(product.barcode || barcode)" target="_blank"
                       class="font-bold text-[#2874F0] hover:underline shrink-0">
                        Check barcode on Google ↗
                    </a>
                </div>

                <!-- Fetched / Manual Product Form -->
                <form x-show="fetched" style="display: none;" method="POST" action="{{ route('shopkeeper.listings.barcode-save') }}"
                      enctype="multipart/form-data"
                      class="rounded-[4px] border border-[#E0E0E0] bg-[#F1F3F6]/50 p-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    @csrf
                    <input type="hidden" name="barcode" :value="product.barcode">
                    <input type="hidden" name="product_id" :value="product.product_id || ''">
                    <input type="hidden" name="image" :value="product.image || ''">
                    <input type="hidden" name="save_as_draft" :value="saveAsDraft ? 1 : 0">

                    <!-- Product Image Preview + Optional Photo Upload -->
                    <div class="md:col-span-3 space-y-2">
                        <div class="aspect-square rounded-[4px] bg-white border border-[#E0E0E0] overflow-hidden flex items-center justify-center p-2">
                            <img x-show="product.image" :src="product.image" :alt="product.name" class="w-full h-full object-contain">
                            <i x-show="!product.image" data-lucide="package" class="w-10 h-10 text-slate-300"></i>
                        </div>
                        <div class="text-center">
                            <span class="px-2 py-0.5 rounded bg-[#F0F5FF] text-[#2874F0] text-[10px] font-bold" x-text="product.source || 'Manual Entry'"></span>
                        </div>
                        <div x-show="!product.product_id">
                            <label class="block text-[10px] font-semibold text-[#878787] mb-1">Upload / Snap Photo</label>
                            <input type="file" name="image_file" accept="image/*" capture="environment"
                                   @change="if ($event.target.files[0]) product.image = URL.createObjectURL($event.target.files[0])"
                                   class="block w-full text-[10px] text-[#212121] file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:font-semibold file:bg-[#2874F0] file:text-white">
                        </div>
                    </div>

                    <!-- Product Details + Price-Only Input -->
                    <div class="md:col-span-9 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Product Name *</label>
                                <input type="text" name="name" x-model="product.name" required placeholder="e.g. Classmate Notebook 172 Pages"
                                       class="w-full px-3 py-2 text-sm font-semibold border border-[#E0E0E0] rounded-[4px] bg-white focus:border-[#2874F0]">
                            </div>
                            <div class="relative">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Brand</label>
                                <input type="text" name="brand" x-model="product.brand" autocomplete="off"
                                       @focus="openDropdown('brand')" @keyup="openDropdown('brand')" @keydown.escape="closeDropdown('brand')" @blur="closeDropdown('brand')"
                                       placeholder="e.g. Classmate"
                                       class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-[4px] bg-white focus:border-[#2874F0]">
                                <div x-show="dropdownOpen === 'brand' && filteredSuggestions('brand').length > 0"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-[#E0E0E0] rounded-[4px] shadow-lg max-h-44 overflow-y-auto">
                                    <template x-for="item in filteredSuggestions('brand')" :key="'brand-' + item">
                                        <button type="button"
                                                @mousedown.prevent="selectSuggestion('brand', item)"
                                                class="w-full text-left px-3 py-1.5 text-xs text-[#212121] hover:bg-[#F1F5FF] hover:text-[#2874F0] transition border-b border-[#F5F5F5] last:border-b-0"
                                                x-text="item"></button>
                                    </template>
                                </div>
                            </div>
                            <div class="relative">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Unit / Pack Size</label>
                                <input type="text" name="unit" x-model="product.unit" autocomplete="off"
                                       @focus="openDropdown('unit')" @keyup="openDropdown('unit')" @keydown.escape="closeDropdown('unit')" @blur="closeDropdown('unit')"
                                       placeholder="e.g. 172 pages / 200g"
                                       class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-[4px] bg-white focus:border-[#2874F0]">
                                <div x-show="dropdownOpen === 'unit' && filteredSuggestions('unit').length > 0"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-[#E0E0E0] rounded-[4px] shadow-lg max-h-44 overflow-y-auto">
                                    <template x-for="item in filteredSuggestions('unit')" :key="'unit-' + item">
                                        <button type="button"
                                                @mousedown.prevent="selectSuggestion('unit', item)"
                                                class="w-full text-left px-3 py-1.5 text-xs text-[#212121] hover:bg-[#F1F5FF] hover:text-[#2874F0] transition border-b border-[#F5F5F5] last:border-b-0"
                                                x-text="item"></button>
                                    </template>
                                </div>
                            </div>
                            <div class="relative">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Category (Auto)</label>
                                <input type="text" name="category" x-model="product.category" autocomplete="off"
                                       @focus="openDropdown('category')" @keyup="openDropdown('category')" @keydown.escape="closeDropdown('category')" @blur="closeDropdown('category')"
                                       placeholder="Auto-detected or type..."
                                       class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-[4px] bg-white focus:border-[#2874F0]">
                                <div x-show="dropdownOpen === 'category' && filteredSuggestions('category').length > 0"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-[#E0E0E0] rounded-[4px] shadow-lg max-h-44 overflow-y-auto">
                                    <template x-for="item in filteredSuggestions('category')" :key="'cat-' + item">
                                        <button type="button"
                                                @mousedown.prevent="selectSuggestion('category', item)"
                                                class="w-full text-left px-3 py-1.5 text-xs text-[#212121] hover:bg-[#F1F5FF] hover:text-[#2874F0] transition border-b border-[#F5F5F5] last:border-b-0"
                                                x-text="item"></button>
                                    </template>
                                </div>
                            </div>
                            <div class="sm:col-span-3 text-xs text-[#878787]">
                                Barcode: <strong class="font-mono text-[#212121]" x-text="product.barcode || 'None (Manual Upload)'"></strong>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-[#878787] mb-1">Description (Optional)</label>
                                <input type="text" name="description" x-model="product.description"
                                       placeholder="Short product details, flavour, or pack info..."
                                       class="w-full px-3 py-1.5 text-xs border border-[#E0E0E0] rounded-[4px] bg-white focus:border-[#2874F0]">
                            </div>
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

            <!-- Inventory Product Cards Grid (Same Card Style as Main Platform + Edit Price) -->
            <div class="bg-white rounded-[4px] border border-[#E0E0E0] overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b border-[#E0E0E0] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs font-semibold">
                        <a href="{{ route('shopkeeper.listings', ['status' => 'all']) }}"
                           class="px-3 py-1.5 rounded-[4px] {{ ($statusFilter ?? 'all') === 'all' ? 'bg-[#2874F0] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            All
                        </a>
                        <a href="{{ route('shopkeeper.listings', ['status' => 'active']) }}"
                           class="px-3 py-1.5 rounded-[4px] {{ ($statusFilter ?? 'all') === 'active' ? 'bg-[#2874F0] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            Live
                        </a>
                        <a href="{{ route('shopkeeper.listings', ['status' => 'draft']) }}"
                           class="px-3 py-1.5 rounded-[4px] {{ ($statusFilter ?? 'all') === 'draft' ? 'bg-[#FB641B] text-white' : 'bg-[#F1F3F6] text-[#212121]' }}">
                            Drafts ({{ $draftsCount ?? 0 }})
                        </a>
                    </div>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                    @forelse ($listings as $listing)
                        <div x-data="{ editing: {{ $listing->is_draft ? 'true' : 'false' }} }"
                             class="group rounded-xl bg-white border border-[#E0E0E0] hover:border-[#2874F0]/50 hover:shadow-md transition flex flex-col overflow-hidden h-full text-left">
                            <!-- Edge-to-Edge Image -->
                            <div class="relative aspect-[4/3] bg-[#F8F5F0] overflow-hidden flex items-center justify-center">
                                @if ($listing->product?->images[0] ?? null)
                                    <img src="{{ $listing->product->images[0] }}" alt="{{ $listing->product->name }}"
                                         loading="lazy" decoding="async"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                @else
                                    <i data-lucide="package" class="w-10 h-10 text-slate-300"></i>
                                @endif

                                @if ($listing->is_draft)
                                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full bg-[#FB641B] text-white text-[10px] font-bold uppercase">
                                        Draft
                                    </span>
                                @elseif ($listing->discount_label)
                                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full bg-[#388E3C] text-white text-[10px] font-bold uppercase">
                                        {{ $listing->discount_label }}
                                    </span>
                                @endif

                                <!-- Delete Listing Button -->
                                <form method="POST" action="{{ route('shopkeeper.listings.destroy', $listing) }}"
                                      onsubmit="return confirm('Remove this product from your store?')"
                                      class="absolute top-2.5 right-2.5">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Delete {{ $listing->product?->name }}" title="Delete product"
                                            class="w-7 h-7 rounded-full bg-white/90 hover:bg-rose-600 text-[#212121] hover:text-white shadow-sm flex items-center justify-center transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>

                            <!-- Card Body + Edit Price Option -->
                            <div class="p-3 sm:p-3.5 flex flex-col gap-1.5 flex-1">
                                <h3 class="text-[13px] sm:text-sm font-semibold text-[#212121] line-clamp-1">
                                    {{ $listing->product?->name }}{{ $listing->product?->unit ? ' · ' . $listing->product->unit : '' }}
                                </h3>

                                <div x-show="!editing" class="space-y-1.5 flex-1 flex flex-col">
                                    <div class="flex items-baseline gap-2 tabular-nums">
                                        @if ($listing->is_draft)
                                            <span class="text-xs font-bold text-[#FB641B]">Price not set</span>
                                        @else
                                            <span class="text-sm sm:text-[15px] font-bold text-[#212121]">
                                                ₹{{ number_format((float) $listing->discounted_price, 0) }}
                                            </span>
                                            @if ($listing->price > $listing->discounted_price)
                                                <span class="text-xs text-[#878787] line-through">
                                                    ₹{{ number_format((float) $listing->price, 0) }}
                                                </span>
                                            @endif
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 text-xs text-[#878787]">
                                        <i data-lucide="store" class="w-3.5 h-3.5 text-[#2874F0] shrink-0"></i>
                                        <span class="truncate">{{ $listing->stock_quantity }} in stock</span>
                                    </div>

                                    <div class="pt-2 mt-auto flex items-center gap-1.5">
                                        <button type="button" @click="editing = true"
                                                class="flex-1 py-1.5 px-2.5 rounded-[4px] border border-[#2874F0] text-[#2874F0] hover:bg-[#F0F5FF] text-[11px] font-bold transition">
                                            Edit Price
                                        </button>
                                        <form method="POST" action="{{ route('shopkeeper.listings.confirm', $listing) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Confirm stock"
                                                    class="py-1.5 px-2.5 rounded-[4px] bg-[#E8F5E9] text-[#388E3C] text-[11px] font-bold hover:opacity-90">
                                                ✓
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Inline Set / Edit Price Form -->
                                <form x-show="editing" method="POST" action="{{ route('shopkeeper.listings.publish', $listing) }}"
                                      class="space-y-2 pt-1 mt-auto">
                                    @csrf
                                    @method('PATCH')
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="number" step="0.01" min="0.01" name="price"
                                               value="{{ $listing->price > 0 ? $listing->price : '' }}" required placeholder="₹ Price"
                                               class="w-full px-2 py-1.5 text-xs font-bold border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0]">
                                        <input type="number" min="0" name="stock_quantity"
                                               value="{{ $listing->stock_quantity }}" placeholder="Qty"
                                               class="w-full px-2 py-1.5 text-xs border border-[#E0E0E0] rounded-[4px] focus:border-[#2874F0]">
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="submit"
                                                class="flex-1 py-1.5 px-2.5 rounded-[4px] bg-[#FB641B] text-white text-[11px] font-bold hover:opacity-95">
                                            {{ $listing->is_draft ? 'Publish' : 'Save Price' }}
                                        </button>
                                        @if (! $listing->is_draft)
                                            <button type="button" @click="editing = false"
                                                    class="py-1.5 px-2 rounded-[4px] border border-[#E0E0E0] text-[11px] text-[#878787] hover:text-[#212121]">
                                                Cancel
                                            </button>
                                        @endif
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-10 text-center text-xs sm:text-sm text-[#878787]">
                            No listings yet. Scan a barcode above or add a product from the catalogue.
                        </div>
                    @endforelse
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
                scanSuccess: false,
                cameraStatus: 'Place barcode inside the red rectangle',
                stream: null,
                codeReader: null,
                dropdownOpen: null,
                suggestions: {
                    brand: @js($brandSuggestions ?? []),
                    unit: @js($unitSuggestions ?? []),
                    category: @js($categorySuggestions ?? []),
                },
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
                openDropdown(field) {
                    this.dropdownOpen = field;
                },
                closeDropdown(field) {
                    if (this.dropdownOpen === field) {
                        this.dropdownOpen = null;
                    }
                },
                selectSuggestion(field, value) {
                    this.product[field] = value;
                    this.dropdownOpen = null;
                },
                startManualEntry() {
                    this.stopCamera();
                    this.errorMsg = '';
                    this.barcode = '';
                    this.fetched = true;
                    this.product = {
                        product_id: null,
                        barcode: '',
                        name: '',
                        brand: '',
                        category: '',
                        unit: '',
                        description: '',
                        image: '',
                        source: 'Manual Entry',
                    };
                },
                filteredSuggestions(field) {
                    const list = this.suggestions[field] || [];
                    const q = (this.product[field] || '').trim().toLowerCase();
                    if (!q) return list.slice(0, 12);
                    const starts = [];
                    const contains = [];
                    for (const item of list) {
                        const lower = item.toLowerCase();
                        if (lower.startsWith(q)) starts.push(item);
                        else if (lower.includes(q)) contains.push(item);
                    }
                    return starts.concat(contains).slice(0, 12);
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
                        this.scanSuccess = false;
                        this.cameraStatus = 'Place barcode inside the red rectangle';
                        this.stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }
                        });
                        this.$refs.video.srcObject = this.stream;
                        await this.$refs.video.play();
                        this.cameraOpen = true;

                        const onDetected = (rawCode) => {
                            if (!this.cameraOpen || this.scanSuccess || !rawCode) return;
                            this.barcode = rawCode;
                            this.scanSuccess = true;
                            this.cameraStatus = 'Scan complete ✓ ' + this.barcode;
                            setTimeout(() => {
                                this.stopCamera();
                                this.lookup();
                            }, 650);
                        };

                        if (window.ZXing && window.ZXing.BrowserMultiFormatReader) {
                            this.codeReader = new window.ZXing.BrowserMultiFormatReader();
                            this.codeReader.decodeFromStream(this.stream, this.$refs.video, (result) => {
                                if (result && result.getText) {
                                    onDetected(result.getText());
                                }
                            });
                        } else if ('BarcodeDetector' in window) {
                            const detector = new window.BarcodeDetector({
                                formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code']
                            });
                            const scanLoop = async () => {
                                if (!this.cameraOpen || this.scanSuccess) return;
                                try {
                                    const codes = await detector.detect(this.$refs.video);
                                    if (codes.length > 0) {
                                        onDetected(codes[0].rawValue);
                                        return;
                                    }
                                } catch (_) {}
                                requestAnimationFrame(scanLoop);
                            };
                            requestAnimationFrame(scanLoop);
                        } else {
                            this.cameraStatus = 'Camera active. Align barcode in the red box or type it above.';
                        }
                    } catch (_) {
                        this.errorMsg = 'Unable to open camera. Please allow camera permission or type the barcode.';
                    }
                },
                stopCamera() {
                    this.cameraOpen = false;
                    if (this.codeReader) {
                        try { this.codeReader.reset(); } catch (_) {}
                        this.codeReader = null;
                    }
                    if (this.stream) {
                        this.stream.getTracks().forEach((t) => t.stop());
                        this.stream = null;
                    }
                }
            };
        }
    </script>
@endsection
