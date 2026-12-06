@extends('layouts.shopkeeper')

@section('title', 'Bulk Product Upload — Nearbi Seller Hub')

@section('content')
    <div class="max-w-5xl mx-auto space-y-6"
         x-data="{
             uploading: false,
             progress: 0,
             summary: null,
             fileError: '',
             jobs: @js($uploadJobs->map(fn ($j) => [
                 'id' => $j->id,
                 'type' => strtoupper((string) ($j->type ?? 'csv')),
                 'status' => $j->status,
                 'processed_rows' => $j->processed_rows ?? 0,
                 'total_rows' => $j->total_rows ?? 0,
                 'date' => $j->created_at?->diffForHumans() ?? 'Just now',
             ])->values()),
             async uploadFile(event) {
                 if (this.uploading) return;
                 const form = event.target;
                 const fileInput = form.querySelector('input[type=file]');
                 if (!fileInput?.files?.length) {
                     this.fileError = 'Please choose a CSV or Excel file.';
                     return;
                 }
                 this.fileError = '';
                 this.summary = null;
                 this.uploading = true;
                 this.progress = 0;

                 const formData = new FormData(form);
                 const res = await window.http.upload(form.action, formData, {
                     onProgress: (pct) => { this.progress = pct; }
                 });

                 this.uploading = false;
                 if (!res.ok) {
                     this.fileError = res.errors?.file?.[0] || res.message || 'Upload failed.';
                     $store.toast.error(this.fileError);
                     return;
                 }

                 this.progress = 100;
                 if (res.data?.job) {
                     this.jobs.unshift({
                         ...res.data.job,
                         date: 'Just now'
                     });
                     this.summary = res.data.job;
                 }
                 form.reset();
                 $store.toast.success(res.message);
             }
         }">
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

                    <form method="POST" action="{{ route('shopkeeper.upload.csv') }}" enctype="multipart/form-data"
                          @submit.prevent="uploadFile($event)" class="space-y-4 text-sm">
                        @csrf
                        <div class="p-4 rounded-xl border border-dashed border-[#2874F0]/50 bg-[#F0F5FF]/50 space-y-2">
                            <label for="bulk-upload-file" class="block text-xs font-semibold text-[#212121]">Choose Spreadsheet (.csv, .xlsx, .xls)</label>
                            <input id="bulk-upload-file" type="file" name="file" accept=".csv,.xlsx,.xls" required
                                   @change="fileError = ''"
                                   class="block w-full text-xs text-[#212121] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#2874F0] file:text-white hover:file:bg-[#1E5BC6]">
                            <p x-show="fileError" x-text="fileError" class="text-xs text-rose-600 font-medium"></p>
                        </div>

                        <!-- Upload Progress Bar -->
                        <div x-show="uploading || progress > 0" x-cloak style="display: none;" class="space-y-1">
                            <div class="flex justify-between text-[11px] font-semibold text-[#212121]">
                                <span x-text="uploading ? 'Uploading spreadsheet...' : 'Upload complete'"></span>
                                <span x-text="progress + '%'"></span>
                            </div>
                            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full bg-[#2874F0] transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                            </div>
                        </div>

                        <button type="submit" :disabled="uploading"
                                class="w-full py-2.5 px-4 bg-[#FB641B] hover:opacity-95 text-white rounded-lg text-xs font-bold uppercase tracking-wide transition disabled:opacity-60 inline-flex items-center justify-center gap-2">
                            <span x-show="uploading" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                            <span x-text="uploading ? 'Uploading...' : 'Upload & Queue Import'"></span>
                        </button>
                    </form>

                    <!-- Inline Summary & Rejected Rows Table -->
                    <div x-show="summary" x-cloak style="display: none;" class="p-3 rounded-lg bg-[#E8F5E9] border border-[#388E3C]/30 text-xs space-y-2">
                        <div class="font-bold text-[#388E3C]">
                            Job #<span x-text="summary?.id"></span> queued (<span x-text="summary?.status"></span>)
                        </div>
                        <div x-show="summary?.errors && summary.errors.length > 0" class="overflow-x-auto bg-white rounded border border-rose-200">
                            <table class="w-full text-[11px] text-left">
                                <thead class="bg-rose-50 text-rose-800">
                                    <tr>
                                        <th class="px-2 py-1">Row</th>
                                        <th class="px-2 py-1">Error</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(err, idx) in (summary?.errors || [])" :key="idx">
                                        <tr class="border-t border-rose-100">
                                            <td class="px-2 py-1 font-mono" x-text="err.row || idx + 1"></td>
                                            <td class="px-2 py-1 text-rose-700" x-text="err.message || JSON.stringify(err)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
                                <template x-for="job in jobs" :key="job.id">
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-[#212121] uppercase" x-text="job.type"></td>
                                        <td class="px-4 py-3">
                                            <span :class="job.status === 'completed' ? 'bg-[#E8F5E9] text-[#388E3C]' : 'bg-[#F0F5FF] text-[#2874F0]'"
                                                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                                  x-text="job.status"></span>
                                        </td>
                                        <td class="px-4 py-3 tabular-nums" x-text="job.processed_rows + ' / ' + job.total_rows"></td>
                                        <td class="px-4 py-3 text-[#878787]" x-text="job.date"></td>
                                    </tr>
                                </template>
                                <tr x-show="jobs.length === 0">
                                    <td colspan="4" class="px-4 py-8 text-center text-[#878787]">No bulk upload jobs yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
