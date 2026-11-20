@extends('layouts.app')

@section('title', 'Detail Mutasi Persediaan #' . $stockMutation->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('inventory.history.index') }}" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Mutasi #{{ $stockMutation->id }}</h2>
                    @if($stockMutation->status === 'posted')
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            POSTED
                        </span>
                    @elseif($stockMutation->status === 'reversed')
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                            REVERSED
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            DRAFT
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Waktu Transaksi: {{ \Carbon\Carbon::parse($stockMutation->transaction_at)->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('inventory.card', $stockMutation->product_id) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Kartu Stok Produk</span>
            </a>
        </div>
    </div>

    <!-- Alert Khusus Reversal Audit Trail -->
    @if($stockMutation->status === 'reversed' && $stockMutation->reversal)
        <div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 text-purple-900 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-purple-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-xs space-y-1">
                <h4 class="text-sm font-bold text-purple-950">Transaksi Ini Telah Dibatalkan (Reversed)</h4>
                <p class="text-purple-800">
                    Nilai stok transaksi ini telah dinetralkan oleh transaksi pembalik (contra-entry)
                    <a href="{{ route('inventory.history.show', $stockMutation->reversal) }}" class="font-bold underline text-purple-950 hover:text-purple-700">
                        Mutasi #{{ $stockMutation->reversal->id }}
                    </a>. Transaksi asli tetap dipertahankan dalam ledger untuk audit trail akuntansi.
                </p>
            </div>
        </div>
    @elseif($stockMutation->mutation_type === 'reversal' && $stockMutation->reversalOf)
        <div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 text-purple-900 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-purple-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
            </svg>
            <div class="text-xs space-y-1">
                <h4 class="text-sm font-bold text-purple-950">Transaksi Pembalik (Contra-Entry)</h4>
                <p class="text-purple-800">
                    Mutasi ini merupakan contra-entry yang membalikkan transaksi asal
                    <a href="{{ route('inventory.history.show', $stockMutation->reversalOf) }}" class="font-bold underline text-purple-950 hover:text-purple-700">
                        Mutasi #{{ $stockMutation->reversalOf->id }}
                    </a>. Sesuai prinsip akuntansi, transaksi pembalik tidak dapat dibalik ulang (no reversal-of-reversal).
                </p>
            </div>
        </div>
    @endif

    <!-- Kartu Informasi Transaksi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Informasi Mutasi Ledger</h3>
            <span class="text-xs text-slate-400 font-mono">UUID: {{ $stockMutation->batch_uuid ?? 'Non-Batch' }}</span>
        </div>

        <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                <!-- Produk -->
                <div>
                    <span class="text-xs text-slate-400 block font-medium">Produk Barang</span>
                    <span class="font-bold text-slate-900 text-base mt-0.5 block">
                        {{ $stockMutation->product->name ?? '-' }}
                    </span>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="font-mono text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded">
                            {{ $stockMutation->product->code ?? '-' }}
                        </span>
                        <span class="text-xs text-slate-400">
                            {{ $stockMutation->product->category->name ?? 'Tanpa Kategori' }}
                        </span>
                    </div>
                </div>

                <!-- Kuantitas & Arah -->
                <div>
                    <span class="text-xs text-slate-400 block font-medium">Perubahan Kuantitas & Arah</span>
                    <div class="mt-0.5 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold {{ $stockMutation->direction === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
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

                <!-- Tipe Mutasi -->
                <div>
                    <span class="text-xs text-slate-400 block font-medium">Tipe Mutasi</span>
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

                <!-- Supplier & Referensi -->
                <div>
                    <span class="text-xs text-slate-400 block font-medium">Pihak Terkait & Referensi</span>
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

            <!-- Alasan & Catatan -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block font-medium">Alasan / Dasar Transaksi:</span>
                    <p class="font-semibold text-slate-800 mt-0.5">{{ $stockMutation->reason ?? '-' }}</p>
                </div>
                @if($stockMutation->notes)
                    <div class="pt-2 border-t border-slate-200/60">
                        <span class="text-slate-400 block font-medium">Catatan Tambahan:</span>
                        <p class="text-slate-700 mt-0.5 whitespace-pre-line">{{ $stockMutation->notes }}</p>
                    </div>
                @endif
            </div>

            <!-- Audit Trail Pengguna -->
            <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs text-slate-500">
                <div>
                    <span class="text-slate-400 block">Dibuat Oleh:</span>
                    <span class="font-medium text-slate-700">{{ $stockMutation->creator->name ?? 'Sistem' }}</span>
                    <span class="block text-[11px] text-slate-400">{{ $stockMutation->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Diposting Oleh:</span>
                    <span class="font-medium text-slate-700">{{ $stockMutation->poster->name ?? ($stockMutation->creator->name ?? 'Sistem') }}</span>
                    <span class="block text-[11px] text-slate-400">{{ $stockMutation->posted_at ? \Carbon\Carbon::parse($stockMutation->posted_at)->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Reversal (Jika Memenuhi Syarat Domain) -->
        @if($stockMutation->status === 'posted' && $stockMutation->mutation_type !== 'reversal' && !$stockMutation->reversal)
            <div class="p-5 bg-rose-50/50 border-t border-rose-100 flex items-center justify-between">
                <div>
                    <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider">Koreksi Pembatalan (Reversal)</h4>
                    <p class="text-xs text-rose-700 mt-0.5">Transaksi ini sah dan dapat dibatalkan melalui mekanisme contra-entry bila terjadi kesalahan input.</p>
                </div>
                <button
                    type="button"
                    onclick="openReversalModal()"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/30 transition"
                >
                    Batalkan Transaksi (Reversal)
                </button>
            </div>
        @endif
    </div>

    <!-- MODAL KONFIRMASI REVERSAL CONTRA-ENTRY -->
    @if($stockMutation->status === 'posted' && $stockMutation->mutation_type !== 'reversal' && !$stockMutation->reversal)
        <div id="reversalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs hidden">
            <div class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-xl border border-slate-100 space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Konfirmasi Reversal Transaksi #{{ $stockMutation->id }}</h3>
                        <p class="text-xs text-slate-500">Pembalikan mutasi melalui pencatatan contra-entry baru.</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Barang:</span>
                        <span class="font-semibold text-slate-800">{{ $stockMutation->product->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Mutasi Asal:</span>
                        <span class="font-bold {{ $stockMutation->direction === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $stockMutation->direction === 'in' ? '+' : '-' }}{{ $stockMutation->quantity }} {{ $stockMutation->unit->name ?? '' }} ({{ strtoupper($stockMutation->direction) }})
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Arah Contra-Entry:</span>
                        <span class="font-bold text-purple-700">
                            {{ $stockMutation->direction === 'in' ? '- (OUT / Mengurangi)' : '+ (IN / Menambah)' }}
                        </span>
                    </div>
                </div>

                <!-- Form Reversal -->
                <form id="reversalForm" method="POST" action="{{ route('inventory.reversal.store', $stockMutation) }}" class="space-y-4">
                    @csrf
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
                        <p class="text-[11px] text-slate-400 mt-1">Alasan pembatalan wajib diisi untuk kepatuhan audit transparansi keuangan koperasi.</p>
                    </div>

                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/60 text-[11px] text-amber-900">
                        <strong>Perhatian Akuntansi:</strong> Transaksi asli tidak dihapus. Sistem akan memposting contra-entry baru yang menunjuk ke #{{ $stockMutation->id }} dan mengubah status transaksi asli menjadi REVERSED.
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onclick="closeReversalModal()"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            id="btnSubmitReversal"
                            onclick="handleSubmitReversal(this)"
                            class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition"
                        >
                            Ya, Eksekusi Reversal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openReversalModal() {
                document.getElementById('reversalModal').classList.remove('hidden');
                document.getElementById('modal_reason').focus();
            }

            function closeReversalModal() {
                document.getElementById('reversalModal').classList.add('hidden');
            }

            function handleSubmitReversal(btn) {
                const form = document.getElementById('reversalForm');
                const reason = document.getElementById('modal_reason').value.trim();

                if (!reason) {
                    alert('Alasan pembatalan transaksi wajib diisi.');
                    document.getElementById('modal_reason').focus();
                    return false;
                }

                btn.disabled = true;
                btn.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Memproses Reversal...
                `;
                form.submit();
            }
        </script>
    @endif
</div>
@endsection
