@extends('layouts.app')

@section('title', 'Pengeluaran Barang Non-Penjualan — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Pengeluaran Barang Non-Penjualan</h2>
            <p class="text-sm text-slate-500 mt-1">Pencatatan mutasi barang keluar untuk operasional internal kantor atau donasi sosial.</p>
        </div>
        <a href="{{ route('inventory.overview') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <!-- Alert Batasan Ruang Lingkup -->
    <div class="rounded-2xl bg-amber-50/80 border border-amber-200/80 p-5 text-amber-900 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="space-y-1 text-xs">
                <h4 class="text-sm font-bold text-amber-950">Pemisahan Alur Pengeluaran Barang:</h4>
                <p class="text-amber-800">
                    Formulir ini khusus mencatat pengeluaran barang persediaan <strong>non-penjualan</strong> (pemakaian internal atau donasi).
                    Untuk transaksi pemakaian/penjualan barang kepada unit kerja BNI (billable bon), pencatatan dilakukan secara terintegrasi pada <strong>Modul Bon & Penjualan (Phase 4)</strong>.
                </p>
            </div>
        </div>
    </div>

    <!-- Form Pengeluaran Barang -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs">
        <form id="stockOutForm" method="POST" action="{{ route('inventory.out.store') }}" class="space-y-6">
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
                    onchange="onOutProductChange(this)"
                >
                    <option value="">-- Pilih Barang yang Dikeluarkan --</option>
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

                <!-- Dynamic Metadata Box -->
                <div id="product-meta-box" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-100 hidden">
                    <div class="grid grid-cols-3 gap-3 text-xs">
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
                    </div>
                </div>
            </div>

            <!-- Jenis Pengeluaran (Mutation Type) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Jenis Pengeluaran <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/40">
                        <input
                            type="radio"
                            name="mutation_type"
                            value="internal_use"
                            {{ old('mutation_type', 'internal_use') === 'internal_use' ? 'checked' : '' }}
                            class="w-4 h-4 text-teal-600 focus:ring-teal-500"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Pemakaian Internal (internal_use)</span>
                            <span class="block text-xs text-slate-500">Kebutuhan operasional kantor koperasi</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/40">
                        <input
                            type="radio"
                            name="mutation_type"
                            value="donation"
                            {{ old('mutation_type') === 'donation' ? 'checked' : '' }}
                            class="w-4 h-4 text-teal-600 focus:ring-teal-500"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Pemberian / Donasi (donation)</span>
                            <span class="block text-xs text-slate-500">Sumbangan sosial atau kegiatan sukarela</span>
                        </div>
                    </label>
                </div>
                @error('mutation_type')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Kuantitas Barang Keluar -->
                <div>
                    <label for="quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Kuantitas Keluar <span class="text-rose-500">*</span>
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
                            placeholder="Contoh: 5"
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
                    <p class="text-[11px] text-slate-400 mt-1">Harus bilangan bulat positif $\ge$ 1.</p>
                </div>

                <!-- Waktu & Tanggal Pengeluaran -->
                <div>
                    <label for="transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Waktu & Tanggal Keluar <span class="text-rose-500">*</span>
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
                </div>
            </div>

            <!-- Alasan Pengeluaran (Wajib) -->
            <div>
                <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Alasan / Tujuan Pengeluaran <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="reason"
                    name="reason"
                    value="{{ old('reason') }}"
                    required
                    placeholder="Contoh: Keperluan ATK rapat tahunan pengurus koperasi"
                    maxlength="500"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @enderror"
                >
                @error('reason')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
                <p class="text-[11px] text-slate-400 mt-1">Wajib mencantumkan alasan pengeluaran untuk kebutuhan audit persediaan.</p>
            </div>

            <!-- Catatan Tambahan (Opsional) -->
            <div>
                <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Catatan Tambahan (Opsional)
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    placeholder="Tambahkan nomor memo, penerima barang, atau keterangan otorisasi lainnya..."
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
                    id="btnSubmitOut"
                    onclick="handleSubmitOut(this)"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/30 transition"
                >
                    Posting Pengeluaran Barang
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function onOutProductChange(select) {
        const option = select.options[select.selectedIndex];
        const unitBadge = document.getElementById('unit-badge');
        const metaBox = document.getElementById('product-meta-box');

        if (select.value) {
            const unit = option.getAttribute('data-unit') || 'Pcs';
            const code = option.getAttribute('data-code') || '-';
            const category = option.getAttribute('data-category') || '-';

            unitBadge.textContent = unit;
            document.getElementById('meta-code').textContent = code;
            document.getElementById('meta-category').textContent = category;
            document.getElementById('meta-unit').textContent = unit;
            metaBox.classList.remove('hidden');
        } else {
            unitBadge.textContent = 'Pcs';
            metaBox.classList.add('hidden');
        }
    }

    function handleSubmitOut(button) {
        const form = document.getElementById('stockOutForm');
        if (form.checkValidity()) {
            button.disabled = true;
            button.innerHTML = `
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Memproses Pengeluaran...
            `;
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const select = document.getElementById('product_id');
        if (select && select.value) {
            onOutProductChange(select);
        }
    });
</script>
@endsection
