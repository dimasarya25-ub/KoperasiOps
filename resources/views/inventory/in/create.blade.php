@extends('layouts.app')

@section('title', 'Penerimaan Barang Masuk — Persediaan')

@section('content')
@php
    $missingProducts = $products->isEmpty();
    $missingSuppliers = $suppliers->isEmpty();
    $missingPrerequisites = $missingProducts || $missingSuppliers;
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <x-ui.page-header
        title="Penerimaan Barang Masuk (Stock In)"
        description="Pencatatan pengadaan atau pembelian barang dari supplier ke persediaan koperasi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Barang Masuk'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($missingPrerequisites)
        <x-ui.card padding="p-0">
            @if($missingProducts && $missingSuppliers)
                <x-ui.empty-state
                    type="prerequisite"
                    title="Prasyarat Barang dan Supplier Belum Tersedia"
                    description="Tambahkan minimal satu produk bertipe Barang Fisik (Goods) dan satu Supplier Rekanan aktif sebelum mencatat barang masuk."
                    :action-url="route('master.products.create')"
                    action-label="Tambah Produk Barang"
                    :secondary-url="route('master.suppliers.create')"
                    secondary-label="Tambah Supplier"
                />
            @elseif($missingProducts)
                <x-ui.empty-state
                    type="prerequisite"
                    title="Belum Ada Produk Barang Fisik Aktif"
                    description="Barang masuk hanya berlaku untuk produk bertipe Barang Fisik (Goods). Daftarkan produk barang aktif terlebih dahulu di Master Data."
                    :action-url="route('master.products.create')"
                    action-label="Tambah Produk Barang"
                    :secondary-url="route('inventory.overview')"
                    secondary-label="Kembali ke Ringkasan Stok"
                />
            @else
                <x-ui.empty-state
                    type="prerequisite"
                    title="Belum Ada Supplier Rekanan Aktif"
                    description="Pencatatan pengadaan barang masuk mewajibkan pemilihan Supplier Rekanan aktif. Tambahkan supplier terlebih dahulu di Master Data."
                    :action-url="route('master.suppliers.create')"
                    action-label="Tambah Supplier Rekanan"
                    :secondary-url="route('inventory.overview')"
                    secondary-label="Kembali ke Ringkasan Stok"
                />
            @endif
        </x-ui.card>
    @else
        <!-- Mode Selector Tabs (Single vs Batch) -->
        <div class="bg-slate-200/70 p-1.5 rounded-2xl flex items-center gap-1 w-full max-w-md">
            <button
                type="button"
                id="tab-single-btn"
                onclick="switchTab('single')"
                class="flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs cursor-pointer"
            >
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <span>Pembelian Tunggal</span>
            </button>
            <button
                type="button"
                id="tab-batch-btn"
                onclick="switchTab('batch')"
                class="flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Faktur Multi-Barang (Batch)</span>
            </button>
        </div>

        <!-- TAB 1: FORM PEMBELIAN TUNGGAL -->
        <div id="panel-single">
            <x-ui.card>
                <form id="singleInForm" method="POST" action="{{ route('inventory.in.store') }}" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Supplier Rekanan -->
                        <div>
                            <label for="supplier_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                Supplier Rekanan <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="supplier_id"
                                name="supplier_id"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('supplier_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                            >
                                <option value="">-- Pilih Supplier Rekanan --</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('supplier_id')
                                <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Nomor Bukti / Faktur -->
                        <div>
                            <label for="reference_number" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                No. Referensi / Surat Jalan / Faktur
                            </label>
                            <input
                                type="text"
                                id="reference_number"
                                name="reference_number"
                                value="{{ old('reference_number') }}"
                                placeholder="Contoh: INV-2026/XI/0091"
                                maxlength="100"
                                class="w-full px-4 py-2.5 rounded-xl border text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reference_number') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                            >
                            @error('reference_number')
                                <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Pilih Produk Barang -->
                    <div>
                        <label for="single_product_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Produk Barang Fisik <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="single_product_id"
                            name="product_id"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                            onchange="onSingleProductChange(this)"
                        >
                            <option value="">-- Pilih Barang yang Diterima --</option>
                            @foreach($products as $prod)
                                <option
                                    value="{{ $prod->id }}"
                                    data-unit="{{ $prod->unit->name ?? 'Pcs' }}"
                                    data-code="{{ $prod->code ?? '-' }}"
                                    data-category="{{ $prod->category->name ?? '-' }}"
                                    {{ (old('product_id') == $prod->id || request('product_id') == $prod->id) ? 'selected' : '' }}
                                >
                                    {{ $prod->code ? '[' . $prod->code . '] ' : '' }}{{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Kuantitas Barang Masuk -->
                        <div>
                            <label for="single_quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                Kuantitas Masuk <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative rounded-xl border focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('quantity') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror">
                                <input
                                    type="number"
                                    id="single_quantity"
                                    name="quantity"
                                    value="{{ old('quantity') }}"
                                    min="1"
                                    step="1"
                                    required
                                    placeholder="Contoh: 10"
                                    class="w-full px-4 py-2.5 rounded-xl text-sm tabular-nums focus:outline-none pr-16"
                                >
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                    <span id="single-unit-badge" class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        Pcs
                                    </span>
                                </div>
                            </div>
                            @error('quantity')
                                <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                            <p class="text-[11px] text-slate-500 mt-1">Harus bilangan bulat positif minimal 1.</p>
                        </div>

                        <!-- Tanggal & Waktu Transaksi -->
                        <div>
                            <label for="single_transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                Waktu &amp; Tanggal Masuk <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="datetime-local"
                                id="single_transaction_at"
                                name="transaction_at"
                                value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                            >
                            @error('transaction_at')
                                <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Alasan Transaksi -->
                    <div>
                        <label for="single_reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Alasan / Keterangan Pembelian
                        </label>
                        <input
                            type="text"
                            id="single_reason"
                            name="reason"
                            value="{{ old('reason', 'Pengadaan stok persediaan barang') }}"
                            placeholder="Contoh: Restok bulanan barang koperasi"
                            maxlength="500"
                            class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                        >
                        @error('reason')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label for="single_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Catatan Tambahan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                        </label>
                        <textarea
                            id="single_notes"
                            name="notes"
                            rows="2"
                            placeholder="Tambahkan catatan khusus pengiriman atau kondisi barang..."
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
                            type="submit"
                            id="btnSingleSubmit"
                            class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            Posting Barang Masuk
                        </button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <!-- TAB 2: FAKTUR MULTI-BARANG (BATCH PURCHASE) -->
        <div id="panel-batch" class="hidden">
            <x-ui.card>
                <form id="batchInForm" method="POST" action="{{ route('inventory.in.batch') }}" class="space-y-6">
                    @csrf

                    <div id="batchClientError" role="alert"
                        class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 font-medium"></div>

                    <!-- Header Informasi Dokumen / Faktur -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                            <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Dokumen Faktur Pembelian</span>
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="batch_supplier_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Supplier Rekanan <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="batch_supplier_id"
                                    name="supplier_id"
                                    required
                                    class="w-full px-3.5 py-2 rounded-xl border bg-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('supplier_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                                >
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                            {{ $supplier->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="batch_reference_number" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    No. Faktur / Surat Jalan
                                </label>
                                <input
                                    type="text"
                                    id="batch_reference_number"
                                    name="reference_number"
                                    value="{{ old('reference_number') }}"
                                    placeholder="Contoh: FKT-2026/XI/041"
                                    maxlength="100"
                                    class="w-full px-3.5 py-2 rounded-xl border bg-white text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reference_number') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                                >
                                @error('reference_number')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="batch_transaction_at" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Tanggal Dokumen <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="datetime-local"
                                    id="batch_transaction_at"
                                    name="transaction_at"
                                    value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                                    required
                                    class="w-full px-3.5 py-2 rounded-xl border bg-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                                >
                                @error('transaction_at')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="batch_reason" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Alasan Dokumen
                                </label>
                                <input
                                    type="text"
                                    id="batch_reason"
                                    name="reason"
                                    value="{{ old('reason', 'Faktur pengadaan multi-barang persediaan') }}"
                                    placeholder="Keterangan pengadaan barang..."
                                    maxlength="500"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                                >
                            </div>
                            <div>
                                <label for="batch_notes" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Catatan Dokumen
                                </label>
                                <input
                                    type="text"
                                    id="batch_notes"
                                    name="notes"
                                    value="{{ old('notes') }}"
                                    placeholder="Catatan tambahan faktur..."
                                    maxlength="1000"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Tabel Baris Barang Multi-Item -->
                    <div class="space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">Daftar Barang dalam Faktur</h4>
                                <p class="text-xs text-slate-500">Setiap barang hanya boleh dicantumkan satu kali per dokumen faktur.</p>
                            </div>
                            <button
                                type="button"
                                onclick="addBatchRow()"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition cursor-pointer shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Baris Barang</span>
                            </button>
                        </div>

                        @error('items')
                            <x-ui.alert type="error">{{ $message }}</x-ui.alert>
                        @enderror

                        <div class="border border-slate-200 rounded-2xl overflow-x-auto">
                            <table class="w-full text-left text-sm text-slate-600 min-w-[600px]" id="batchTable">
                                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                                    <tr>
                                        <th class="p-3 w-10 text-center">#</th>
                                        <th class="p-3">Produk Barang Fisik</th>
                                        <th class="p-3 w-28 text-center">Satuan</th>
                                        <th class="p-3 w-32">Kuantitas</th>
                                        <th class="p-3">Catatan Baris</th>
                                        <th class="p-3 w-16 text-center">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody id="batchTableBody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>

                        <!-- Live Ringkasan Batch -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="text-slate-600 font-medium">Ringkasan Faktur:</span>
                            <div class="flex items-center gap-4 font-semibold text-slate-700 tabular-nums">
                                <span>Total Baris: <strong id="batchTotalRows" class="text-teal-700 font-bold">0</strong> barang</span>
                                <span>Total Kuantitas: <strong id="batchTotalQty" class="text-teal-700 font-bold">0</strong> unit</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <a href="{{ route('inventory.overview') }}"
                            class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button
                            type="button"
                            id="btnBatchSubmit"
                            onclick="validateAndConfirmBatch()"
                            class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            Posting Faktur Batch
                        </button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    @endif
</div>

@if(!$missingPrerequisites)
    <!-- Template Opsi Produk untuk Baris Dinamis JS -->
    <template id="productOptionsTemplate">
        <option value="">-- Pilih Produk Barang --</option>
        @foreach($products as $prod)
            <option
                value="{{ $prod->id }}"
                data-unit="{{ $prod->unit->name ?? 'Pcs' }}"
                data-code="{{ $prod->code ?? '-' }}"
            >
                {{ $prod->code ? '[' . $prod->code . '] ' : '' }}{{ $prod->name }}
            </option>
        @endforeach
    </template>

    <script>
        function switchTab(mode) {
            const singleBtn = document.getElementById('tab-single-btn');
            const batchBtn = document.getElementById('tab-batch-btn');
            const singlePanel = document.getElementById('panel-single');
            const batchPanel = document.getElementById('panel-batch');

            if (mode === 'single') {
                singleBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs cursor-pointer";
                batchBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2 cursor-pointer";
                singlePanel.classList.remove('hidden');
                batchPanel.classList.add('hidden');
            } else {
                batchBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs cursor-pointer";
                singleBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2 cursor-pointer";
                batchPanel.classList.remove('hidden');
                singlePanel.classList.add('hidden');
            }
        }

        function onSingleProductChange(select) {
            const option = select.options[select.selectedIndex];
            const unitBadge = document.getElementById('single-unit-badge');
            unitBadge.textContent = select.value ? (option.getAttribute('data-unit') || 'Pcs') : 'Pcs';
        }

        function setBatchClientError(message) {
            const box = document.getElementById('batchClientError');
            if (!box) return;
            if (message) {
                box.textContent = message;
                box.classList.remove('hidden');
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                box.textContent = '';
                box.classList.add('hidden');
            }
        }

        let batchRowIndex = 0;

        function addBatchRow(initialData = null) {
            setBatchClientError('');
            const tbody = document.getElementById('batchTableBody');
            const rowIndex = batchRowIndex++;
            const template = document.getElementById('productOptionsTemplate').innerHTML;

            const tr = document.createElement('tr');
            tr.id = `batch-row-${rowIndex}`;
            tr.className = "hover:bg-slate-50/50 transition";

            tr.innerHTML = `
                <td class="p-3 text-center text-xs font-bold text-slate-400 row-number">
                    ${tbody.children.length + 1}
                </td>
                <td class="p-3">
                    <select
                        name="items[${rowIndex}][product_id]"
                        required
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-teal-500 focus:border-teal-500 batch-product-select"
                        onchange="onBatchProductChange(${rowIndex})"
                    >
                        ${template}
                    </select>
                </td>
                <td class="p-3 text-center">
                    <span id="batch-unit-${rowIndex}" class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                        -
                    </span>
                </td>
                <td class="p-3">
                    <input
                        type="number"
                        name="items[${rowIndex}][quantity]"
                        min="1"
                        step="1"
                        required
                        placeholder="Qty"
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-teal-500 focus:border-teal-500 text-right tabular-nums batch-qty-input"
                        oninput="recalculateBatchSummary()"
                    >
                </td>
                <td class="p-3">
                    <input
                        type="text"
                        name="items[${rowIndex}][notes]"
                        placeholder="Catatan barang..."
                        maxlength="500"
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-teal-500 focus:border-teal-500"
                    >
                </td>
                <td class="p-3 text-center">
                    <button
                        type="button"
                        onclick="removeBatchRow(${rowIndex})"
                        class="w-7 h-7 rounded-lg text-rose-500 hover:bg-rose-50 flex items-center justify-center transition mx-auto cursor-pointer"
                        title="Hapus Baris"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            if (initialData) {
                const select = tr.querySelector('select');
                const qty = tr.querySelector('.batch-qty-input');
                const notes = tr.querySelector('input[type="text"]');
                if (select && initialData.product_id) {
                    select.value = initialData.product_id;
                    onBatchProductChange(rowIndex);
                }
                if (qty && initialData.quantity) {
                    qty.value = initialData.quantity;
                }
                if (notes && initialData.notes) {
                    notes.value = initialData.notes;
                }
            }

            recalculateBatchSummary();
        }

        function removeBatchRow(rowIndex) {
            const tbody = document.getElementById('batchTableBody');
            if (tbody.children.length <= 1) {
                setBatchClientError('Faktur batch minimal harus memiliki 1 baris barang.');
                return;
            }

            setBatchClientError('');
            const row = document.getElementById(`batch-row-${rowIndex}`);
            if (row) {
                row.remove();
                renumberBatchRows();
                recalculateBatchSummary();
            }
        }

        function renumberBatchRows() {
            const rows = document.querySelectorAll('#batchTableBody .row-number');
            rows.forEach((td, index) => {
                td.textContent = index + 1;
            });
        }

        function onBatchProductChange(rowIndex) {
            const row = document.getElementById(`batch-row-${rowIndex}`);
            if (!row) return;

            const select = row.querySelector('.batch-product-select');
            const unitSpan = document.getElementById(`batch-unit-${rowIndex}`);
            if (select.value) {
                const opt = select.options[select.selectedIndex];
                unitSpan.textContent = opt.getAttribute('data-unit') || 'Pcs';
            } else {
                unitSpan.textContent = '-';
            }
            recalculateBatchSummary();
        }

        function recalculateBatchSummary() {
            const tbody = document.getElementById('batchTableBody');
            const qtyInputs = tbody.querySelectorAll('.batch-qty-input');
            let totalQty = 0;

            qtyInputs.forEach(input => {
                totalQty += parseInt(input.value, 10) || 0;
            });

            document.getElementById('batchTotalRows').textContent = tbody.children.length;
            document.getElementById('batchTotalQty').textContent = totalQty;
        }

        function validateAndConfirmBatch() {
            setBatchClientError('');
            const form = document.getElementById('batchInForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const selects = document.querySelectorAll('#batchTableBody .batch-product-select');
            const productIds = [];
            let duplicateFound = false;
            let duplicateName = '';

            selects.forEach(select => {
                const val = select.value;
                if (val) {
                    if (productIds.includes(val)) {
                        duplicateFound = true;
                        duplicateName = select.options[select.selectedIndex].text.trim();
                    } else {
                        productIds.push(val);
                    }
                }
            });

            if (duplicateFound) {
                setBatchClientError(`Produk [${duplicateName}] dipilih lebih dari satu kali. Gabungkan kuantitas produk yang sama dalam satu baris.`);
                return;
            }

            if (productIds.length === 0) {
                setBatchClientError('Silakan pilih minimal 1 produk barang pada faktur batch.');
                return;
            }

            const totalQty = document.getElementById('batchTotalQty').textContent;

            if (window.KoperasiConfirm) {
                window.KoperasiConfirm.open({
                    title: 'Konfirmasi Posting Faktur Batch',
                    message: `Posting penerimaan batch sebanyak ${productIds.length} jenis barang (total ${totalQty} unit)?`,
                    consequence: 'Seluruh baris barang akan langsung diposting ke ledger mutasi masuk persediaan.',
                    confirmLabel: 'Ya, Posting Faktur Batch',
                    cancelLabel: 'Batal',
                    loadingLabel: 'Memproses Faktur...',
                    variant: 'primary',
                    form,
                });
            } else {
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const singleForm = document.getElementById('singleInForm');
            const singleBtn = document.getElementById('btnSingleSubmit');
            if (singleForm && singleBtn) {
                singleForm.addEventListener('submit', function(event) {
                    if (!singleForm.checkValidity()) {
                        event.preventDefault();
                        singleForm.reportValidity();
                        return;
                    }
                    if (singleBtn.disabled) {
                        event.preventDefault();
                        return;
                    }
                    singleBtn.disabled = true;
                    singleBtn.textContent = 'Menyimpan...';
                });
            }

            @if(old('items'))
                const oldItems = @json(old('items'));
                switchTab('batch');
                Object.values(oldItems).forEach(item => {
                    addBatchRow(item);
                });
            @else
                addBatchRow();
            @endif

            const singleSelect = document.getElementById('single_product_id');
            if (singleSelect && singleSelect.value) {
                onSingleProductChange(singleSelect);
            }
        });
    </script>
@endif
@endsection
