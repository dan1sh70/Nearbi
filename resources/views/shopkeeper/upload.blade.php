@extends('layouts.shopkeeper')

@section('title', 'Bulk Product Upload — Nearbi Seller Hub')

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-[#212121]">Bulk Product Upload</h1>
                <p class="text-xs sm:text-sm text-[#878787] mt-0.5">Import hundreds of products at once using CSV or Excel (.xlsx / .xls) spreadsheets.</p>
            </div>
            <a href="{{ route('shopkeeper.listings') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-[#E0E0E0] bg-white text-xs font-semibold text-[#2874F0] hover:bg-[#F0F5FF] transition">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Back to Products</span>
            </a>
        </div>

        @if (! $shop || ! $shop->is_verified)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Your shop must be created and approved by an admin before you can bulk-upload products.
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Upload Form (5 cols) -->
                <section class="lg:col-span-5 bg-white rounded-2xl border border-[#E0E0E0] p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-[#212121]">Upload CSV / Excel File</h2>
                        <p class="text-xs text-[#878787] mt-1">Supported columns:</p>
                        <div class="mt-2 p-2.5 rounded-lg bg-[#F1F3F6] border border-[#E0E0E0] font-mono text-[11px] text-[#212121] break-words">
                            barcode, product_name, category, brand, unit, price, stock_quantity, discount_type, discount_value
                        </div>
                    </div>

                    <form method="POST" action="{{ route('shopkeeper.upload.csv') }}" enctype="multipart/form-data" class="space-y-4 text-sm">
                        @csrf
                        <div class="p-4 rounded-xl border border-dashed border-[#2874F0]/50 bg-[#F0F5FF]/50 space-y-2">
                            <label class="block text-xs font-semibold text-[#212121]">Choose Spreadsheet (.csv, .xlsx, .xls)</label>
                            <input type="file" name="file" accept=".csv,.xlsx,.xls" required
                                   class="block w-full text-xs text-[#212121] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#2874F0] file:text-white hover:file:bg-[#1E5BC6]">
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 bg-[#FB641B] hover:opacity-95 text-white rounded-lg text-xs font-bold uppercase tracking-wide transition">
                            Upload &amp; Queue Import
                        </button>
                    </form>
                </section>

                <!-- Recent Upload Jobs (7 cols) -->
                <section class="lg:col-span-7 bg-white rounded-2xl border border-[#E0E0E0] overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E0E0E0]">
                        <h2 class="text-base font-bold text-[#212121]">Recent Bulk Uploads</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#F1F3F6] border-b border-[#E0E0E0] text-[#878787] uppercase">
                                <tr>
                                    <th class="px-4 py-3">Type</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Rows</th>
                                    <th class="px-4 py-3">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E0E0E0]/60">
                                @forelse ($uploadJobs as $job)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-[#212121] uppercase">{{ $job->type ?? 'csv' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $job->status === 'completed' ? 'bg-[#E8F5E9] text-[#388E3C]' : 'bg-[#F0F5FF] text-[#2874F0]' }}">
                                                {{ $job->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 tabular-nums">
                                            {{ $job->processed_rows ?? 0 }} / {{ $job->total_rows ?? 0 }}
                                        </td>
                                        <td class="px-4 py-3 text-[#878787]">{{ $job->created_at?->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-[#878787]">No bulk upload jobs yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
