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
    $hasMissingPrerequisites = $branches->isEmpty() || $products->isEmpty();
@endphp

<div
    id="sale-create-page"
    class="max-w-6xl mx-auto space-y-6"
    data-products='@json($productsPayload)'
    data-initial-items='@json($initialItemsPayload)'
    data-work-units-url="{{ route('sales.lookups.work-units') }}"
    data-initial-work-unit-id="{{ $selectedWorkUnitId }}"
>
    <x-ui.page-header
        title="Buat Draft Bon Unit Kerja BNI"
        description="Simpan konsep transaksi Bon (nomor resmi dan pemotongan stok belum diterbitkan pada status Draft)."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Bon & Penjualan', 'url' => route('sales.index')],
            ['label' => 'Buat Draft Bon'],
        ]"
        badge="Draft"
    >
        <x-slot:actions>
            <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Kembali ke Daftar
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($hasMissingPrerequisites)
        <x-ui.card>
            @php
                if ($branches->isEmpty() && $products->isEmpty()) {
                    $prereqTitle = 'Cabang BNI & Produk Aktif Belum Tersedia';
                    $prereqDesc = 'Untuk membuat draft Bon, minimal 1 Cabang BNI aktif dan 1 Produk/Layanan aktif harus tersedia di Master Data.';
                    $primaryUrl = route('master.branches.index');
                    $primaryLabel = 'Kelola Cabang & Unit Kerja';
                    $secondaryUrl = route('master.products.index');
                    $secondaryLabel = 'Kelola Master Produk';
                } elseif ($branches->isEmpty()) {
                    $prereqTitle = 'Cabang BNI Aktif Belum Tersedia';
                    $prereqDesc = 'Tambahkan atau aktifkan minimal 1 Cabang BNI beserta Unit Kerjanya terlebih dahulu sebelum membuat draft Bon.';
                    $primaryUrl = route('master.branches.index');
                    $primaryLabel = 'Kelola Cabang & Unit Kerja';
                    $secondaryUrl = route('sales.index');
                    $secondaryLabel = 'Kembali ke Daftar Bon';
                } else {
                    $prereqTitle = 'Produk atau Layanan Aktif Belum Tersedia';
                    $prereqDesc = 'Tambahkan atau aktifkan minimal 1 Produk/Layanan di Master Produk terlebih dahulu sebelum membuat draft Bon.';
                    $primaryUrl = route('master.products.index');
                    $primaryLabel = 'Kelola Master Produk';
                    $secondaryUrl = route('sales.index');
                    $secondaryLabel = 'Kembali ke Daftar Bon';
                }
            @endphp
            <x-ui.empty-state
                type="prerequisite"
                :title="$prereqTitle"
                :description="$prereqDesc"
                :action-url="$primaryUrl"
                :action-label="$primaryLabel"
                :secondary-url="$secondaryUrl"
                :secondary-label="$secondaryLabel"
            />
        </x-ui.card>
    @else
        <!-- BigInt Browser Guard Notice -->
        <div id="bigIntSupportAlert" class="hidden rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
            Browser Anda tidak mendukung <code class="font-mono font-semibold">BigInt</code> untuk pratinjau nominal presisi tinggi. Pratinjau client-side dinonaktifkan tanpa fallback floating-point; perhitungan akhir tetap diproses presisi oleh server.
        </div>

        <!-- Server Validation Summary -->
        @if($errors->any())
            <x-ui.alert type="error" title="Gagal menyimpan draft Bon. Periksa kembali isian berikut:">
                <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form id="createDraftForm" method="POST" action="{{ route('sales.store') }}" class="space-y-6">
            @csrf

            <!-- Header Bon Card -->
            <x-ui.card
                title="Informasi Header Transaksi Bon"
                description="Lengkapi tanggal transaksi, unit kerja BNI, PIC pemohon, serta nomor Bon fisik bila tersedia."
            >
                <x-slot:headerActions>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600">
                        Zona Waktu: WIB (Asia/Jakarta)
                    </span>
                </x-slot:headerActions>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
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
            </x-ui.card>

            <!-- Dynamic Item Management Section -->
            <x-ui.card
                title="Rincian Item Barang & Layanan"
                description="Produk bersifat unik per lembar Bon. Item layanan (Jasa) tidak memotong stok gudang."
            >
                <x-slot:headerActions>
                    <button
                        id="btnAddDraftItem"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Item</span>
                    </button>
                </x-slot:headerActions>

                <div class="space-y-4">
                    <div id="duplicateProductAlert" class="hidden rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs font-medium text-amber-900"></div>

                    <div id="draftItemsEmpty" class="rounded-2xl bg-slate-50/70 border border-dashed border-slate-300 p-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada baris item ditambahkan</p>
                        <p class="text-xs text-slate-500 mt-1">
                            Anda dapat menyimpan draft kosong terlebih dahulu atau menekan tombol <span class="font-semibold">Tambah Item</span> untuk menambahkan produk aktif.
                        </p>
                    </div>

                    <div id="draftItemsContainer" class="space-y-4"></div>
                </div>
            </x-ui.card>

            <!-- Live Financial Preview Summary & Submit Footer -->
            <x-ui.card
                title="Pratinjau Ringkasan Finansial"
                description="Dihitung di client menggunakan BigInt minor units sebagai pratinjau UX. Total otoritatif ditetapkan oleh server saat penyimpanan."
            >
                <x-slot:headerActions>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <span id="summaryItemCount" class="mr-1">0</span> baris item
                    </span>
                </x-slot:headerActions>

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

                <x-slot:footer>
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button
                            id="btnSubmitDraft"
                            type="submit"
                            class="inline-flex items-center justify-center min-h-[42px] px-6 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm shadow-teal-600/25 transition"
                        >
                            Simpan Draft
                        </button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </form>
    @endif
</div>
@endsection
