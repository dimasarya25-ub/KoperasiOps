@extends('layouts.app')

@section('title', 'Penyesuaian Stok (Opname Fisik) — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Penyesuaian Stok (Opname Fisik)</h2>
            <p class="text-sm text-slate-500 mt-1">Sinkronisasi saldo buku ledger dengan hasil hitung fisik barang di gudang secara deterministik.</p>
        </div>
        <a href="{{ route('inventory.overview') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <!-- Alert Ketentuan Opname Fisik -->
    <div class="rounded-2xl bg-teal-50/70 border border-teal-200/80 p-5 text-teal-900 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-teal-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 01-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </div>
            <div class="space-y-1 text-xs">
                <h4 class="text-sm font-bold text-teal-950">Mekanisme Kalkulasi Delta Opname:</h4>
                <ul class="list-disc list-inside space-y-0.5 text-teal-800">
                    <li>Sistem menghitung $\Delta = \text{Stok Fisik} - \text{Saldo Buku}$ pada titik kronologis waktu opname.</li>
                    <li>Jika Fisik > Buku ($\Delta > 0$): Sistem mencatat transaksi <strong>Adjustment IN</strong> (+).</li>
                    <li>Jika Fisik < Buku ($\Delta < 0$): Sistem mencatat transaksi <strong>Adjustment OUT</strong> (-).</li>
                    <li>Jika Fisik = Buku ($\Delta = 0$): Sistem tidak membuat mutasi (<strong>No-Op</strong>).</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Form Opname Fisik -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs">
        <form id="stockAdjustmentForm" method="POST" action="{{ route('inventory.adjustment.store') }}" class="space-y-6">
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
                    onchange="triggerDeltaPreview()"
                >
                    <option value="">-- Pilih Barang untuk Opname --</option>
                    @foreach($products as $prod)
                        <option
                            value="{{ $prod->id }}"
                            data-unit="{{ $prod->unit->name ?? 'Pcs' }}"
                            data-code="{{ $prod->code ?? '-' }}"
                            {{ (old('product_id') == $prod->id || request('product_id') == $prod->id || (isset($selectedProduct) && $selectedProduct->id == $prod->id)) ? 'selected' : '' }}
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
                <!-- Waktu Opname Fisik -->
                <div>
                    <label for="opname_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Waktu Opname Fisik <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="datetime-local"
                        id="opname_at"
                        name="opname_at"
                        value="{{ old('opname_at', now()->format('Y-m-d\TH:i')) }}"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('opname_at') border-rose-300 bg-rose-50/30 @enderror"
                        onchange="triggerDeltaPreview()"
                    >
                    @error('opname_at')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Saldo buku dihitung pada titik kronologis ini.</p>
                </div>

                <!-- Jumlah Fisik Hasil Hitung (Physical Quantity) -->
                <div>
                    <label for="physical_quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Hasil Hitung Fisik (Riil) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative rounded-xl border border-slate-200 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('physical_quantity') border-rose-300 bg-rose-50/30 @enderror">
                        <input
                            type="number"
                            id="physical_quantity"
                            name="physical_quantity"
                            value="{{ old('physical_quantity') }}"
                            min="0"
                            step="1"
                            required
                            placeholder="Contoh: 45"
                            class="w-full px-4 py-2.5 rounded-xl text-sm focus:outline-none pr-16"
                            oninput="triggerDeltaPreview()"
                        >
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                            <span id="unit-badge" class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                Pcs
                            </span>
                        </div>
                    </div>
                    @error('physical_quantity')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Boleh bernilai 0 (jika fisik habis), tidak boleh negatif.</p>
                </div>
            </div>

            <!-- LIVE PREVIEW DELTA KALKULASI DARI BACKEND -->
            <div id="delta-preview-container" class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3 hidden">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>Preview Koreksi Stok (Backend Kalkulasi)</span>
                    </span>
                    <span id="delta-loading-indicator" class="text-teal-600 font-semibold lowercase hidden">
                        menghitung...
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3 p-3.5 rounded-xl bg-white border border-slate-100 text-center">
                    <div>
                        <span class="text-[11px] text-slate-400 block font-medium">Saldo Buku Ledger</span>
                        <span id="prev-book-balance" class="text-lg font-extrabold text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block font-medium">Hitung Fisik Gudang</span>
                        <span id="prev-physical-qty" class="text-lg font-extrabold text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block font-medium">Koreksi Delta ($\Delta$)</span>
                        <span id="prev-delta-badge" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold mt-1 bg-slate-100 text-slate-700">
                            -
                        </span>
                    </div>
                </div>

                <div id="delta-explanation" class="text-xs text-slate-600 px-1">
                    <!-- Penjelasan interaktif delta -->
                </div>
            </div>

            <!-- Alasan Penyesuaian (Wajib) -->
            <div>
                <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Alasan Penyesuaian Opname <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="reason"
                    name="reason"
                    value="{{ old('reason', 'Penyesuaian hasil stock opname fisik gudang') }}"
                    required
                    placeholder="Contoh: Selisih fisik audit akhir bulan / barang rusak"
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
                    rows="2"
                    placeholder="Tambahkan nomor berita acara opname atau nama petugas penghitung..."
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
                    id="btnSubmitAdj"
                    onclick="handleSubmitAdj(this)"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition"
                >
                    Posting Penyesuaian Stok
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let debounceTimer = null;

    function triggerDeltaPreview() {
        const select = document.getElementById('product_id');
        const unitBadge = document.getElementById('unit-badge');
        const qtyInput = document.getElementById('physical_quantity');
        const timeInput = document.getElementById('opname_at');
        const container = document.getElementById('delta-preview-container');
        const loadingIndicator = document.getElementById('delta-loading-indicator');

        if (!select.value) {
            container.classList.add('hidden');
            unitBadge.textContent = 'Pcs';
            return;
        }

        const selectedOption = select.options[select.selectedIndex];
        const unit = selectedOption.getAttribute('data-unit') || 'Pcs';
        unitBadge.textContent = unit;

        const pId = select.value;
        const opnameAt = timeInput.value;
        const physQty = qtyInput.value;

        if (physQty === '' || parseInt(physQty) < 0) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        loadingIndicator.classList.remove('hidden');

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fetchBackendPreview(pId, opnameAt, physQty, unit);
        }, 200);
    }

    function fetchBackendPreview(productId, opnameAt, physicalQuantity, unit) {
        const url = `{{ route('inventory.adjustment.create') }}?product_id=${productId}&opname_at=${encodeURIComponent(opnameAt)}&physical_quantity=${physicalQuantity}`;

        fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.json();
        })
        .then(data => {
            document.getElementById('delta-loading-indicator').classList.add('hidden');
            document.getElementById('prev-book-balance').textContent = `${data.book_balance} ${unit}`;
            document.getElementById('prev-physical-qty').textContent = `${data.physical_quantity} ${unit}`;

            const badge = document.getElementById('prev-delta-badge');
            const explanation = document.getElementById('delta-explanation');

            if (data.is_noop) {
                badge.className = "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-slate-100 text-slate-700 border border-slate-200";
                badge.textContent = `0 ${unit} (No-Op)`;
                explanation.innerHTML = `<span class="text-slate-600">Hasil hitung fisik sama dengan saldo buku. Tidak ada transaksi mutasi yang akan dibuat (No-Op).</span>`;
            } else if (data.direction === 'in') {
                badge.className = "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-emerald-50 text-emerald-700 border border-emerald-200";
                badge.textContent = `+${data.delta} ${unit} (Adjustment IN)`;
                explanation.innerHTML = `<span class="text-emerald-700 font-semibold">Stok fisik berlebih +${data.delta} ${unit}. Sistem akan membuat transaksi Adjustment bertambah (IN).</span>`;
            } else {
                badge.className = "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-rose-50 text-rose-700 border border-rose-200";
                badge.textContent = `${data.delta} ${unit} (Adjustment OUT)`;
                explanation.innerHTML = `<span class="text-rose-700 font-semibold">Stok fisik kurang ${data.delta} ${unit}. Sistem akan membuat transaksi Adjustment berkurang (OUT).</span>`;
            }
        })
        .catch(err => {
            document.getElementById('delta-loading-indicator').classList.add('hidden');
            console.error('Preview error:', err);
        });
    }

    function handleSubmitAdj(button) {
        const form = document.getElementById('stockAdjustmentForm');
        if (form.checkValidity()) {
            button.disabled = true;
            button.innerHTML = `
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Memproses Opname...
            `;
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const select = document.getElementById('product_id');
        const qty = document.getElementById('physical_quantity');
        if (select && select.value && qty && qty.value !== '') {
            triggerDeltaPreview();
        }
    });
</script>
@endsection
