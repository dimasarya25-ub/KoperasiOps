@props([
    'id' => 'globalConfirmModal',
])

<div id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="globalConfirmModalTitle"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4 print:hidden">
    <!-- Backdrop -->
    <div data-confirm-backdrop class="fixed inset-0 bg-slate-950/60 backdrop-blur-[1px] transition-opacity"></div>

    <!-- Dialog Panel -->
    <div data-confirm-panel tabindex="-1"
        class="relative z-10 w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl focus:outline-none">
        <div class="p-6 space-y-4">
            <div class="flex items-start gap-4">
                <div id="globalConfirmModalIconWrapper"
                    class="w-11 h-11 rounded-2xl border bg-rose-100 text-rose-600 border-rose-200 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1 space-y-1.5">
                    <h2 id="globalConfirmModalTitle" class="text-base font-bold text-slate-900 leading-snug">
                        Konfirmasi Tindakan
                    </h2>
                    <p id="globalConfirmModalMessage" class="text-sm text-slate-600 leading-relaxed">
                        Apakah Anda yakin ingin melanjutkan tindakan ini?
                    </p>
                </div>
            </div>

            <div id="globalConfirmModalConsequenceBox"
                class="hidden rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-600 leading-relaxed">
                <span class="font-semibold text-slate-700">Dampak tindakan:</span>
                <span id="globalConfirmModalConsequence"></span>
            </div>

            <div id="globalConfirmModalError"
                role="alert"
                class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800 flex items-start gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                        clip-rule="evenodd" />
                </svg>
                <span id="globalConfirmModalErrorMessage"></span>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200/80 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <button type="button" id="globalConfirmModalCancel"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-100 transition disabled:opacity-60 disabled:cursor-not-allowed">
                Batal
            </button>
            <button type="button" id="globalConfirmModalConfirm"
                class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed bg-rose-600 hover:bg-rose-700 focus-visible:ring-rose-500 text-white">
                <svg id="globalConfirmModalSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="globalConfirmModalConfirmLabel">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

