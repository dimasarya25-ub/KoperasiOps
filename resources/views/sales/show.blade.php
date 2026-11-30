@extends('layouts.app')

@section('title', $sale->sale_number ? 'Detail Bon ' . $sale->sale_number : 'Detail Draft Bon #' . $sale->id)

@section('content')
@php
    $postErrorKeys = [
        'branch_id',
        'work_unit_id',
        'pic_name',
        'transaction_date',
        'transaction_at',
        'stock',
        'items',
        'product_id',
        'selling_price',
    ];
    $openPostModalOnLoad = $sale->status === 'draft' && (
        old('_action_modal') === 'post'
        || $errors->hasAny($postErrorKeys)
    );
    $openCancelModalOnLoad = $sale->status === 'posted' && (
        old('_action_modal') === 'cancel'
        || $errors->has('cancellation_reason')
    );

    $draftMissingPrereqs = [];
    if ($sale->status === 'draft') {
        if (!$sale->branch_id) {
            $draftMissingPrereqs[] = 'Cabang BNI belum dipilih.';
        }
        if (!$sale->work_unit_id) {
            $draftMissingPrereqs[] = 'Unit Kerja BNI belum dipilih.';
        }
        if (!is_string($sale->pic_name) || trim($sale->pic_name) === '') {
            $draftMissingPrereqs[] = 'Nama PIC / pemohon BNI belum diisi.';
        }
        if ($sale->items->isEmpty()) {
            $draftMissingPrereqs[] = 'Minimal 1 item barang atau jasa harus ditambahkan.';
        }
    }
@endphp

