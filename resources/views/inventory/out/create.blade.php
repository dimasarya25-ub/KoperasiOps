@extends('layouts.app')

@section('title', 'Pengeluaran Barang Non-Penjualan — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <x-ui.page-header
        title="Pengeluaran Barang Non-Penjualan"
        description="Pencatatan mutasi barang keluar untuk operasional internal kantor koperasi atau donasi sosial."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Barang Keluar'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Alert Batasan Ruang Lingkup -->
    <x-ui.alert type="warning" title="Pemisahan Alur Pengeluaran Barang">
        Formulir ini khusus mencatat pengeluaran barang persediaan <strong>non-penjualan</strong> (pemakaian internal atau donasi).
        Untuk pengeluaran/penjualan barang kepada unit kerja BNI, pencatatan dilakukan melalui modul <strong>Bon &amp; Penjualan</strong>.
    </x-ui.alert>

    @if($products->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty-state
                type="prerequisite"
                title="Belum Ada Produk Barang Fisik Aktif"
                description="Pengeluaran barang hanya dapat dilakukan untuk produk bertipe Barang Fisik (Goods) yang berstatus aktif. Daftarkan produk terlebih dahulu di Master Data."
                :action-url="route('master.products.create')"
                action-label="Tambah Produk Barang"
                :secondary-url="route('inventory.overview')"
                secondary-label="Kembali ke Ringkasan Stok"
            />
        </x-ui.card>
    @else
        <x-ui.card>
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
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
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

                    <!-- Dynamic Metadata Box + Live Available Stock -->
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
                                <span class="text-slate-500 block">Stok Tersedia</span>
                                <span id="meta-stock" class="font-bold tabular-nums text-slate-900">Memuat...</span>
                            </div>
                        </div>
                    </div>

                    <div id="stock-out-warning" role="alert"
                        class="hidden mt-3 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800 font-medium"></div>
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
                        <div class="relative rounded-xl border focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('quantity') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror">
                            <input
                                type="number"
                                id="quantity"
                                name="quantity"
                                value="{{ old('quantity') }}"
                                min="1"
                                step="1"
                                required
                                placeholder="Contoh: 5"
                                oninput="checkStockSufficiencyWarning()"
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

                    <!-- Waktu & Tanggal Pengeluaran -->
                    <div>
                        <label for="transaction_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Waktu &amp; Tanggal Keluar <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="datetime-local"
                            id="transaction_at"
                            name="transaction_at"
                            value="{{ old('transaction_at', now()->format('Y-m-d\TH:i')) }}"
                            required
                            onchange="refreshAvailableStock()"
                            class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('transaction_at') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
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
                        placeholder="Contoh: Keperluan ATK rapat pengurus koperasi"
                        maxlength="500"
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('reason') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                    >
                    @error('reason')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                    <p class="text-[11px] text-slate-500 mt-1">Wajib mencantumkan alasan pengeluaran untuk kebutuhan audit persediaan.</p>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Catatan Tambahan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        placeholder="Tambahkan nomor memo, penerima barang, atau keterangan otorisasi lainnya..."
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
                        id="btnSubmitOut"
                        class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        Posting Pengeluaran Barang
                    </button>
                </div>
            </form>
        </x-ui.card>

        <script>
            let currentAvailableStock = null;
            let currentSelectedUnit = 'Pcs';

            function onOutProductChange(select) {
                const option = select.options[select.selectedIndex];
                const unitBadge = document.getElementById('unit-badge');
                const metaBox = document.getElementById('product-meta-box');

                if (select.value) {
                    currentSelectedUnit = option.getAttribute('data-unit') || 'Pcs';
                    unitBadge.textContent = currentSelectedUnit;
                    document.getElementById('meta-code').textContent = option.getAttribute('data-code') || '-';
                    document.getElementById('meta-category').textContent = option.getAttribute('data-category') || '-';
                    document.getElementById('meta-unit').textContent = currentSelectedUnit;
                    metaBox.classList.remove('hidden');
                    refreshAvailableStock();
                } else {
                    currentAvailableStock = null;
                    currentSelectedUnit = 'Pcs';
                    unitBadge.textContent = 'Pcs';
                    metaBox.classList.add('hidden');
                    checkStockSufficiencyWarning();
                }
            }

            function refreshAvailableStock() {
                const select = document.getElementById('product_id');
                const timeInput = document.getElementById('transaction_at');
                const stockEl = document.getElementById('meta-stock');

                if (!select || !select.value || !stockEl) return;

                stockEl.textContent = 'Memuat...';
                const opnameAt = timeInput?.value || '';
                const url = `{{ route('inventory.adjustment.create') }}?product_id=${select.value}&opname_at=${encodeURIComponent(opnameAt)}&physical_quantity=0`;

                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                .then((res) => (res.ok ? res.json() : Promise.reject(new Error('Gagal memuat stok'))))
                .then((data) => {
                    currentAvailableStock = Number(data.book_balance);
                    stockEl.textContent = `${currentAvailableStock} ${currentSelectedUnit}`;
                    stockEl.className = `font-bold tabular-nums ${currentAvailableStock <= 0 ? 'text-rose-700' : 'text-emerald-700'}`;
                    checkStockSufficiencyWarning();
                })
                .catch(() => {
                    currentAvailableStock = null;
                    stockEl.textContent = 'Tidak dapat dimuat';
                    stockEl.className = 'font-medium text-slate-500';
                    checkStockSufficiencyWarning();
                });
            }

            function checkStockSufficiencyWarning() {
                const warnBox = document.getElementById('stock-out-warning');
                const qtyInput = document.getElementById('quantity');
                if (!warnBox || !qtyInput) return;

                const qty = parseInt(qtyInput.value, 10);
                if (currentAvailableStock !== null && currentAvailableStock <= 0) {
                    warnBox.textContent = `Stok buku produk ini saat ini ${currentAvailableStock} ${currentSelectedUnit}. Pengeluaran barang tidak dapat diproses jika stok tidak mencukupi.`;
                    warnBox.classList.remove('hidden');
                    return;
                }

                if (currentAvailableStock !== null && !Number.isNaN(qty) && qty > currentAvailableStock) {
                    warnBox.textContent = `Kuantitas keluar (${qty} ${currentSelectedUnit}) melebihi stok tersedia (${currentAvailableStock} ${currentSelectedUnit}). Sistem akan menolak mutasi yang menyebabkan stok negatif.`;
                    warnBox.classList.remove('hidden');
                    return;
                }

                warnBox.textContent = '';
                warnBox.classList.add('hidden');
            }

            document.addEventListener('DOMContentLoaded', function() {
                const form = document.getElementById('stockOutForm');
                const btn = document.getElementById('btnSubmitOut');
                if (form && btn) {
                    form.addEventListener('submit', function(event) {
                        if (!form.checkValidity()) {
                            event.preventDefault();
                            form.reportValidity();
                            return;
                        }
                        if (btn.disabled) {
                            event.preventDefault();
                            return;
                        }
                        btn.disabled = true;
                        btn.textContent = 'Memproses Pengeluaran...';
                    });
                }

                const select = document.getElementById('product_id');
                if (select && select.value) {
                    onOutProductChange(select);
                }
            });
        </script>
    @endif
</div>
@endsection
