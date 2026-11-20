@extends('layouts.app')

@section('title', 'Inisialisasi Saldo Awal — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Inisialisasi Saldo Awal</h2>
            <p class="text-sm text-slate-500 mt-1">Pencatatan titik mula saldo persediaan fisik barang koperasi.</p>
        </div>
        <a href="{{ route('inventory.overview') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <!-- Alert Ketentuan Bisnis Khusus Saldo Awal -->
    <div class="rounded-2xl bg-teal-50/70 border border-teal-200/80 p-5 text-teal-900 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-teal-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="space-y-1 text-xs">
                <h4 class="text-sm font-bold text-teal-950">Aturan Mutlak Saldo Awal (Pure Transaction Ledger):</h4>
                <ul class="list-disc list-inside space-y-0.5 text-teal-800">
                    <li>Setiap produk barang fisik hanya dapat memiliki <strong>satu kali riwayat saldo awal</strong> sepanjang siklus hidupnya.</li>
                    <li>Produk yang sudah pernah memiliki saldo awal (baik berstatus draft, posted, atau reversed) tidak dapat diinisialisasi ulang.</li>
                    <li>Koreksi saldo fisik di masa mendatang wajib dilakukan melalui modul <strong>Opname Stok (Stock Adjustment)</strong>, bukan saldo awal.</li>
                </ul>
            </div>
        </div>
    </div>

    @if($products->isEmpty())
        <!-- Empty State Bila Tidak Ada Produk yang Eligible -->
        <div class="bg-white p-8 rounded-2xl border border-slate-200/80 shadow-xs text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Tidak Ada Produk yang Memerlukan Saldo Awal</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto">
                    Seluruh produk barang fisik koperasi yang aktif telah memiliki catatan saldo awal, atau belum ada produk fisik yang terdaftar dalam katalog.
                </p>
            </div>
            <div class="pt-2 flex items-center justify-center gap-3">
                <a href="{{ route('master.products.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Produk Baru</span>
                </a>
                <a href="{{ route('inventory.overview') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                    Kembali ke Overview
                </a>
            </div>
        </div>
    @else
        <!-- Form Saldo Awal -->
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs">
            <form id="initialStockForm" method="POST" action="{{ route('inventory.initial-stock.store') }}" class="space-y-6">
                @csrf

                <!-- Pilih Produk Barang -->
                <div>
                    <label for="product_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Pilih Produk Barang Fisik <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="product_id"
                        name="product_id"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @enderror"
                        onchange="onProductSelectChange(this)"
                    >
                        <option value="">-- Pilih Produk Barang yang Belum Memiliki Saldo Awal --</option>
                        @foreach($products as $prod)
                            <option
                                value="{{ $prod->id }}"
                                data-unit="{{ $prod->unit->name ?? 'Pcs' }}"
                                data-code="{{ $prod->code ?? '-' }}"
                                data-category="{{ $prod->category->name ?? '-' }}"
                                data-min="{{ $prod->min_stock ?? 0 }}"
                                {{ old('product_id') == $prod->id ? 'selected' : '' }}
                            >
                                {{ $prod->code ? '[' . $prod->code . '] ' : '' }}{{ $prod->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror

                    <!-- Info Produk Terpilih (Dynamic Preview) -->
                    <div id="product-meta-box" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-100 hidden">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div>
                                <span class="text-slate-400 block">Kode Barang:</span>
                                <span id="meta-code" class="font-mono font-semibold text-slate-700">-</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Kategori:</span>
                                <span id="meta-category" class="font-semibold text-slate-700">-</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Satuan Dasar:</span>
                                <span id="meta-unit" class="font-bold text-teal-700">-</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Ambang Minimum:</span>
                                <span id="meta-min" class="font-semibold text-slate-700">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Kuantitas Saldo Awal -->
                    <div>
                        <label for="quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Kuantitas Saldo Awal <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative rounded-xl border border-slate-200 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('quantity') border-rose-300 bg-rose-50/30 @enderror">
                            <input
                                type="number"
                                id="quantity"
                                name="quantity"
                                value="{{ old('quantity') }}"
                                min="1"
                                step="1"
                                required
                                placeholder="Contoh: 50"
                                class="w-full px-4 py-2.5 rounded-xl text-sm focus:outline-none pr-16"
                            >
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <span id="unit-badge" class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    Pcs
                                </span>
                            </div>
                        </div>
                        @error('quantity')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-400 mt-1">Harus bilangan bulat positif lebih besar dari nol.</p>
                    </div>

                    <!-- Tanggal Transaksi / Saldo Awal -->
                    <div>
                        <label for="transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Waktu & Tanggal Saldo Awal <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="datetime-local"
                            id="transaction_at"
                            name="transaction_at"
                            value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @enderror"
                        >
                        @error('transaction_at')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-400 mt-1">Titik waktu fisik perhitungan stok awal di gudang.</p>
                    </div>
                </div>

                <!-- Alasan Transaksi -->
                <div>
                    <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Alasan / Keterangan Transaksi
                    </label>
                    <input
                        type="text"
                        id="reason"
                        name="reason"
                        value="{{ old('reason', 'Inisialisasi saldo awal sistem persediaan') }}"
                        placeholder="Contoh: Stok awal implementasi sistem KoperasiOps"
                        maxlength="500"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @enderror"
                    >
                    @error('reason')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Catatan Tambahan (Opsional) -->
                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        placeholder="Tambahkan catatan khusus, nomor berita acara fisik, atau keterangan rak gudang..."
                        maxlength="1000"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('notes') border-rose-300 bg-rose-50/30 @enderror"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tombol Aksi & Konfirmasi -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('inventory.overview') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button
                        type="button"
                        id="btnOpenConfirmModal"
                        onclick="showInitialStockModal()"
                        class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition"
                    >
                        Simpan Saldo Awal
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal Konfirmasi Saldo Awal -->
        <div id="confirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs hidden">
            <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl border border-slate-100 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Konfirmasi Saldo Awal</h3>
                        <p class="text-xs text-slate-500">Periksa kembali data sebelum diposting ke ledger.</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Produk Barang:</span>
                        <span id="modal-product-name" class="font-bold text-slate-800 text-right">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kuantitas Saldo Awal:</span>
                        <span id="modal-quantity" class="font-bold text-teal-700">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Waktu Efektif:</span>
                        <span id="modal-transaction-at" class="font-medium text-slate-700">-</span>
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200/60 text-[11px] text-amber-800 flex items-start gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Pencatatan ini permanen dan akan memblokir inisialisasi saldo awal kedua kalinya untuk produk ini.</span>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        onclick="hideInitialStockModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition"
                    >
                        Periksa Lagi
                    </button>
                    <button
                        type="button"
                        id="btnSubmitFinal"
                        onclick="submitInitialStockForm()"
                        class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm transition"
                    >
                        Ya, Posting Saldo Awal
                    </button>
                </div>
            </div>
        </div>

        <script>
            function onProductSelectChange(select) {
                const selectedOption = select.options[select.selectedIndex];
                const unitBadge = document.getElementById('unit-badge');
                const metaBox = document.getElementById('product-meta-box');

                if (select.value) {
                    const unit = selectedOption.getAttribute('data-unit') || 'Pcs';
                    const code = selectedOption.getAttribute('data-code') || '-';
                    const category = selectedOption.getAttribute('data-category') || '-';
                    const min = selectedOption.getAttribute('data-min') || '0';

                    unitBadge.textContent = unit;
                    document.getElementById('meta-code').textContent = code;
                    document.getElementById('meta-category').textContent = category;
                    document.getElementById('meta-unit').textContent = unit;
                    document.getElementById('meta-min').textContent = min;
                    metaBox.classList.remove('hidden');
                } else {
                    unitBadge.textContent = 'Pcs';
                    metaBox.classList.add('hidden');
                }
            }

            function showInitialStockModal() {
                const select = document.getElementById('product_id');
                const qtyInput = document.getElementById('quantity');
                const timeInput = document.getElementById('transaction_at');

                if (!select.value) {
                    alert('Silakan pilih produk barang terlebih dahulu.');
                    select.focus();
                    return;
                }

                if (!qtyInput.value || parseInt(qtyInput.value) <= 0) {
                    alert('Kuantitas saldo awal harus berupa angka bulat lebih besar dari 0.');
                    qtyInput.focus();
                    return;
                }

                const selectedOption = select.options[select.selectedIndex];
                const unit = selectedOption.getAttribute('data-unit') || 'Pcs';

                document.getElementById('modal-product-name').textContent = selectedOption.text.trim();
                document.getElementById('modal-quantity').textContent = `${qtyInput.value} ${unit}`;
                document.getElementById('modal-transaction-at').textContent = timeInput.value ? timeInput.value.replace('T', ' ') : '-';

                document.getElementById('confirmModal').classList.remove('hidden');
            }

            function hideInitialStockModal() {
                document.getElementById('confirmModal').classList.add('hidden');
            }

            function submitInitialStockForm() {
                const btn = document.getElementById('btnSubmitFinal');
                btn.disabled = true;
                btn.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Menyimpan...
                `;
                document.getElementById('initialStockForm').submit();
            }

            // Inisialisasi otomatis jika ada nilai terpilih saat load (misal redirect error)
            document.addEventListener('DOMContentLoaded', function() {
                const select = document.getElementById('product_id');
                if (select && select.value) {
                    onProductSelectChange(select);
                }
            });
        </script>
    @endif
</div>
@endsection
