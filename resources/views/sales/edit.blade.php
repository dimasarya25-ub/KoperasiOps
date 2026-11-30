@extends('layouts.app')

@section('title', 'Edit Draft Bon #' . $sale->id)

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

    $activeProductIds = $products->pluck('id')->all();
    $selectedBranchId = old('branch_id', $sale->branch_id);
    $selectedWorkUnitId = old('work_unit_id', $sale->work_unit_id);
    $formattedTxAt = old('transaction_at', $sale->transaction_at?->format('Y-m-d\TH:i'));
@endphp

<div
    id="sale-edit-page"
    class="max-w-6xl mx-auto space-y-6"
    data-sale-id="{{ $sale->id }}"
    data-header-update-url="{{ route('sales.update', $sale->id) }}"
    data-sale-show-url="{{ route('sales.show', $sale->id) }}"
    data-item-store-url="{{ route('sales.items.store', $sale->id) }}"
    data-work-units-url="{{ route('sales.lookups.work-units') }}"
    data-initial-work-unit-id="{{ $selectedWorkUnitId }}"
    data-products='@json($productsPayload)'
>
    <!-- Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center justify-center w-10 h-10 rounded-xl text-slate-500 bg-white border border-slate-200 hover:text-slate-800 hover:bg-slate-50 transition shrink-0" title="Lihat Detail Draft">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Edit Draft Bon #{{ $sale->id }}
                    </h2>
                    <x-sales.status-badge type="status" :value="$sale->status" />
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Nomor Bon resmi belum diterbitkan pada status Draft. Setiap penyimpanan header dan item diproses langsung oleh server sebagai request terpisah.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                Lihat Detail
            </a>
            <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Kembali ke Daftar
            </a>
        </div>
    </div>

    <!-- BigInt Notice & Inactive Reference Warnings -->
    <div id="bigIntSupportAlert" class="hidden rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
        Browser Anda tidak mendukung <code class="font-mono font-semibold">BigInt</code> untuk pratinjau nominal presisi tinggi. Perhitungan otoritatif tetap diproses oleh server.
    </div>

    @if(($sale->branch && !$sale->branch->is_active) || ($sale->workUnit && !$sale->workUnit->is_active))
        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-950">
            <p class="font-bold">Perhatian Referensi Master Nonaktif:</p>
            <p class="mt-0.5 text-amber-800">
                Cabang ({{ $sale->branch?->name ?? '—' }}) atau Unit Kerja ({{ $sale->workUnit?->name ?? '—' }}) yang sebelumnya tersimpan saat ini berstatus nonaktif. Pilih Cabang dan Unit Kerja aktif sebelum memposting Bon.
            </p>
        </div>
    @endif

    <!-- Authoritative Server Financial Summary vs Live Unsaved Preview -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Ringkasan Total Finansial</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Nilai otoritatif diambil dari database setelah tiap operasi simpan/hapus berhasil.</p>
            </div>
            <span class="text-xs font-semibold text-slate-600">
                <span id="serverItemCount">{{ $sale->items->count() }}</span> baris tersimpan
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Total Server Penagihan BNI</span>
                <div id="serverTotalSelling" class="mt-1 text-xl font-bold text-slate-900 tabular-nums">
                    <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" />
                </div>
                <span class="block text-[11px] text-slate-400 mt-1">
                    Pratinjau lokal baris: <strong id="previewTotalSelling" class="text-slate-600 tabular-nums">—</strong>
                </span>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Total Server Harga Koperasi</span>
                <div id="serverTotalCooperative" class="mt-1 text-xl font-bold text-slate-800 tabular-nums">
                    <x-sales.currency :amount="$sale->getRawOriginal('total_cooperative_amount') ?? $sale->total_cooperative_amount" />
                </div>
                <span class="block text-[11px] text-slate-400 mt-1">
                    Pratinjau lokal baris: <strong id="previewTotalCooperative" class="text-slate-600 tabular-nums">—</strong>
                </span>
            </div>

            <div class="p-4 rounded-xl bg-teal-50/60 border border-teal-200/70">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-teal-700 block">Total Server Fee KOP</span>
                <div id="serverTotalFee" class="mt-1 text-xl font-bold text-teal-700 tabular-nums">
                    <x-sales.currency :amount="$sale->getRawOriginal('total_fee_amount') ?? $sale->total_fee_amount" />
                </div>
                <span class="block text-[11px] text-teal-700/80 mt-1">
                    Pratinjau lokal baris: <strong id="previewTotalFee" class="tabular-nums">—</strong>
                </span>
            </div>
        </div>
    </div>

    <!-- Header Edit Form Card (PATCH /sales/{sale}) -->
    <form id="editHeaderForm" method="POST" action="{{ route('sales.update', $sale->id) }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        @csrf
        @method('PATCH')

        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Header Draft Bon (Operasi Terpisah)</h3>
            <span class="text-[11px] font-medium text-slate-500">Zona Waktu: WIB (Asia/Jakarta)</span>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div id="headerFeedbackBanner" class="hidden"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                <div>
                    <label for="transaction_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Transaksi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="transaction_date"
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', $sale->transaction_date?->format('Y-m-d')) }}"
                        required
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                </div>

                <div>
                    <label for="transaction_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Waktu Kejadian WIB (Opsional)
                    </label>
                    <input
                        id="transaction_at"
                        type="datetime-local"
                        name="transaction_at"
                        value="{{ $formattedTxAt }}"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Kosongkan bila waktu kejadian belum diisi.</p>
                </div>

                <div>
                    <label for="physical_bon_number" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nomor Bon Fisik (Opsional)
                    </label>
                    <input
                        id="physical_bon_number"
                        type="text"
                        name="physical_bon_number"
                        value="{{ old('physical_bon_number', $sale->physical_bon_number) }}"
                        maxlength="100"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                </div>

                <div>
                    <label for="branch_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Cabang BNI (Aktif)
                    </label>
                    <select
                        id="branch_id"
                        name="branch_id"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                        <option value="">-- Pilih Cabang BNI (Opsional saat Draft) --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}@if($branch->code) ({{ $branch->code }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="work_unit_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Unit Kerja BNI
                    </label>
                    <select
                        id="work_unit_id"
                        name="work_unit_id"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition disabled:bg-slate-100 disabled:text-slate-400"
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
                </div>

                <div>
                    <label for="pic_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        PIC / Pemohon BNI
                    </label>
                    <input
                        id="pic_name"
                        type="text"
                        name="pic_name"
                        value="{{ old('pic_name', $sale->pic_name) }}"
                        maxlength="100"
                        class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Catatan Transaksi
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        maxlength="1000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >{{ old('notes', $sale->notes) }}</textarea>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button
                    id="btnSaveHeader"
                    type="submit"
                    class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition"
                >
                    Simpan Perubahan Header
                </button>
            </div>
        </div>
    </form>

    <!-- Existing Items Management Section -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Item Tersimpan pada Draft</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tiap baris item disimpan atau dihapus melalui endpoint tersendiri (<code class="font-mono">PATCH/DELETE</code>) untuk menjaga integritas draft.
                </p>
            </div>
        </div>

        <div id="itemGlobalFeedbackBanner" class="hidden"></div>

        <div id="editItemsEmpty" class="{{ $sale->items->isEmpty() ? '' : 'hidden' }} rounded-2xl bg-white border border-dashed border-slate-300 p-8 text-center">
            <p class="text-sm font-semibold text-slate-700">Belum ada item tersimpan pada draft Bon ini</p>
            <p class="text-xs text-slate-500 mt-1">Gunakan formulir Tambah Item Baru di bawah untuk menambahkan produk aktif.</p>
        </div>

        <div id="editItemsList" class="space-y-4">
            @foreach($sale->items as $item)
                @php
                    $isProductActive = in_array((int) $item->product_id, $activeProductIds, true);
                @endphp
                <div
                    data-existing-item-card="{{ $item->id }}"
                    data-update-url="{{ route('sales.items.update', [$sale->id, $item->id]) }}"
                    data-delete-url="{{ route('sales.items.destroy', [$sale->id, $item->id]) }}"
                    class="p-4 sm:p-5 rounded-2xl border border-slate-200/80 bg-white shadow-xs space-y-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="font-bold text-sm text-slate-900 break-words" data-snapshot-title>{{ $item->item_name_snapshot }}</span>
                            @if($item->item_code_snapshot)
                                <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded">{{ $item->item_code_snapshot }}</span>
                            @endif
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item->item_type === 'service' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                {{ $item->item_type === 'service' ? 'Jasa (Non-Stok)' : 'Barang Fisik' }}
                            </span>
                            @if(!$isProductActive)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    Produk Nonaktif — Perlu Diganti/Hapus
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" data-save-item class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 transition">
                                Simpan Item
                            </button>
                            <button type="button" data-delete-item class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition">
                                Hapus
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4">
                        <div class="md:col-span-5">
                            <label for="existing_product_{{ $item->id }}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Produk / Layanan
                            </label>
                            <select id="existing_product_{{ $item->id }}" data-field="product_id" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                                @if(!$isProductActive)
                                    <option value="{{ $item->product_id }}" selected>[Nonaktif] {{ $item->item_name_snapshot }}</option>
                                @endif
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" {{ (int) $item->product_id === (int) $product->id ? 'selected' : '' }}>
                                        @if($product->code)[{{ $product->code }}] @endif{{ $product->name }} ({{ $product->type === 'service' ? 'Jasa' : 'Barang' }} · {{ $product->unit?->name ?? 'Unit' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label for="existing_qty_{{ $item->id }}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Qty ({{ $item->unit_name_snapshot }})
                            </label>
                            <input
                                id="existing_qty_{{ $item->id }}"
                                type="text"
                                inputmode="numeric"
                                data-field="quantity"
                                value="{{ $item->quantity }}"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                            >
                        </div>

                        <div class="md:col-span-2">
                            <label for="existing_sell_{{ $item->id }}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Harga BNI
                            </label>
                            <input
                                id="existing_sell_{{ $item->id }}"
                                type="text"
                                inputmode="decimal"
                                data-field="selling_price"
                                value="{{ $item->getRawOriginal('selling_price') ?? $item->selling_price }}"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                            >
                        </div>

                        <div class="md:col-span-3">
                            <label for="existing_coop_{{ $item->id }}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Harga Koperasi
                            </label>
                            <input
                                id="existing_coop_{{ $item->id }}"
                                type="text"
                                inputmode="decimal"
                                data-field="cooperative_price"
                                value="{{ $item->getRawOriginal('cooperative_price') ?? $item->cooperative_price }}"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                            >
                        </div>

                        <div class="md:col-span-12">
                            <label for="existing_notes_{{ $item->id }}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Catatan Item
                            </label>
                            <input
                                id="existing_notes_{{ $item->id }}"
                                type="text"
                                maxlength="500"
                                data-field="notes"
                                value="{{ $item->notes }}"
                                class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                            >
                        </div>
                    </div>

                    <div class="hidden" data-card-feedback></div>
                    <div class="hidden p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium" data-row-preview-error></div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-slate-50/90 border border-slate-100 text-xs">
                        <div>
                            <span class="text-[11px] text-slate-400 block">Fee / Satuan</span>
                            <span class="font-semibold text-teal-700 tabular-nums" data-row-preview-fee-unit>
                                <x-sales.currency :amount="$item->getRawOriginal('fee_amount') ?? $item->fee_amount" />
                            </span>
                        </div>
                        <div class="text-right sm:text-left">
                            <span class="text-[11px] text-slate-400 block">Subtotal BNI</span>
                            <span class="font-bold text-slate-900 tabular-nums" data-row-preview-sub-selling>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_selling_price') ?? $item->subtotal_selling_price" />
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Subtotal Koperasi</span>
                            <span class="font-semibold text-slate-800 tabular-nums" data-row-preview-sub-coop>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_cooperative_price') ?? $item->subtotal_cooperative_price" />
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-[11px] text-slate-400 block">Subtotal Fee KOP</span>
                            <span class="font-bold text-teal-700 tabular-nums" data-row-preview-sub-fee>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_fee') ?? $item->subtotal_fee" />
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Add New Item Form Card (POST /sales/{sale}/items) -->
    <form id="newItemForm" method="POST" action="{{ route('sales.items.store', $sale->id) }}" class="bg-white rounded-2xl border border-teal-200/80 shadow-xs overflow-hidden">
        @csrf

        <div class="px-5 py-4 bg-teal-50/60 border-b border-teal-100 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-teal-900">Tambah Item Baru ke Draft</h3>
            <span class="text-[11px] text-teal-700 font-medium">Produk unik (produk yang sudah ada otomatis dikunci)</span>
        </div>

        <div class="p-5 sm:p-6 space-y-4">
            <div id="newItemFeedbackBanner" class="hidden"></div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4">
                <div class="md:col-span-5">
                    <label for="new_item_product_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Produk / Layanan Aktif <span class="text-rose-500">*</span>
                    </label>
                    <select id="new_item_product_id" name="product_id" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">-- Pilih Produk / Layanan --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">
                                @if($product->code)[{{ $product->code }}] @endif{{ $product->name }} ({{ $product->type === 'service' ? 'Jasa' : 'Barang' }} · {{ $product->unit?->name ?? 'Unit' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="new_item_quantity" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Qty <span class="text-rose-500">*</span>
                    </label>
                    <input id="new_item_quantity" type="text" inputmode="numeric" name="quantity" required placeholder="1" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-2">
                    <label for="new_item_selling_price" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Harga BNI <span class="text-rose-500">*</span>
                    </label>
                    <input id="new_item_selling_price" type="text" inputmode="decimal" name="selling_price" required placeholder="50000.00" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-3">
                    <label for="new_item_cooperative_price" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Harga Koperasi <span class="text-rose-500">*</span>
                    </label>
                    <input id="new_item_cooperative_price" type="text" inputmode="decimal" name="cooperative_price" required placeholder="40000.00" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-12">
                    <label for="new_item_notes" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Catatan Item (Opsional)
                    </label>
                    <input id="new_item_notes" type="text" name="notes" maxlength="500" placeholder="Keterangan baris item baru (opsional)" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
            </div>

            <div id="newItemPreviewError" class="hidden p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium"></div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-slate-50/90 border border-slate-100 text-xs">
                <div>
                    <span class="text-[11px] text-slate-400 block">Fee / Satuan</span>
                    <span id="newItemPreviewFeeUnit" class="font-semibold text-teal-700 tabular-nums">—</span>
                </div>
                <div class="text-right sm:text-left">
                    <span class="text-[11px] text-slate-400 block">Subtotal BNI</span>
                    <span id="newItemPreviewSubSelling" class="font-bold text-slate-900 tabular-nums">—</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Subtotal Koperasi</span>
                    <span id="newItemPreviewSubCoop" class="font-semibold text-slate-800 tabular-nums">—</span>
                </div>
                <div class="text-right">
                    <span class="text-[11px] text-slate-400 block">Subtotal Fee KOP</span>
                    <span id="newItemPreviewSubFee" class="font-bold text-teal-700 tabular-nums">—</span>
                </div>
            </div>

            <div class="flex justify-end pt-1">
                <button
                    id="btnAddNewItem"
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-sm shadow-teal-600/25 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Item</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
