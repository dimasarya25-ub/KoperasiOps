@extends('layouts.app')

@section('title', 'Detail Mutasi Persediaan #' . $stockMutation->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-ui.page-header
        :title="'Mutasi #' . $stockMutation->id"
        :description="'Waktu Transaksi: ' . \Carbon\Carbon::parse($stockMutation->transaction_at)->translatedFormat('d F Y, H:i') . ' WIB'"
        :badge="strtoupper($stockMutation->status)"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Riwayat Mutasi', 'url' => route('inventory.history.index')],
            ['label' => 'Mutasi #' . $stockMutation->id],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.history.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali ke Riwayat
            </a>
            <a href="{{ route('inventory.card', $stockMutation->product_id) }}"
                class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Kartu Stok Produk</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Alert Khusus Reversal Audit Trail -->
    @if($stockMutation->status === 'reversed' && $stockMutation->reversal)
        <x-ui.alert type="warning" title="Transaksi Ini Telah Dibatalkan (Reversed)">
            <p class="text-xs leading-relaxed">
                Nilai stok transaksi ini telah dinetralkan oleh transaksi pembalik (contra-entry)
                <a href="{{ route('inventory.history.show', $stockMutation->reversal) }}" class="font-bold underline hover:text-amber-950">
                    Mutasi #{{ $stockMutation->reversal->id }}
                </a>. Transaksi asli tetap dipertahankan dalam ledger untuk audit trail akuntansi.
            </p>
        </x-ui.alert>
    @elseif($stockMutation->mutation_type === 'reversal' && $stockMutation->reversalOf)
        <x-ui.alert type="info" title="Transaksi Pembalik (Contra-Entry)">
            <p class="text-xs leading-relaxed">
                Mutasi ini merupakan contra-entry yang membalikkan transaksi asal
                <a href="{{ route('inventory.history.show', $stockMutation->reversalOf) }}" class="font-bold underline hover:text-sky-950">
                    Mutasi #{{ $stockMutation->reversalOf->id }}
                </a>. Sesuai prinsip akuntansi, transaksi pembalik tidak dapat dibalik ulang.
            </p>
        </x-ui.alert>
    @endif

    <!-- Kartu Informasi Transaksi -->
    <x-ui.card title="Informasi Mutasi Ledger" padding="p-6">
        <x-slot:headerActions>
            <span class="text-xs text-slate-500 font-mono">Batch: {{ $stockMutation->batch_uuid ?? 'Non-Batch' }}</span>
        </x-slot:headerActions>

        <div class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                <div>
                    <span class="text-xs text-slate-500 block font-medium">Produk Barang</span>
                    <span class="font-bold text-slate-900 text-base mt-0.5 block">
                        {{ $stockMutation->product->name ?? '—' }}
                    </span>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="font-mono text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/80">
                            {{ $stockMutation->product->code ?? '—' }}
                        </span>
                        <span class="text-xs text-slate-500">
                            {{ $stockMutation->product->category->name ?? 'Tanpa Kategori' }}
                        </span>
                    </div>
                </div>

                <div>
                    <span class="text-xs text-slate-500 block font-medium">Perubahan Kuantitas &amp; Arah</span>
                    <div class="mt-0.5 flex flex-wrap items-baseline gap-2">
                        <span class="text-2xl font-extrabold tabular-nums {{ $stockMutation->direction === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $stockMutation->direction === 'in' ? '+' : '-' }}{{ number_format($stockMutation->quantity, 0, ',', '.') }}
                        </span>
                        <span class="text-sm font-semibold text-slate-600">
                            {{ $stockMutation->unit->name ?? 'Pcs' }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $stockMutation->direction === 'in' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            {{ $stockMutation->direction === 'in' ? 'Barang Masuk (IN)' : 'Barang Keluar (OUT)' }}
                        </span>
                    </div>
                </div>

                <div>
                    <span class="text-xs text-slate-500 block font-medium">Tipe Mutasi</span>
                    <span class="font-semibold text-slate-800 mt-1 block">
                        @if($stockMutation->mutation_type === 'initial_stock') Inisialisasi Saldo Awal
                        @elseif($stockMutation->mutation_type === 'purchase') Pembelian Barang Masuk
                        @elseif($stockMutation->mutation_type === 'internal_use') Pemakaian Internal Kantor
                        @elseif($stockMutation->mutation_type === 'donation') Pemberian / Donasi Sosial
                        @elseif($stockMutation->mutation_type === 'adjustment') Penyesuaian Opname Fisik
                        @elseif($stockMutation->mutation_type === 'reversal') Reversal (Contra-entry)
                        @else {{ $stockMutation->mutation_type }}
                        @endif
                    </span>
                    <span class="text-xs font-mono text-slate-400 mt-0.5 block">mutation_type: {{ $stockMutation->mutation_type }}</span>
                </div>

                <div>
                    <span class="text-xs text-slate-500 block font-medium">Pihak Terkait &amp; Referensi</span>
                    <div class="mt-1 text-slate-800">
                        @if($stockMutation->supplier)
                            <div class="font-semibold">{{ $stockMutation->supplier->name }}</div>
                        @else
                            <div class="text-slate-400 italic">Tidak ada supplier rekanan</div>
                        @endif

                        @if($stockMutation->reference_number)
                            <div class="font-mono text-xs text-slate-600 mt-0.5">No. Referensi: {{ $stockMutation->reference_number }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 text-xs">
                <div>
                    <span class="text-slate-500 block font-medium">Alasan / Dasar Transaksi</span>
                    <p class="font-semibold text-slate-800 mt-0.5">{{ $stockMutation->reason ?? '—' }}</p>
                </div>
                @if($stockMutation->notes)
                    <div class="pt-2 border-t border-slate-200/80">
                        <span class="text-slate-500 block font-medium">Catatan Tambahan</span>
                        <p class="text-slate-700 mt-0.5 whitespace-pre-line">{{ $stockMutation->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs text-slate-500">
                <div>
                    <span class="text-slate-500 block">Dibuat Oleh</span>
                    <span class="font-medium text-slate-700">{{ $stockMutation->creator->name ?? 'Sistem' }}</span>
                    <span class="block text-[11px] text-slate-400">{{ $stockMutation->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Diposting Oleh</span>
                    <span class="font-medium text-slate-700">{{ $stockMutation->poster->name ?? ($stockMutation->creator->name ?? 'Sistem') }}</span>
                    <span class="block text-[11px] text-slate-400">{{ $stockMutation->posted_at ? \Carbon\Carbon::parse($stockMutation->posted_at)->translatedFormat('d M Y, H:i') . ' WIB' : '—' }}</span>
                </div>
            </div>
        </div>

        @if($stockMutation->status === 'posted' && $stockMutation->mutation_type !== 'reversal' && !$stockMutation->reversal)
            <x-slot:footer>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider">Koreksi Pembatalan (Reversal)</h4>
                        <p class="text-xs text-rose-700 mt-0.5">Transaksi ini sah dan dapat dibatalkan melalui contra-entry apabila terjadi kesalahan input.</p>
                    </div>
                    <button
                        type="button"
                        onclick="openReversalModal()"
                        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer shrink-0"
                    >
                        Batalkan Transaksi (Reversal)
                    </button>
                </div>
            </x-slot:footer>
        @endif
    </x-ui.card>

    <!-- MODAL KONFIRMASI REVERSAL CONTRA-ENTRY -->
    @if($stockMutation->status === 'posted' && $stockMutation->mutation_type !== 'reversal' && !$stockMutation->reversal)
        <div id="reversalModal" role="dialog" aria-modal="true" aria-labelledby="reversalModalTitle"
            onclick="if (event.target === this) closeReversalModal()"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-[1px] hidden">
            <div class="bg-white w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl p-6 shadow-2xl border border-slate-200 space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="reversalModalTitle" class="text-base font-bold text-slate-900">Konfirmasi Reversal Transaksi #{{ $stockMutation->id }}</h3>
                        <p class="text-xs text-slate-500">Pembalikan mutasi melalui pencatatan contra-entry baru.</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Barang:</span>
                        <span class="font-semibold text-slate-800 text-right">{{ $stockMutation->product->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Mutasi Asal:</span>
                        <span class="font-bold tabular-nums {{ $stockMutation->direction === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $stockMutation->direction === 'in' ? '+' : '-' }}{{ $stockMutation->quantity }} {{ $stockMutation->unit->name ?? '' }} ({{ strtoupper($stockMutation->direction) }})
                        </span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Arah Contra-Entry:</span>
                        <span class="font-bold text-purple-700">
                            {{ $stockMutation->direction === 'in' ? '- (OUT / Mengurangi)' : '+ (IN / Menambah)' }}
                        </span>
                    </div>
                </div>

                <form id="reversalForm" method="POST" action="{{ route('inventory.reversal.store', $stockMutation) }}" class="space-y-4">
                    @csrf

                    <div id="reversalModalError" role="alert"
                        class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800 font-medium"></div>

                    <div>
                        <label for="modal_reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Alasan Pembatalan / Reversal <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="modal_reason"
                            name="reason"
                            rows="3"
                            required
                            maxlength="500"
                            placeholder="Wajib mengisi alasan pembatalan (misal: Salah input kuantitas barang masuk, retur faktur dari supplier, dll)..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition"
                        ></textarea>
                        <p class="text-[11px] text-slate-500 mt-1">Alasan pembatalan wajib diisi untuk kepatuhan audit transparansi keuangan koperasi.</p>
                    </div>

                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-[11px] text-amber-900 leading-relaxed">
                        <strong>Perhatian Akuntansi:</strong> Transaksi asli tidak dihapus. Sistem akan memposting contra-entry baru yang menunjuk ke #{{ $stockMutation->id }} dan mengubah status transaksi asli menjadi REVERSED.
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            id="btnCancelReversal"
                            onclick="closeReversalModal()"
                            class="min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer disabled:opacity-60"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            id="btnSubmitReversal"
                            onclick="handleSubmitReversal(this)"
                            class="min-h-[40px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            Ya, Eksekusi Reversal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            let reversalSubmitting = false;

            function openReversalModal() {
                const modal = document.getElementById('reversalModal');
                const err = document.getElementById('reversalModalError');
                if (err) {
                    err.textContent = '';
                    err.classList.add('hidden');
                }
                modal?.classList.remove('hidden');
                document.getElementById('modal_reason')?.focus();
            }

            function closeReversalModal() {
                if (reversalSubmitting) return;
                document.getElementById('reversalModal')?.classList.add('hidden');
            }

            function handleSubmitReversal(btn) {
                if (reversalSubmitting) return;

                const form = document.getElementById('reversalForm');
                const reasonEl = document.getElementById('modal_reason');
                const errEl = document.getElementById('reversalModalError');
                const cancelBtn = document.getElementById('btnCancelReversal');
                const reason = reasonEl.value.trim();

                if (!reason) {
                    if (errEl) {
                        errEl.textContent = 'Alasan pembatalan transaksi wajib diisi.';
                        errEl.classList.remove('hidden');
                    }
                    reasonEl.focus();
                    return;
                }

                reversalSubmitting = true;
                btn.disabled = true;
                if (cancelBtn) cancelBtn.disabled = true;
                btn.textContent = 'Memproses Reversal...';
                form.submit();
            }

            document.addEventListener('keydown', (event) => {
                const modal = document.getElementById('reversalModal');
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeReversalModal();
                }
            });
        </script>
    @endif
</div>
@endsection
