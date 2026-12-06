<!-- Global Toast Stack (top-right, max 3 visible, accessible) -->
<div x-data
     aria-live="polite"
     aria-atomic="false"
     class="fixed top-4 right-4 z-[90] w-[calc(100vw-2rem)] max-w-sm space-y-2 pointer-events-none">
    <template x-for="toast in $store.toast.items" :key="toast.id">
        <div :role="toast.type === 'error' ? 'alert' : 'status'"
             @mouseenter="$store.toast.pauseTimer(toast.id)"
             @mouseleave="$store.toast.resumeTimer(toast.id)"
             x-transition:enter="motion-safe:transition motion-safe:ease-out motion-safe:duration-150"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="motion-safe:transition motion-safe:ease-in motion-safe:duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :class="{
                 'bg-emerald-50 border-emerald-300 text-emerald-900': toast.type === 'success',
                 'bg-rose-50 border-rose-300 text-rose-900': toast.type === 'error',
                 'bg-amber-50 border-amber-300 text-amber-900': toast.type === 'warning',
                 'bg-blue-50 border-blue-300 text-blue-900': toast.type === 'info',
             }"
             class="pointer-events-auto rounded-lg border shadow-lg px-4 py-3 flex items-start gap-3 text-xs sm:text-sm">
            <span class="shrink-0 mt-0.5 font-bold" aria-hidden="true">
                <template x-if="toast.type === 'success'"><span>✓</span></template>
                <template x-if="toast.type === 'error'"><span>!</span></template>
                <template x-if="toast.type === 'warning'"><span>▲</span></template>
                <template x-if="toast.type === 'info'"><span>i</span></template>
            </span>

            <div class="flex-1 min-w-0">
                <p class="font-medium leading-snug break-words" x-text="toast.message"></p>
                <template x-if="toast.action">
                    <button type="button"
                            @click="$store.toast.triggerAction(toast.id)"
                            class="mt-1.5 text-xs font-bold underline hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-current rounded"
                            x-text="toast.action.label"></button>
                </template>
            </div>

            <button type="button"
                    @click="$store.toast.dismiss(toast.id)"
                    aria-label="Dismiss notification"
                    class="shrink-0 p-0.5 rounded opacity-60 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-current">
                &times;
            </button>
        </div>
    </template>
</div>

<!-- Styled Confirmation Dialog (replaces window.confirm) -->
<div x-data
     x-show="$store.confirm.isOpen"
     @keydown.escape.window="if ($store.confirm.isOpen) $store.confirm.resolve(false)"
     x-cloak
     style="display: none;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="nearbi-confirm-title"
     class="fixed inset-0 z-[95] flex items-center justify-center p-4 bg-slate-900/50">
    <div @click.outside="$store.confirm.resolve(false)"
         x-trap.noscroll="$store.confirm.isOpen"
         class="bg-white border border-slate-200 rounded-lg shadow-2xl max-w-md w-full p-5 space-y-4">
        <div class="space-y-1.5">
            <h2 id="nearbi-confirm-title" class="text-base font-bold text-slate-900" x-text="$store.confirm.title"></h2>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="$store.confirm.message"></p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button"
                    @click="$store.confirm.resolve(false)"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#2874F0]"
                    x-text="$store.confirm.cancelLabel"></button>
            <button type="button"
                    @click="$store.confirm.resolve(true)"
                    :class="$store.confirm.tone === 'danger' ? 'bg-rose-600 hover:bg-rose-700 focus:ring-rose-500' : 'bg-[#2874F0] hover:bg-[#1E5BC6] focus:ring-[#2874F0]'"
                    class="px-4 py-2 rounded-lg text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-offset-1"
                    x-text="$store.confirm.confirmLabel"></button>
        </div>
    </div>
</div>

<!-- Session Expired Modal (401 / 419) -->
<div x-data
     x-show="$store.sessionModal.isOpen"
     x-cloak
     style="display: none;"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="nearbi-session-title"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60">
    <div class="bg-white border border-slate-200 rounded-lg shadow-2xl max-w-sm w-full p-5 space-y-4">
        <div class="space-y-1.5">
            <h2 id="nearbi-session-title" class="text-base font-bold text-slate-900">Session Expired</h2>
            <p class="text-xs sm:text-sm text-slate-600" x-text="$store.sessionModal.message"></p>
        </div>
        <div class="flex justify-end">
            <button type="button"
                    @click="$store.sessionModal.redirectNow()"
                    class="px-4 py-2 rounded-lg bg-[#2874F0] hover:bg-[#1E5BC6] text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#2874F0]">
                Sign In Again
            </button>
        </div>
    </div>
</div>
