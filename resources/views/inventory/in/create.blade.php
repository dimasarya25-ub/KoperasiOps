@extends('layouts.app')

@section('title', 'Penerimaan Barang Masuk — Persediaan')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Penerimaan Barang Masuk (Stock In)</h2>
            <p class="text-sm text-slate-500 mt-1">Pencatatan pengadaan atau pembelian barang dari supplier ke gudang persediaan.</p>
        </div>
        <a href="{{ route('inventory.overview') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <!-- Mode Selector Tabs (Single vs Batch) -->
    <div class="bg-slate-200/60 p-1.5 rounded-2xl flex items-center gap-1 w-full max-w-md">
        <button
            type="button"
            id="tab-single-btn"
            onclick="switchTab('single')"
            class="flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs"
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
            class="flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2"
        >
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Faktur Multi-Barang (Batch)</span>
        </button>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: FORM PEMBELIAN TUNGGAL (SINGLE ITEM) -->
    <!-- ========================================== -->
    <div id="panel-single" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs">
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
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('supplier_id') border-rose-300 bg-rose-50/30 @enderror"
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
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reference_number') border-rose-300 bg-rose-50/30 @enderror"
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
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @enderror"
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
                    <div class="relative rounded-xl border border-slate-200 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('quantity') border-rose-300 bg-rose-50/30 @enderror">
                        <input
                            type="number"
                            id="single_quantity"
                            name="quantity"
                            value="{{ old('quantity') }}"
                            min="1"
                            step="1"
                            required
                            placeholder="Contoh: 10"
                            class="w-full px-4 py-2.5 rounded-xl text-sm focus:outline-none pr-16"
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
                </div>

                <!-- Tanggal & Waktu Transaksi -->
                <div>
                    <label for="single_transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Waktu & Tanggal Masuk <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="datetime-local"
                        id="single_transaction_at"
                        name="transaction_at"
                        value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @enderror"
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
                    placeholder="Contoh: Restok bulanan sembako koperasi"
                    maxlength="500"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @enderror"
                >
                @error('reason')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Catatan Tambahan -->
            <div>
                <label for="single_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Catatan Tambahan (Opsional)
                </label>
                <textarea
                    id="single_notes"
                    name="notes"
                    rows="2"
                    placeholder="Tambahkan catatan khusus pengiriman, kondisi barang, dll..."
                    maxlength="1000"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('notes') border-rose-300 bg-rose-50/30 @enderror"
                >{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('inventory.overview') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                    Batal
                </a>
                <button
                    type="submit"
                    id="btnSingleSubmit"
                    onclick="handleSubmitPrevention(this, 'singleInForm')"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition"
                >
                    Posting Barang Masuk
                </button>
            </div>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: FAKTUR MULTI-BARANG (BATCH PURCHASE) -->
    <!-- ========================================== -->
    <div id="panel-batch" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs hidden">
        <form id="batchInForm" method="POST" action="{{ route('inventory.in.batch') }}" class="space-y-6">
            @csrf

            <!-- Header Informasi Dokumen / Faktur -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Dokumen Faktur Pembelian</span>
                </h4>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Supplier -->
                    <div>
                        <label for="batch_supplier_id" class="block text-xs font-semibold text-slate-600 mb-1.5">
                            Supplier Rekanan <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="batch_supplier_id"
                            name="supplier_id"
                            required
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('supplier_id') border-rose-300 bg-rose-50/30 @enderror"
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

                    <!-- Nomor Referensi / Faktur -->
                    <div>
                        <label for="batch_reference_number" class="block text-xs font-semibold text-slate-600 mb-1.5">
                            No. Faktur / Surat Jalan
                        </label>
                        <input
                            type="text"
                            id="batch_reference_number"
                            name="reference_number"
                            value="{{ old('reference_number') }}"
                            placeholder="Contoh: FKT-2026/XI/041"
                            maxlength="100"
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reference_number') border-rose-300 bg-rose-50/30 @enderror"
                        >
                        @error('reference_number')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tanggal Transaksi -->
                    <div>
                        <label for="batch_transaction_at" class="block text-xs font-semibold text-slate-600 mb-1.5">
                            Tanggal Dokumen <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="datetime-local"
                            id="batch_transaction_at"
                            name="transaction_at"
                            value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @enderror"
                        >
                        @error('transaction_at')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="batch_reason" class="block text-xs font-semibold text-slate-600 mb-1">
                            Alasan Dokumen
                        </label>
                        <input
                            type="text"
                            id="batch_reason"
                            name="reason"
                            value="{{ old('reason', 'Faktur pengadaan multi-barang persediaan') }}"
                            placeholder="Keterangan pengadaan barang..."
                            maxlength="500"
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                        >
                    </div>
                    <div>
                        <label for="batch_notes" class="block text-xs font-semibold text-slate-600 mb-1">
                            Catatan Dokumen
                        </label>
                        <input
                            type="text"
                            id="batch_notes"
                            name="notes"
                            value="{{ old('notes') }}"
                            placeholder="Catatan tambahan faktur..."
                            maxlength="1000"
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
                        >
                    </div>
                </div>
            </div>

            <!-- Tabel Baris Barang Multi-Item -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">Daftar Barang dalam Faktur</h4>
                        <p class="text-xs text-slate-500">Setiap barang hanya boleh dicantumkan satu kali per dokumen faktur.</p>
                    </div>
                    <button
                        type="button"
                        onclick="addBatchRow()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Baris Barang</span>
                    </button>
                </div>

                @error('items')
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-semibold">
                        {{ $message }}
                    </div>
                @enderror

                <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">
                    <table class="w-full text-left text-sm text-slate-600" id="batchTable">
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
                        <tbody id="batchTableBody" class="divide-y divide-slate-100">
                            <!-- Baris di-render secara dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Live Ringkasan Batch -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Ringkasan Faktur:</span>
                    <div class="flex items-center gap-4 font-semibold text-slate-700">
                        <span>Total Baris: <strong id="batchTotalRows" class="text-teal-700 font-bold">0</strong> barang</span>
                        <span>Total Kuantitas: <strong id="batchTotalQty" class="text-teal-700 font-bold">0</strong> unit</span>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('inventory.overview') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                    Batal
                </a>
                <button
                    type="submit"
                    id="btnBatchSubmit"
                    onclick="return validateAndSubmitBatch(this)"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition"
                >
                    Posting Faktur Batch
                </button>
            </div>
        </form>
    </div>
</div>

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
    // Tab Switcher
    function switchTab(mode) {
        const singleBtn = document.getElementById('tab-single-btn');
        const batchBtn = document.getElementById('tab-batch-btn');
        const singlePanel = document.getElementById('panel-single');
        const batchPanel = document.getElementById('panel-batch');

        if (mode === 'single') {
            singleBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs";
            batchBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2";
            singlePanel.classList.remove('hidden');
            batchPanel.classList.add('hidden');
        } else {
            batchBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 bg-white text-teal-700 shadow-xs";
            singleBtn.className = "flex-1 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-2";
            batchPanel.classList.remove('hidden');
            singlePanel.classList.add('hidden');
        }
    }

    // Handler Perubahan Produk Single
    function onSingleProductChange(select) {
        const option = select.options[select.selectedIndex];
        const unitBadge = document.getElementById('single-unit-badge');
        if (select.value) {
            unitBadge.textContent = option.getAttribute('data-unit') || 'Pcs';
        } else {
            unitBadge.textContent = 'Pcs';
        }
    }

    // Double Submission Prevention Helper
    function handleSubmitPrevention(button, formId) {
        const form = document.getElementById(formId);
        if (form.checkValidity()) {
            button.disabled = true;
            button.innerHTML = `
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Menyimpan...
            `;
            form.submit();
        }
    }

    // ==========================================
    // LOGIKA BATCH PURCHASE (DYNAMIC ROWS)
    // ==========================================
    let batchRowIndex = 0;

    function addBatchRow(initialData = null) {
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
                    class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-teal-500 focus:border-teal-500 text-right batch-qty-input"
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
                    class="w-7 h-7 rounded-lg text-rose-500 hover:bg-rose-50 flex items-center justify-center transition mx-auto"
                    title="Hapus Baris"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        // Jika ada initialData (misal dari old items pasca validation error)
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
            alert('Faktur batch minimal harus memiliki 1 baris barang.');
            return;
        }

        const row = document.getElementById(`batch-row-${rowIndex}`);
        if (row) {
            row.remove();
            renumberBatchRows();
            recalculateBatchSummary();
        }
    }

    function renumberBatchRows() {
        const tbody = document.getElementById('batchTableBody');
        const rows = tbody.querySelectorAll('.row-number');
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
            const val = parseInt(input.value) || 0;
            totalQty += val;
        });

        document.getElementById('batchTotalRows').textContent = tbody.children.length;
        document.getElementById('batchTotalQty').textContent = totalQty;
    }

    function validateAndSubmitBatch(button) {
        const form = document.getElementById('batchInForm');
        if (!form.checkValidity()) {
            form.reportValidity();
            return false;
        }

        const tbody = document.getElementById('batchTableBody');
        const selects = tbody.querySelectorAll('.batch-product-select');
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
            alert(`Produk [${duplicateName}] dipilih lebih dari satu kali dalam faktur ini.\nSesuai aturan bisnis batch purchase, gabungkan kuantitas untuk produk yang sama dalam satu baris.`);
            return false;
        }

        if (productIds.length === 0) {
            alert('Silakan pilih minimal 1 produk barang pada faktur.');
            return false;
        }

        // Konfirmasi
        const confirmMsg = `Posting faktur batch dengan ${productIds.length} jenis barang (Total: ${document.getElementById('batchTotalQty').textContent} unit)?`;
        if (!confirm(confirmMsg)) {
            return false;
        }

        // Cegah Double Submit
        button.disabled = true;
        button.innerHTML = `
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            Memproses Faktur...
        `;
        form.submit();
        return true;
    }

    // On Load Lifecycle
    document.addEventListener('DOMContentLoaded', function() {
        // Cek apakah ada old input items (redirect back dari validation error batch)
        @if(old('items'))
            const oldItems = @json(old('items'));
            switchTab('batch');
            Object.values(oldItems).forEach(item => {
                addBatchRow(item);
            });
        @else
            // Baris default untuk tabel batch
            addBatchRow();
        @endif

        // Inisialisasi unit single jika ada
        const singleSelect = document.getElementById('single_product_id');
        if (singleSelect && singleSelect.value) {
            onSingleProductChange(singleSelect);
        }
    });
</script>
@endsection
