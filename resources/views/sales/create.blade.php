@extends('layouts.app')

@section('title', 'Buat Draft Bon Baru')

@section('content')
@php
    $productsPayload = $products->map(static fn ($product): array => [
        'id'          => (int) $product->id,
        'code'        => $product->code,
        'name'        => $product->name,
        'type'        => $product->type,
        'unit_name'   => $product->unit?->name ?? 'Unit',
        'unit_symbol' => $product->unit?->symbol ?? ($product->unit?->name ?? 'unit'),
    ])->values();

    $initialItemsPayload = [];
    if (is_array(old('items'))) {
        $initialItemsPayload = array_values(old('items'));
    }

    $selectedBranchId = old('branch_id');
    $selectedWorkUnitId = old('work_unit_id');
@endphp

<div
    id="sale-create-page"
    class="max-w-6xl mx-auto space-y-6"
    data-products='@json($productsPayload)'
    data-initial-items='@json($initialItemsPayload)'
    data-work-units-url="{{ route('sales.lookups.work-units') }}"
    data-initial-work-unit-id="{{ $selectedWorkUnitId }}"
>
    <!-- Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3">
            <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center w-10 h-10 rounded-xl text-slate-500 bg-white border border-slate-200 hover:text-slate-800 hover:bg-slate-50 transition shrink-0" title="Kembali ke Daftar Bon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Buat Draft Bon Unit Kerja BNI</h2>
                    <x-sales.status-badge type="status" value="draft" />
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Simpan konsep transaksi Bon (nomor resmi dan pemotongan stok belum diterbitkan pada status Draft).
                </p>
            </div>
        </div>

        <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition self-start sm:self-auto">
            Kembali ke Daftar
        </a>
    </div>

    <!-- BigInt Browser Guard Notice -->
    <div id="bigIntSupportAlert" class="hidden rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
        Browser Anda tidak mendukung <code class="font-mono font-semibold">BigInt</code> untuk pratinjau nominal presisi tinggi. Pratinjau client-side dinonaktifkan tanpa fallback floating-point; perhitungan akhir tetap diproses presisi oleh server.
    </div>

    <!-- Server Validation Summary -->
    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-900 shadow-xs">
            <p class="font-bold text-rose-950 mb-1.5">Gagal menyimpan draft Bon. Periksa kembali isian berikut:</p>
            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="createDraftForm" method="POST" action="{{ route('sales.store') }}" class="space-y-6">
        @csrf

        <!-- Header Bon Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Informasi Header Transaksi Bon</h3>
                <span class="text-[11px] font-medium text-slate-500">Zona Waktu: WIB (Asia/Jakarta)</span>
            </div>

            <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                <!-- Transaction Date -->
                <div>
                    <label for="transaction_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Transaksi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="transaction_date"
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', now('Asia/Jakarta')->toDateString()) }}"
                        required
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('transaction_date') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                    @error('transaction_date')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Transaction At (Nullable WIB) -->
                <div>
                    <label for="transaction_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Waktu Kejadian WIB (Opsional saat Draft)
                    </label>
                    <input
                        id="transaction_at"
                        type="datetime-local"
                        name="transaction_at"
                        value="{{ old('transaction_at') }}"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('transaction_at') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Kosongkan bila waktu kejadian (Asia/Jakarta) belum dicatat.</p>
                    @error('transaction_at')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Physical Bon Number -->
                <div>
                    <label for="physical_bon_number" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nomor Bon Fisik (Opsional)
                    </label>
                    <input
                        id="physical_bon_number"
                        type="text"
                        name="physical_bon_number"
                        value="{{ old('physical_bon_number') }}"
                        maxlength="100"
                        placeholder="Contoh: BON-KERTAS-014"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border text-sm text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('physical_bon_number') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                    @error('physical_bon_number')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Branch -->
                <div>
                    <label for="branch_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Cabang BNI (Aktif)
                    </label>
                    <select
                        id="branch_id"
                        name="branch_id"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('branch_id') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                        <option value="">-- Pilih Cabang BNI (Opsional saat Draft) --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}@if($branch->code) ({{ $branch->code }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Work Unit (Dynamic Lookup by Branch) -->
                <div>
                    <label for="work_unit_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Unit Kerja BNI
                    </label>
                    <select
                        id="work_unit_id"
                        name="work_unit_id"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition disabled:bg-slate-100 disabled:text-slate-400 {{ $errors->has('work_unit_id') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                        @if($initialWorkUnits->isNotEmpty())
                            <option value="">-- Pilih Unit Kerja (Opsional saat Draft) --</option>
                            @foreach($initialWorkUnits as $unit)
                                <option value="{{ $unit->id }}" {{ (string) $selectedWorkUnitId === (string) $unit->id ? 'selected' : '' }}>
                                    {{ $unit->name }}
                                </option>
                            @endforeach
                        @else
                            <option value="">-- Pilih Cabang BNI terlebih dahulu --</option>
                        @endif
                    </select>
                    <p id="work_unit_lookup_status" class="hidden mt-1.5 text-xs"></p>
                    @error('work_unit_id')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PIC Name -->
                <div>
                    <label for="pic_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        PIC / Pemohon BNI
                    </label>
                    <input
                        id="pic_name"
                        type="text"
                        name="pic_name"
                        value="{{ old('pic_name') }}"
                        maxlength="100"
                        placeholder="Nama pemohon / PIC unit kerja"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('pic_name') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Opsional saat draft; wajib diisi sebelum posting Bon.</p>
                    @error('pic_name')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Catatan Transaksi (Opsional)
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        maxlength="1000"
                        placeholder="Catatan umum pengajuan atau keterangan unit kerja..."
                        class="w-full px-3.5 py-2.5 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition {{ $errors->has('notes') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Dynamic Item Management Section -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rincian Item Barang &amp; Layanan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Produk bersifat unik per lembar Bon. Item layanan (<span class="font-semibold text-sky-700">Jasa</span>) tidak memotong stok gudang.
                    </p>
                </div>
                <button
                    id="btnAddDraftItem"
                    type="button"
                    class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition self-start sm:self-auto"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Item</span>
                </button>
            </div>

            <div id="duplicateProductAlert" class="hidden rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs font-medium text-amber-900"></div>

            <div id="draftItemsEmpty" class="rounded-2xl bg-white border border-dashed border-slate-300 p-8 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada baris item ditambahkan</p>
                <p class="text-xs text-slate-500 mt-1">
                    Anda dapat menyimpan draft kosong terlebih dahulu atau menekan tombol <span class="font-semibold">Tambah Item</span> untuk menambahkan produk aktif.
                </p>
            </div>

            <div id="draftItemsContainer" class="space-y-4"></div>
        </div>

        <!-- Live Financial Preview Summary & Submit Footer -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Pratinjau Ringkasan Finansial</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Dihitung di client menggunakan BigInt minor units sebagai pratinjau UX. Total otoritatif ditetapkan oleh server saat penyimpanan.</p>
                </div>
                <span class="text-xs font-semibold text-slate-600">
                    <span id="summaryItemCount">0</span> baris item
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Pratinjau Total BNI</span>
                    <span id="summaryTotalSelling" class="mt-1 block text-xl font-bold text-slate-900 tabular-nums">Rp 0,00</span>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Pratinjau Total Koperasi</span>
                    <span id="summaryTotalCooperative" class="mt-1 block text-xl font-bold text-slate-800 tabular-nums">Rp 0,00</span>
                </div>
                <div class="p-4 rounded-xl bg-teal-50/60 border border-teal-200/70">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-teal-700 block">Pratinjau Total Fee KOP</span>
                    <span id="summaryTotalFee" class="mt-1 block text-xl font-bold text-teal-700 tabular-nums">Rp 0,00</span>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2 border-t border-slate-100">
                <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                    Batal
                </a>
                <button
                    id="btnSubmitDraft"
                    type="submit"
                    class="inline-flex items-center justify-center min-h-[44px] px-6 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm shadow-teal-600/25 transition"
                >
                    Simpan Draft
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