<div id="sale-show-page" class="max-w-6xl mx-auto space-y-6">
    <!-- Top Header & Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center w-10 h-10 rounded-xl text-slate-500 bg-white border border-slate-200 hover:text-slate-800 hover:bg-slate-50 transition shrink-0" title="Kembali ke Daftar Bon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    @if($sale->sale_number)
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-mono break-all">
                            {{ $sale->sale_number }}
                        </h2>
                    @else
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                            Draft Bon #{{ $sale->id }}
                        </h2>
                    @endif
                    <x-sales.status-badge type="status" :value="$sale->status" />
                    <x-sales.status-badge type="billing" :value="$sale->billing_status" />
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Tanggal Transaksi: {{ $sale->transaction_date ? $sale->transaction_date->translatedFormat('d F Y') : '—' }}
                    @if($sale->transaction_at)
                        &middot; Kejadian: {{ $sale->transaction_at->format('d M Y, H:i') }} WIB
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            @if($sale->status === 'draft')
                <a href="{{ route('sales.edit', $sale->id) }}" class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/25 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Draft</span>
                </a>
                <button
                    type="button"
                    data-open-modal="postSaleModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/25 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Posting Bon</span>
                </button>
                <button
                    type="button"
                    data-open-modal="deleteDraftModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Hapus Draft</span>
                </button>
            @elseif($sale->status === 'posted')
                <button
                    type="button"
                    data-open-modal="cancelSaleModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/25 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Batalkan Bon</span>
                </button>
            @endif
            <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Kembali ke Daftar Bon
            </a>
        </div>
    </div>

    <!-- Server Validation Errors Summary -->
    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-900 shadow-xs">
            <p class="font-bold text-rose-950 mb-1">Aksi tidak dapat diproses:</p>
            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Transaction State Banner -->
    @if($sale->status === 'draft')
        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-amber-950 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-xs space-y-1">
                <h3 class="text-sm font-bold text-amber-950">Status Draft — Transaksi Belum Dibukukan</h3>
                <p class="text-amber-800 leading-relaxed">
                    Nomor Bon resmi belum diterbitkan dan saldo stok barang fisik belum dipotong hingga transaksi ini diposting oleh bendahara.
                </p>
            </div>
        </div>
    @elseif($sale->status === 'posted')
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-950 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-xs space-y-1">
                <h3 class="text-sm font-bold text-emerald-950">Bon Sah &amp; Telah Dibukukan ({{ $sale->sale_number }})</h3>
                <p class="text-emerald-800 leading-relaxed">
                    Dibukukan pada
                    <span class="font-semibold">{{ $sale->posted_at ? $sale->posted_at->format('d M Y, H:i') . ' WIB' : '—' }}</span>
                    @if($sale->poster)
                        oleh <span class="font-semibold">{{ $sale->poster->name }}</span>
                    @endif
                    . Snapshot harga, satuan, dan mutasi stok barang fisik telah dikunci.
                </p>
            </div>
        </div>
    @elseif($sale->status === 'cancelled')
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-950 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div class="text-xs space-y-1.5 min-w-0">
                <h3 class="text-sm font-bold text-rose-950">Bon Dibatalkan — Stok Fisik Telah Dibalik</h3>
                <p class="text-rose-800 leading-relaxed">
                    Dibatalkan pada
                    <span class="font-semibold">{{ $sale->cancelled_at ? $sale->cancelled_at->format('d M Y, H:i') . ' WIB' : '—' }}</span>
                    @if($sale->canceller)
                        oleh <span class="font-semibold">{{ $sale->canceller->name }}</span>
                    @endif
                    . Mutasi stok item barang pada Bon ini telah dibalik secara atomik melalui contra-entry reversal dan detail transaksi asli tetap dipertahankan untuk audit.
                </p>
                <div class="p-3 rounded-xl bg-white/80 border border-rose-200 text-rose-900">
                    <span class="font-semibold block text-[11px] uppercase tracking-wider text-rose-700">Alasan Pembatalan:</span>
                    <p class="mt-0.5 font-medium whitespace-pre-line break-words">{{ $sale->cancellation_reason ?: '—' }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Financial Totals Summary (Direct DB decimal strings, zero recalculation) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Penagihan BNI</span>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" />
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Akumulasi nilai tagihan resmi transaksi Bon</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Harga Koperasi</span>
            <div class="mt-2 text-2xl font-bold text-slate-800">
                <x-sales.currency :amount="$sale->getRawOriginal('total_cooperative_amount') ?? $sale->total_cooperative_amount" />
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Nilai pokok / harga koperasi tercatat di basis data</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Fee KOP</span>
            <div class="mt-2 text-2xl font-bold text-teal-700">
                <x-sales.currency :amount="$sale->getRawOriginal('total_fee_amount') ?? $sale->total_fee_amount" />
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Selisih margin penagihan dan harga koperasi</p>
        </div>
    </div>

    <!-- Header Information Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Informasi Header Transaksi Bon</h3>
            <span class="text-xs text-slate-400 font-mono">ID Internal #{{ $sale->id }}</span>
        </div>

        <div class="p-5 sm:p-6 space-y-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-400">Nomor Bon Internal</dt>
                    <dd class="mt-1 font-semibold text-slate-900">
                        @if($sale->sale_number)
                            <span class="font-mono">{{ $sale->sale_number }}</span>
                        @else
                            <span class="text-amber-800">Belum diterbitkan (Draft)</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">Nomor Bon Fisik</dt>
                    <dd class="mt-1 font-semibold text-slate-800 font-mono break-all">
                        {{ $sale->physical_bon_number ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">Status Penagihan</dt>
                    <dd class="mt-1">
                        <x-sales.status-badge type="billing" :value="$sale->billing_status" />
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">Tanggal Transaksi</dt>
                    <dd class="mt-1 font-semibold text-slate-800">
                        {{ $sale->transaction_date ? $sale->transaction_date->translatedFormat('d F Y') : '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">Waktu Kejadian</dt>
                    <dd class="mt-1 font-semibold text-slate-800">
                        {{ $sale->transaction_at ? $sale->transaction_at->format('d F Y, H:i') . ' WIB' : 'Belum dicatat' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">PIC / Pemohon BNI</dt>
                    <dd class="mt-1 font-semibold text-slate-800 break-words">
                        {{ $sale->pic_name ?: 'Belum ditentukan' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-400">Cabang BNI</dt>
                    <dd class="mt-1 font-semibold text-slate-900 break-words">
                        {{ $sale->branch?->name ?? 'Belum ditentukan' }}
                        @if($sale->branch?->code)
                            <span class="ml-1 font-mono text-xs font-normal text-slate-500">({{ $sale->branch->code }})</span>
                        @endif
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-400">Unit Kerja BNI</dt>
                    <dd class="mt-1 font-semibold text-slate-900 break-words">
                        {{ $sale->workUnit?->name ?? 'Belum ditentukan' }}
                        @if($sale->workUnit?->code)
                            <span class="ml-1 font-mono text-xs font-normal text-slate-500">({{ $sale->workUnit->code }})</span>
                        @endif
                    </dd>
                </div>
            </dl>

            <!-- Catatan -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                <span class="text-slate-400 block font-medium">Catatan Transaksi:</span>
                <p class="text-slate-700 mt-1 whitespace-pre-line break-words">{{ $sale->notes ?: 'Tidak ada catatan.' }}</p>
            </div>

            <!-- Audit Trail -->
            <div class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs text-slate-500">
                <div>
                    <span class="text-slate-400 block">Dibuat Oleh:</span>
                    <span class="font-semibold text-slate-700">{{ $sale->creator?->name ?? 'Sistem' }}</span>
                    <span class="block text-[11px] text-slate-400">
                        {{ $sale->created_at ? $sale->created_at->format('d M Y, H:i') . ' WIB' : '—' }}
                    </span>
                </div>

                <div>
                    <span class="text-slate-400 block">Diposting Oleh:</span>
                    <span class="font-semibold text-slate-700">{{ $sale->poster?->name ?? '—' }}</span>
                    <span class="block text-[11px] text-slate-400">
                        {{ $sale->posted_at ? $sale->posted_at->format('d M Y, H:i') . ' WIB' : '—' }}
                    </span>
                </div>

                <div>
                    <span class="text-slate-400 block">Dibatalkan Oleh:</span>
                    <span class="font-semibold text-slate-700">{{ $sale->canceller?->name ?? '—' }}</span>
                    <span class="block text-[11px] text-slate-400">
                        {{ $sale->cancelled_at ? $sale->cancelled_at->format('d M Y, H:i') . ' WIB' : '—' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Snapshot Items Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Rincian Item &amp; Snapshot Harga</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Nama, kode, satuan, dan nominal berasal langsung dari snapshot transaksi.</p>
            </div>
            <span class="text-xs font-semibold text-slate-600">
                {{ number_format($sale->items->count(), 0, ',', '.') }} baris item
            </span>
        </div>

        @if($sale->items->isEmpty())
            <x-sales.empty-state
                title="Belum ada item rincian"
                description="Transaksi draft Bon ini belum memiliki baris barang atau jasa."
            />
        @else
            <!-- Desktop Table -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4">Produk (Snapshot)</th>
                            <th class="py-3.5 px-3 text-center">Tipe</th>
                            <th class="py-3.5 px-3 text-right">Qty</th>
                            <th class="py-3.5 px-3">Satuan</th>
                            <th class="py-3.5 px-3 text-right">Harga BNI</th>
                            <th class="py-3.5 px-3 text-right">Harga Kop.</th>
                            <th class="py-3.5 px-3 text-right">Fee KOP</th>
                            <th class="py-3.5 px-3 text-right">Sub. Penagihan</th>
                            <th class="py-3.5 px-3 text-right">Sub. Koperasi</th>
                            <th class="py-3.5 px-4 text-right">Sub. Fee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($sale->items as $item)
                            <tr class="hover:bg-slate-50/60 transition align-top">
                                <td class="py-3.5 px-4 max-w-[260px]">
                                    <div class="font-semibold text-slate-900 break-words">
                                        {{ $item->item_name_snapshot }}
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                        @if($item->item_code_snapshot)
                                            <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">
                                                {{ $item->item_code_snapshot }}
                                            </span>
                                        @endif
                                        @if($item->stockMutation)
                                            <a href="{{ route('inventory.history.show', $item->stockMutation) }}" class="text-[11px] font-medium text-teal-700 hover:underline">
                                                Mutasi #{{ $item->stockMutation->id }}
                                            </a>
                                        @endif
                                    </div>
                                    @if($item->notes)
                                        <p class="text-[11px] text-slate-500 mt-1 break-words">
                                            Catatan: {{ $item->notes }}
                                        </p>
                                    @endif
                                </td>

                                <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                    @if($item->item_type === 'service')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            Jasa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                            Barang
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-3 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                    {{ number_format($item->quantity, 0, ',', '.') }}
                                </td>

                                <td class="py-3.5 px-3 text-slate-700 whitespace-nowrap">
                                    {{ $item->unit_name_snapshot }}
                                </td>

                                <td class="py-3.5 px-3 text-right font-medium text-slate-800 whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('selling_price') ?? $item->selling_price" />
                                </td>

                                <td class="py-3.5 px-3 text-right text-slate-700 whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('cooperative_price') ?? $item->cooperative_price" />
                                </td>

                                <td class="py-3.5 px-3 text-right text-teal-700 font-medium whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('fee_amount') ?? $item->fee_amount" />
                                </td>

                                <td class="py-3.5 px-3 text-right font-bold text-slate-900 whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('subtotal_selling_price') ?? $item->subtotal_selling_price" />
                                </td>

                                <td class="py-3.5 px-3 text-right font-medium text-slate-800 whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('subtotal_cooperative_price') ?? $item->subtotal_cooperative_price" />
                                </td>

                                <td class="py-3.5 px-4 text-right font-bold text-teal-700 whitespace-nowrap">
                                    <x-sales.currency :amount="$item->getRawOriginal('subtotal_fee') ?? $item->subtotal_fee" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50/90 border-t-2 border-slate-200 font-bold text-slate-900">
                            <td colspan="7" class="py-3.5 px-4 text-right uppercase tracking-wider text-[11px] text-slate-500">
                                Total Tercatat Transaksi Bon
                            </td>
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" />
                            </td>
                            <td class="py-3.5 px-3 text-right whitespace-nowrap text-slate-800">
                                <x-sales.currency :amount="$sale->getRawOriginal('total_cooperative_amount') ?? $sale->total_cooperative_amount" />
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap text-teal-700">
                                <x-sales.currency :amount="$sale->getRawOriginal('total_fee_amount') ?? $sale->total_fee_amount" />
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Mobile / Tablet Item Cards -->
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($sale->items as $item)
                    <div class="p-4 space-y-3 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm break-words">{{ $item->item_name_snapshot }}</p>
                                <div class="flex flex-wrap items-center gap-2 mt-1">
                                    @if($item->item_code_snapshot)
                                        <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">{{ $item->item_code_snapshot }}</span>
                                    @endif
                                    <span class="text-slate-600 font-semibold">
                                        {{ number_format($item->quantity, 0, ',', '.') }} {{ $item->unit_name_snapshot }}
                                    </span>
                                </div>
                            </div>
                            @if($item->item_type === 'service')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 shrink-0">
                                    Jasa
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
                                    Barang
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div>
                                <span class="text-[11px] text-slate-400 block">Harga BNI / Satuan</span>
                                <x-sales.currency :amount="$item->getRawOriginal('selling_price') ?? $item->selling_price" class="font-semibold text-slate-800" />
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-slate-400 block">Subtotal Penagihan</span>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_selling_price') ?? $item->subtotal_selling_price" class="font-bold text-slate-900" />
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 block">Harga Koperasi</span>
                                <x-sales.currency :amount="$item->getRawOriginal('cooperative_price') ?? $item->cooperative_price" class="text-slate-700" />
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-slate-400 block">Subtotal Koperasi</span>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_cooperative_price') ?? $item->subtotal_cooperative_price" class="font-medium text-slate-800" />
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 block">Fee KOP / Satuan</span>
                                <x-sales.currency :amount="$item->getRawOriginal('fee_amount') ?? $item->fee_amount" class="text-teal-700 font-medium" />
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-slate-400 block">Subtotal Fee KOP</span>
                                <x-sales.currency :amount="$item->getRawOriginal('subtotal_fee') ?? $item->subtotal_fee" class="font-bold text-teal-700" />
                            </div>
                        </div>

                        @if($item->notes || $item->stockMutation)
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                @if($item->notes)
                                    <span class="break-words">Catatan: {{ $item->notes }}</span>
                                @endif
                                @if($item->stockMutation)
                                    <a href="{{ route('inventory.history.show', $item->stockMutation) }}" class="font-semibold text-teal-700 hover:underline">
                                        Lihat Mutasi #{{ $item->stockMutation->id }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="p-4 bg-slate-50/90 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-500">Total Penagihan BNI</span>
                        <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" class="font-bold text-slate-900 text-sm" />
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="font-medium text-slate-500">Total Harga Koperasi</span>
                        <x-sales.currency :amount="$sale->getRawOriginal('total_cooperative_amount') ?? $sale->total_cooperative_amount" class="font-semibold text-slate-800" />
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="font-medium text-slate-500">Total Fee KOP</span>
                        <x-sales.currency :amount="$sale->getRawOriginal('total_fee_amount') ?? $sale->total_fee_amount" class="font-bold text-teal-700" />
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Lifecycle Action Section & Modals -->
    @if($sale->status === 'draft')
        <!-- Dedicated Draft Lifecycle Panel -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-slate-900">Aksi Siklus Hidup Draft Bon</h3>
                <p class="text-xs text-slate-500">
                    Anda dapat membukukan draft ini ke status <span class="font-semibold text-emerald-700">Posted</span> setelah seluruh rincian lengkap, atau menghapus draft beserta itemnya secara permanen.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    data-open-modal="deleteDraftModal"
                    class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition"
                >
                    Hapus Draft
                </button>
                <button
                    type="button"
                    data-open-modal="postSaleModal"
                    class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/25 transition"
                >
                    Posting Bon
                </button>
            </div>
        </div>

        <!-- Modal Konfirmasi Posting Bon -->
        <div
            id="postSaleModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="postModalTitle"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs {{ $openPostModalOnLoad ? '' : 'hidden' }}"
        >
            <div class="bg-white w-full max-w-2xl rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h3 id="postModalTitle" class="text-base font-bold text-slate-900">Konfirmasi Pembukuan (Posting) Draft #{{ $sale->id }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Nomor Bon resmi dan pemotongan stok fisik barang diproses atomik di server.</p>
                    </div>
                    <button type="button" data-close-modal class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition" aria-label="Tutup modal posting">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form id="postSaleForm" method="POST" action="{{ route('sales.post', $sale->id) }}" class="overflow-y-auto p-5 sm:p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="_action_modal" value="post">
                    <input type="hidden" name="branch_id" value="{{ $sale->branch_id }}">
                    <input type="hidden" name="work_unit_id" value="{{ $sale->work_unit_id }}">
                    <input type="hidden" name="pic_name" value="{{ $sale->pic_name }}">
                    <input type="hidden" name="transaction_date" value="{{ $sale->transaction_date?->format('Y-m-d') }}">

                    @if($openPostModalOnLoad && ($errors->any() || session('error')))
                        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800 space-y-1">
                            @if(session('error'))
                                <p class="font-semibold">{{ session('error') }}</p>
                            @endif
                            @foreach($errors->all() as $err)
                                <p>{{ $err }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if($draftMissingPrereqs !== [])
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-950 space-y-1.5">
                            <p class="font-bold">Prasyarat Posting Belum Lengkap:</p>
                            <ul class="list-disc list-inside text-amber-800 space-y-0.5">
                                @foreach($draftMissingPrereqs as $prereq)
                                    <li>{{ $prereq }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('sales.edit', $sale->id) }}" class="inline-flex items-center font-semibold text-teal-700 hover:underline pt-1">
                                Lengkapi data melalui Edit Draft &rarr;
                            </a>
                        </div>
                    @endif

                    <!-- Ringkasan Bon Sebelum Posting -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-3 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <span class="text-slate-400 block">Cabang BNI:</span>
                                <span class="font-semibold text-slate-900">{{ $sale->branch?->name ?? 'Belum dipilih' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Unit Kerja BNI:</span>
                                <span class="font-semibold text-slate-900">{{ $sale->workUnit?->name ?? 'Belum dipilih' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">PIC / Pemohon:</span>
                                <span class="font-semibold text-slate-900">{{ $sale->pic_name ?: 'Belum diisi' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Tanggal Transaksi:</span>
                                <span class="font-semibold text-slate-900">{{ $sale->transaction_date ? $sale->transaction_date->translatedFormat('d F Y') : '—' }}</span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200/80 space-y-1.5">
                            <span class="text-slate-500 font-semibold block">Ringkasan Item ({{ $sale->items->count() }} baris):</span>
                            @if($sale->items->isEmpty())
                                <p class="text-rose-600 italic">Belum ada item barang atau jasa.</p>
                            @else
                                <ul class="divide-y divide-slate-200/70">
                                    @foreach($sale->items as $item)
                                        <li class="py-1.5 flex items-center justify-between gap-2">
                                            <span class="text-slate-800 break-words">
                                                {{ $item->item_name_snapshot }}
                                                <span class="text-slate-500">({{ number_format($item->quantity, 0, ',', '.') }} {{ $item->unit_name_snapshot }} &middot; {{ $item->item_type === 'service' ? 'Jasa' : 'Barang' }})</span>
                                            </span>
                                            <x-sales.currency :amount="$item->getRawOriginal('subtotal_selling_price') ?? $item->subtotal_selling_price" class="font-semibold text-slate-900 shrink-0" />
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="pt-2 border-t border-slate-200/80 flex items-center justify-between font-bold text-slate-900">
                                    <span>Total Penagihan BNI (Server)</span>
                                    <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" />
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Dampak Stok & Status -->
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900">
                        <span class="font-bold block">Konsekuensi Pembukuan:</span>
                        <p class="mt-0.5 leading-relaxed">
                            Posting akan memproses pengeluaran stok fisik pada ledger persediaan untuk seluruh item bertipe <strong>Barang</strong>, mengunci snapshot harga/nama item, menerbitkan nomor Bon resmi, dan mengunci Bon menjadi status <strong>POSTED</strong>.
                        </p>
                    </div>

                    <!-- Input Eksplisit transaction_at WIB -->
                    <div>
                        <label for="post_transaction_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Waktu Kejadian Transaksi WIB (Asia/Jakarta) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="post_transaction_at"
                            type="datetime-local"
                            name="transaction_at"
                            value="{{ old('transaction_at', $sale->transaction_at?->format('Y-m-d\TH:i') ?? '') }}"
                            data-modal-autofocus
                            required
                            class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition {{ $errors->has('transaction_at') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                        >
                        <p class="text-[11px] text-slate-500 mt-1">
                            Isi tanggal dan jam kejadian secara eksplisit dalam waktu operasional WIB (harus bertanggal sama dengan <span class="font-mono font-semibold">{{ $sale->transaction_date?->format('Y-m-d') }}</span>; tidak diisi otomatis).
                        </p>
                        <p id="postClientError" class="hidden text-xs text-rose-600 font-medium mt-1"></p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" data-close-modal class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button
                            id="btnConfirmPost"
                            type="submit"
                            class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/25 transition"
                        >
                            Ya, Posting Bon Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Draft Bon -->
        <div
            id="deleteDraftModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="deleteDraftModalTitle"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs hidden"
        >
            <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
                <div class="p-5 sm:p-6 space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="deleteDraftModalTitle" class="text-base font-bold text-slate-900">Hapus Permanen Draft Bon #{{ $sale->id }}?</h3>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Draft Bon beserta seluruh <strong>{{ $sale->items->count() }} item</strong> rincian di dalamnya akan dihapus permanen dari database dan tidak dapat dikembalikan.
                            </p>
                        </div>
                    </div>

                    <form id="deleteDraftForm" method="POST" action="{{ route('sales.destroy', $sale->id) }}" class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2 border-t border-slate-100">
                        @csrf
                        @method('DELETE')
                        <button type="button" data-close-modal data-modal-autofocus class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button
                            id="btnConfirmDeleteDraft"
                            type="submit"
                            class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/25 transition"
                        >
                            Ya, Hapus Draft Permanen
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @elseif($sale->status === 'posted')
        <!-- Dedicated Posted Cancellation Guard Panel -->
        <div class="rounded-2xl bg-white border border-rose-200/80 shadow-xs p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-slate-900">Pembatalan Penuh Transaksi Bon</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pembatalan berlaku menyeluruh untuk <strong>seluruh transaksi Bon {{ $sale->sale_number }}</strong> (tidak tersedia pembatalan sebagian item) dan hanya dapat dilakukan apabila seluruh item masih berstatus <span class="font-semibold text-amber-800">unbilled</span>.
                </p>
            </div>
            <button
                type="button"
                data-open-modal="cancelSaleModal"
                class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/25 transition shrink-0"
            >
                Batalkan Bon
            </button>
        </div>

        <!-- Modal Konfirmasi Pembatalan Bon -->
        <div
            id="cancelSaleModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cancelModalTitle"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs {{ $openCancelModalOnLoad ? '' : 'hidden' }}"
        >
            <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 bg-rose-50/70 border-b border-rose-100 flex items-center justify-between gap-3">
                    <div>
                        <h3 id="cancelModalTitle" class="text-base font-bold text-rose-950">Batalkan Transaksi Bon {{ $sale->sale_number }}</h3>
                        <p class="text-xs text-rose-800 mt-0.5">Pembatalan penuh beserta contra-entry reversal stok fisik atomik.</p>
                    </div>
                    <button type="button" data-close-modal class="p-2 rounded-xl text-rose-400 hover:text-rose-700 hover:bg-rose-100 transition" aria-label="Tutup modal pembatalan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    id="cancelSaleForm"
                    method="POST"
                    action="{{ route('sales.cancel', $sale->id) }}"
                    data-sale-number="{{ $sale->sale_number }}"
                    class="overflow-y-auto p-5 sm:p-6 space-y-4"
                >
                    @csrf
                    <input type="hidden" name="_action_modal" value="cancel">

                    @if($openCancelModalOnLoad && ($errors->any() || session('error')))
                        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800 space-y-1">
                            @if(session('error'))
                                <p class="font-semibold">{{ session('error') }}</p>
                            @endif
                            @foreach($errors->all() as $err)
                                <p>{{ $err }}</p>
                            @endforeach
                        </div>
                    @endif

                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-950 space-y-1.5">
                        <p class="font-bold">Aturan Pembatalan Bon:</p>
                        <ul class="list-disc list-inside text-amber-900 space-y-0.5">
                            <li>Pembatalan berlaku untuk <strong>seluruh transaksi Bon</strong>, tidak dapat membatalkan sebagian item saja.</li>
                            <li>Pembatalan hanya berhasil apabila <strong>seluruh item masih berstatus unbilled</strong> (belum masuk penagihan).</li>
                            <li>Seluruh item barang fisik akan dibalik mutasi stoknya melalui contra-entry reversal dan data transaksi asli tetap dipertahankan untuk audit trail.</li>
                        </ul>
                    </div>

                    @if($sale->billing_status !== 'unbilled')
                        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800 font-medium">
                            Status penagihan transaksi ini tercatat <strong>{{ $sale->billing_status ?? 'null' }}</strong>. Sistem akan menolak pembatalan kecuali seluruh item berstatus <span class="font-mono">unbilled</span>.
                        </div>
                    @endif

                    <div>
                        <label for="cancellation_reason" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Alasan Pembatalan <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="cancellation_reason"
                            name="cancellation_reason"
                            rows="3"
                            maxlength="1000"
                            required
                            data-modal-autofocus
                            placeholder="Jelaskan alasan pembatalan resmi transaksi Bon ini..."
                            class="w-full px-3.5 py-2.5 rounded-xl border text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition {{ $errors->has('cancellation_reason') ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }}"
                        >{{ old('cancellation_reason') }}</textarea>
                        <p id="cancelClientError" class="hidden text-xs text-rose-600 font-medium mt-1"></p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" data-close-modal class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Kembali
                        </button>
                        <button
                            id="btnConfirmCancel"
                            type="submit"
                            class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/25 transition"
                        >
                            Ya, Batalkan Seluruh Bon
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
