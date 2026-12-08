@extends('layouts.app')

@section('title', 'Penyesuaian Stok (Opname Fisik) — Persediaan')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <x-ui.page-header
        title="Penyesuaian Stok (Opname Fisik)"
        description="Sinkronisasi saldo buku sistem dengan hasil penghitungan fisik barang di gudang secara terstruktur."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Stok Opname'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Ketentuan Kalkulasi Opname Fisik (Bahasa Indonesia Jelas, Tanpa Syntax LaTeX) -->
    <x-ui.alert type="info" title="Cara Kerja Perhitungan Selisih Stok Opname">
        <ul class="list-disc list-inside space-y-1 text-xs mt-1">
            <li><strong>Rumus selisih:</strong> Selisih Stok = Jumlah Hitung Fisik &minus; Saldo Buku Sistem pada waktu opname.</li>
            <li><strong>Jika Hitung Fisik lebih besar dari Saldo Buku (selisih positif):</strong> Sistem mencatat transaksi penyesuaian bertambah (<strong>Adjustment IN</strong>).</li>
            <li><strong>Jika Hitung Fisik lebih kecil dari Saldo Buku (selisih negatif):</strong> Sistem mencatat transaksi penyesuaian berkurang (<strong>Adjustment OUT</strong>).</li>
            <li><strong>Jika Hitung Fisik sama dengan Saldo Buku (selisih 0):</strong> Tidak ada mutasi baru yang dibuat (<strong>No-Op</strong>).</li>
        </ul>
    </x-ui.alert>

    @if($products->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty-state
                type="prerequisite"
                title="Belum Ada Produk Barang Fisik Aktif"
                description="Opname fisik hanya dapat dilakukan untuk produk bertipe Barang Fisik (Goods) yang berstatus aktif. Daftarkan produk barang terlebih dahulu di Master Data."
                :action-url="route('master.products.create')"
                action-label="Tambah Produk Barang"
                :secondary-url="route('inventory.overview')"
                secondary-label="Kembali ke Ringkasan Stok"
            />
        </x-ui.card>
    @else
        <x-ui.card>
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
                        class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('product_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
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
                            class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition @error('opname_at') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror"
                            onchange="triggerDeltaPreview()"
                        >
                        @error('opname_at')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500 mt-1">Saldo buku dihitung tepat pada waktu opname ini.</p>
                    </div>

                    <!-- Jumlah Fisik Hasil Hitung -->
                    <div>
                        <label for="physical_quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Hasil Hitung Fisik (Riil) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative rounded-xl border focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 @error('physical_quantity') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror">
                            <input
                                type="number"
                                id="physical_quantity"
                                name="physical_quantity"
                                value="{{ old('physical_quantity') }}"
                                min="0"
                                step="1"
                                required
                                placeholder="Contoh: 45"
                                class="w-full px-4 py-2.5 rounded-xl text-sm tabular-nums focus:outline-none pr-16"
                                oninput="triggerDeltaPreview()"
                            >
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <span id="unit-badge" class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    {{ isset($selectedProduct) ? ($selectedProduct->unit->name ?? 'Pcs') : 'Pcs' }}
                                </span>
                            </div>
                        </div>
                        @error('physical_quantity')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500 mt-1">Boleh bernilai 0 jika stok fisik habis, tidak boleh negatif.</p>
                    </div>
                </div>

                <!-- LIVE PREVIEW SELISIH STOK DARI BACKEND -->
                <div id="delta-preview-container" class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3 {{ isset($selectedProduct) ? '' : 'hidden' }}">
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-600">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span>Pratinjau Perbandingan Stok Sistem &amp; Fisik</span>
                        </span>
                        <span id="delta-loading-indicator" class="text-teal-600 font-semibold lowercase hidden">
                            menghitung...
                        </span>
                    </div>

                    <div id="delta-preview-error" role="alert"
                        class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2 text-xs text-rose-700 font-medium"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 text-center">
                        <div>
                            <span class="text-[11px] text-slate-500 block font-medium">Saldo Buku Sistem</span>
                            <span id="prev-book-balance" class="text-lg font-extrabold tabular-nums text-slate-800">
                                {{ isset($currentStock) && $selectedProduct ? number_format($currentStock, 0, ',', '.') . ' ' . ($selectedProduct->unit->name ?? 'Pcs') : '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-500 block font-medium">Hitung Fisik Gudang</span>
                            <span id="prev-physical-qty" class="text-lg font-extrabold tabular-nums text-slate-800">—</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-500 block font-medium">Selisih Penyesuaian</span>
                            <span id="prev-delta-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold mt-1 bg-slate-100 text-slate-700">
                                —
                            </span>
                        </div>
                    </div>

                    <div id="delta-explanation" class="text-xs text-slate-600 px-1 leading-relaxed">
                        @if(isset($selectedProduct))
                            Masukkan jumlah hasil hitung fisik untuk menghitung selisih koreksi otomatis.
                        @endif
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
                        rows="2"
                        placeholder="Tambahkan nomor berita acara opname atau nama petugas penghitung..."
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
                        id="btnSubmitAdj"
                        onclick="confirmAdjustmentSubmit()"
                        class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        Posting Penyesuaian Stok
                    </button>
                </div>
            </form>
        </x-ui.card>

        <script>
            let debounceTimer = null;
            let lastPreviewData = null;

            function triggerDeltaPreview() {
                const select = document.getElementById('product_id');
                const unitBadge = document.getElementById('unit-badge');
                const qtyInput = document.getElementById('physical_quantity');
                const timeInput = document.getElementById('opname_at');
                const container = document.getElementById('delta-preview-container');
                const loadingIndicator = document.getElementById('delta-loading-indicator');
                const errBox = document.getElementById('delta-preview-error');

                if (errBox) {
                    errBox.textContent = '';
                    errBox.classList.add('hidden');
                }

                if (!select.value) {
                    lastPreviewData = null;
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

                if (physQty === '' || parseInt(physQty, 10) < 0) {
                    lastPreviewData = null;
                    container.classList.remove('hidden');
                    document.getElementById('prev-physical-qty').textContent = '—';
                    document.getElementById('prev-delta-badge').textContent = '—';
                    document.getElementById('delta-explanation').textContent = 'Masukkan jumlah hasil hitung fisik untuk melihat perhitungan selisih stok.';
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
                const errBox = document.getElementById('delta-preview-error');
                const url = `{{ route('inventory.adjustment.create') }}?product_id=${productId}&opname_at=${encodeURIComponent(opnameAt)}&physical_quantity=${physicalQuantity}`;

                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                .then((response) => {
                    if (!response.ok) throw new Error('Gagal memuat perhitungan selisih stok dari server.');
                    return response.json();
                })
                .then((data) => {
                    lastPreviewData = data;
                    document.getElementById('delta-loading-indicator').classList.add('hidden');
                    document.getElementById('prev-book-balance').textContent = `${data.book_balance} ${unit}`;
                    document.getElementById('prev-physical-qty').textContent = `${data.physical_quantity} ${unit}`;

                    const badge = document.getElementById('prev-delta-badge');
                    const explanation = document.getElementById('delta-explanation');

                    if (data.is_noop) {
                        badge.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-slate-100 text-slate-700 border border-slate-200';
                        badge.textContent = `0 ${unit} (No-Op)`;
                        explanation.innerHTML = `<span class="text-slate-600">Hasil hitung fisik sama dengan saldo buku. Tidak ada transaksi mutasi baru yang akan dibuat (No-Op).</span>`;
                    } else if (data.direction === 'in') {
                        badge.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-emerald-50 text-emerald-700 border border-emerald-200';
                        badge.textContent = `+${data.delta} ${unit} (Adjustment IN)`;
                        explanation.innerHTML = `<span class="text-emerald-700 font-semibold">Stok fisik lebih banyak +${data.delta} ${unit} dari catatan buku. Sistem akan mencatat penambahan stok (Adjustment IN).</span>`;
                    } else {
                        badge.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold mt-1 bg-rose-50 text-rose-700 border border-rose-200';
                        badge.textContent = `${data.delta} ${unit} (Adjustment OUT)`;
                        explanation.innerHTML = `<span class="text-rose-700 font-semibold">Stok fisik lebih sedikit ${data.delta} ${unit} dari catatan buku. Sistem akan mencatat pengurangan stok (Adjustment OUT).</span>`;
                    }
                })
                .catch((err) => {
                    lastPreviewData = null;
                    document.getElementById('delta-loading-indicator').classList.add('hidden');
                    if (errBox) {
                        errBox.textContent = err?.message || 'Tidak dapat memuat pratinjau selisih saat ini. Perhitungan tetap akan divalidasi oleh server saat disimpan.';
                        errBox.classList.remove('hidden');
                    }
                });
            }

            function confirmAdjustmentSubmit() {
                const form = document.getElementById('stockAdjustmentForm');
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const select = document.getElementById('product_id');
                const selectedOption = select.options[select.selectedIndex];
                const productName = selectedOption ? selectedOption.text.trim() : 'Produk terpilih';
                const unit = selectedOption ? (selectedOption.getAttribute('data-unit') || 'Pcs') : 'Pcs';
                const physQty = document.getElementById('physical_quantity').value;

                let consequence = 'Sistem akan membandingkan hasil hitung fisik dengan saldo buku pada waktu opname yang dipilih dan mencatat selisihnya ke ledger persediaan.';
                let variant = 'warning';

                if (lastPreviewData) {
                    if (lastPreviewData.is_noop) {
                        consequence = `Saldo buku (${lastPreviewData.book_balance} ${unit}) sama dengan hasil hitung fisik (${physQty} ${unit}). Sistem tidak akan membuat mutasi baru.`;
                        variant = 'primary';
                    } else if (lastPreviewData.direction === 'in') {
                        consequence = `Saldo buku ${lastPreviewData.book_balance} ${unit} akan disesuaikan menjadi ${physQty} ${unit} (penambahan +${lastPreviewData.delta} ${unit}).`;
                    } else {
                        consequence = `Saldo buku ${lastPreviewData.book_balance} ${unit} akan disesuaikan menjadi ${physQty} ${unit} (pengurangan ${lastPreviewData.delta} ${unit}).`;
                    }
                }

                if (window.KoperasiConfirm) {
                    window.KoperasiConfirm.open({
                        title: 'Konfirmasi Penyesuaian Stok Opname',
                        message: `Simpan hasil opname fisik untuk ${productName} sebanyak ${physQty} ${unit}?`,
                        consequence,
                        confirmLabel: 'Ya, Posting Penyesuaian',
                        cancelLabel: 'Periksa Lagi',
                        loadingLabel: 'Memproses Opname...',
                        variant,
                        form,
                    });
                } else {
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
    @endif
</div>
@endsection
