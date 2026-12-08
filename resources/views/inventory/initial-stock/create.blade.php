@extends('layouts.app')

@section('title', 'Inisialisasi Saldo Awal — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <x-ui.page-header
        title="Inisialisasi Saldo Awal"
        description="Pencatatan titik mula saldo persediaan fisik barang koperasi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Saldo Awal'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Ketentuan Bisnis Saldo Awal -->
    <x-ui.alert type="info" title="Aturan Mutlak Saldo Awal (Pure Transaction Ledger)">
        <ul class="list-disc list-inside space-y-1 text-xs mt-1">
            <li>Setiap produk barang fisik hanya dapat memiliki <strong>satu kali riwayat saldo awal</strong> sepanjang siklus hidupnya.</li>
            <li>Produk yang sudah pernah memiliki saldo awal (berstatus draft, posted, atau reversed) tidak dapat diinisialisasi ulang.</li>
            <li>Koreksi saldo fisik selanjutnya wajib dilakukan melalui menu <strong>Stok Opname</strong>, bukan saldo awal.</li>
        </ul>
    </x-ui.alert>

    @if($products->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty-state
                type="prerequisite"
                title="Tidak Ada Produk yang Memerlukan Saldo Awal"
                description="Seluruh produk barang fisik yang aktif telah memiliki catatan saldo awal, atau belum ada produk barang fisik aktif yang terdaftar dalam katalog."
                :action-url="route('master.products.create')"
                action-label="Tambah Produk Baru"
                :secondary-url="route('inventory.overview')"
                secondary-label="Kembali ke Ringkasan Stok"
            />
        </x-ui.card>
    @else
        <x-ui.card>
            <form id="initialStockForm" method="POST" action="{{ route('inventory.initial-stock.store') }}" class="space-y-6">
                @csrf

                <div id="initialStockClientError" role="alert"
                    class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 font-medium"></div>

                <!-- Pilih Produk Barang -->
                <div>
                    <label for="product_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Pilih Produk Barang Fisik <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="product_id"
                        name="product_id"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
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

                    <!-- Info Produk Terpilih -->
                    <div id="product-meta-box" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 hidden">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div>
                                <span class="text-slate-500 block">Kode Barang</span>
                                <span id="meta-code" class="font-mono font-semibold text-slate-800">-</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Kategori</span>
                                <span id="meta-category" class="font-semibold text-slate-800">-</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Satuan Dasar</span>
                                <span id="meta-unit" class="font-bold text-teal-700">-</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Ambang Minimum</span>
                                <span id="meta-min" class="font-semibold tabular-nums text-slate-800">-</span>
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
                        <div class="relative rounded-xl border focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('quantity') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror">
                            <input
                                type="number"
                                id="quantity"
                                name="quantity"
                                value="{{ old('quantity') }}"
                                min="1"
                                step="1"
                                required
                                placeholder="Contoh: 50"
                                class="w-full px-4 py-2.5 rounded-xl text-sm tabular-nums focus:outline-none pr-16"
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
                        <p class="text-[11px] text-slate-500 mt-1">Harus bilangan bulat positif minimal 1.</p>
                    </div>

                    <!-- Tanggal Transaksi / Saldo Awal -->
                    <div>
                        <label for="transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Waktu &amp; Tanggal Saldo Awal <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="datetime-local"
                            id="transaction_at"
                            name="transaction_at"
                            value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                        >
                        @error('transaction_at')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500 mt-1">Titik waktu fisik perhitungan stok awal di gudang.</p>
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
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                    >
                    @error('reason')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Catatan Tambahan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        placeholder="Tambahkan catatan khusus, nomor berita acara fisik, atau keterangan rak gudang..."
                        maxlength="1000"
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('notes') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('inventory.overview') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button
                        type="button"
                        id="btnOpenConfirmModal"
                        onclick="confirmInitialStockSubmit()"
                        class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer"
                    >
                        Simpan Saldo Awal
                    </button>
                </div>
            </form>
        </x-ui.card>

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

            function setInitialStockClientError(message) {
                const box = document.getElementById('initialStockClientError');
                if (!box) return;
                if (message) {
                    box.textContent = message;
                    box.classList.remove('hidden');
                } else {
                    box.textContent = '';
                    box.classList.add('hidden');
                }
            }

            function confirmInitialStockSubmit() {
                setInitialStockClientError('');
                const form = document.getElementById('initialStockForm');
                const select = document.getElementById('product_id');
                const qtyInput = document.getElementById('quantity');
                const timeInput = document.getElementById('transaction_at');

                if (!select.value) {
                    setInitialStockClientError('Silakan pilih produk barang fisik terlebih dahulu.');
                    select.focus();
                    return;
                }

                if (!qtyInput.value || parseInt(qtyInput.value, 10) <= 0) {
                    setInitialStockClientError('Kuantitas saldo awal harus berupa angka bulat lebih besar dari 0.');
                    qtyInput.focus();
                    return;
                }

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const selectedOption = select.options[select.selectedIndex];
                const productName = selectedOption.text.trim();
                const unit = selectedOption.getAttribute('data-unit') || 'Pcs';
                const timeText = timeInput.value ? timeInput.value.replace('T', ' ') : '-';

                if (window.KoperasiConfirm) {
                    window.KoperasiConfirm.open({
                        title: 'Konfirmasi Pencatatan Saldo Awal',
                        message: `Posting saldo awal untuk ${productName} sebanyak ${qtyInput.value} ${unit} pada ${timeText}?`,
                        consequence: 'Pencatatan saldo awal bersifat permanen dan akan memblokir inisialisasi saldo awal kedua kalinya untuk produk ini.',
                        confirmLabel: 'Ya, Posting Saldo Awal',
                        cancelLabel: 'Periksa Lagi',
                        loadingLabel: 'Menyimpan...',
                        variant: 'primary',
                        form,
                    });
                } else {
                    form.submit();
                }
            }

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
