@extends('layouts.app')

@section('title', 'Detail Invoice')

@section('content')
@php
    $pageTitle = $invoice->invoice_number ?? ('Draft Invoice #' . $invoice->id);
    $branchLabel = $invoice->branch_name_snapshot ?? $invoice->branch?->name ?? '—';
    $branchCodeLabel = $invoice->branch_code_snapshot ? " ({$invoice->branch_code_snapshot})" : '';
@endphp

<div id="billing-show-page" class="max-w-6xl mx-auto space-y-6">
    <x-ui.page-header
        :title="$pageTitle"
        :description="'Cabang ' . $branchLabel . $branchCodeLabel . ' · Tanggal ' . ($invoice->invoice_date?->format('d/m/Y') ?? '—')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penagihan'],
            ['label' => 'Daftar Invoice', 'url' => route('billing.invoices.index')],
            ['label' => $pageTitle],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('billing.invoices.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Daftar Invoice
            </a>
            <a href="{{ route('billing.invoices.preview', $invoice->id) }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-800 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                HTML Preview Internal
            </a>

            @if($invoice->status === 'draft')
                <a href="{{ route('billing.invoices.edit', $invoice->id) }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-800 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                    Edit Draft &amp; Bon
                </a>
                <button type="button" data-open-billing-modal="deleteDraftModal" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition cursor-pointer">
                    Hapus Draft
                </button>
                <button type="button" data-open-billing-modal="issueInvoiceModal" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/25 transition cursor-pointer">
                    Terbitkan Invoice
                </button>
            @elseif($invoice->status === 'issued')
                <a href="{{ route('billing.invoices.pdf', $invoice->id) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 shadow-xs transition">
                    Cetak PDF Nota Tagihan
                </a>
                <a href="{{ route('billing.invoices.pdf', [$invoice->id, 'download' => 1]) }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                    Unduh PDF
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Status Strip -->
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-slate-500">Status Invoice:</span>
        <x-billing.status-badge type="status" :value="$invoice->status" />
        @if($invoice->payment_status)
            <span class="text-slate-300">|</span>
            <span class="text-xs font-medium text-slate-500">Status Pembayaran:</span>
            <x-billing.status-badge type="payment" :value="$invoice->payment_status" />
        @endif
        @if($invoice->document_year)
            <span class="text-slate-300">|</span>
            <span class="text-xs font-medium text-slate-500">Tahun Dokumen: <strong class="text-slate-800">{{ $invoice->document_year }}</strong></span>
        @endif
    </div>

    @if($errors->any())
        <x-ui.alert type="error" title="Proses tidak dapat dilanjutkan:">
            <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if($invoice->status === 'draft')
        <x-ui.alert type="warning" title="Status Draft — Nomor Dokumen Belum Diterbitkan">
            <p class="text-xs leading-relaxed mt-0.5">
                Draft invoice belum mereservasi nomor dokumen resmi TBD-07 dan belum mengklaim item Bon sumber. Anda masih dapat memperbarui metadata, menambah/mengeluarkan Bon utuh, atau menghapus draft tanpa mengubah Bon sumber.
            </p>
        </x-ui.alert>
    @elseif($invoice->status === 'issued')
        <x-ui.alert type="success" :title="'Invoice Resmi Telah Diterbitkan (' . $invoice->invoice_number . ')'">
            <p class="text-xs leading-relaxed mt-0.5">
                Nomor dokumen resmi tahun {{ $invoice->document_year ?? '—' }} bersifat permanen, seluruh Bon terkait telah diklaim untuk mencegah penagihan ganda, dan snapshot tagihan tidak dapat diedit seperti draft biasa. Modul pelunasan pembayaran belum diaktifkan pada tahap ini.
            </p>
        </x-ui.alert>
    @elseif($invoice->status === 'cancelled')
        <x-ui.alert type="error" title="Invoice Dibatalkan">
            <div class="text-xs space-y-1.5 mt-0.5">
                <p>
                    Dibatalkan pada {{ $invoice->cancelled_at?->format('d/m/Y H:i') ?? '—' }}
                    @if($invoice->canceller)
                        oleh <span class="font-semibold">{{ $invoice->canceller->name }}</span>
                    @endif
                    .
                </p>
                @if($invoice->cancellation_reason)
                    <div class="p-2.5 rounded-xl bg-white/80 border border-rose-200 text-rose-900">
                        <span class="font-semibold block text-[11px] uppercase tracking-wider text-rose-700">Alasan Pembatalan:</span>
                        <p class="mt-0.5">{{ $invoice->cancellation_reason }}</p>
                    </div>
                @endif
            </div>
        </x-ui.alert>
    @endif

    <!-- Identitas Invoice & Total -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-ui.card title="Informasi Tagihan">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Nomor Invoice</dt>
                        <dd class="font-mono font-semibold text-slate-900 mt-0.5">{{ $invoice->invoice_number ?? 'Belum Diterbitkan (Draft)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tahun Dokumen (TBD-07)</dt>
                        <dd class="font-semibold text-slate-900 mt-0.5">{{ $invoice->document_year ?? 'Belum ditetapkan (Draft)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Cabang BNI</dt>
                        <dd class="font-medium text-slate-900 mt-0.5">
                            {{ $invoice->branch_name_snapshot ?? $invoice->branch?->name ?? '—' }}
                            @if($invoice->branch_code_snapshot) ({{ $invoice->branch_code_snapshot }}) @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tanggal Invoice</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $invoice->invoice_date?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Periode Tagihan</dt>
                        <dd class="text-slate-800 mt-0.5">
                            @if($invoice->period_start || $invoice->period_end)
                                {{ $invoice->period_start?->format('d/m/Y') ?? '—' }} s/d {{ $invoice->period_end?->format('d/m/Y') ?? '—' }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Status Penagihan</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-1.5">
                            <x-billing.status-badge type="status" :value="$invoice->status" />
                            @if($invoice->payment_status)
                                <x-billing.status-badge type="payment" :value="$invoice->payment_status" />
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Perihal</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $invoice->subject ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Catatan</dt>
                        <dd class="text-slate-700 mt-0.5 whitespace-pre-line">{{ $invoice->notes ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Dibuat Oleh</dt>
                        <dd class="text-slate-800 mt-0.5">{{ $invoice->creator?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Diterbitkan Oleh / Waktu</dt>
                        <dd class="text-slate-800 mt-0.5">
                            @if($invoice->issued_at)
                                {{ $invoice->issuer?->name ?? '—' }} ({{ $invoice->issued_at->format('d/m/Y H:i') }})
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>

        <x-ui.card title="Ringkasan Nilai">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Jumlah Bon</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $groupedBons->count() }} Bon</dd>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Total Tagihan (BNI)</dt>
                    <dd class="font-bold text-slate-900 tabular-nums"><x-billing.currency :value="$invoice->total_selling_amount" /></dd>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Total Harga Koperasi</dt>
                    <dd class="font-semibold text-slate-800 tabular-nums"><x-billing.currency :value="$invoice->total_cooperative_amount" /></dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-slate-500">Total Fee KOP</dt>
                    <dd class="font-semibold text-teal-700 tabular-nums"><x-billing.currency :value="$invoice->total_fee_amount" /></dd>
                </div>
            </dl>
            <p class="text-[11px] text-slate-500 leading-relaxed mt-3 pt-3 border-t border-slate-100">
                Nilai berasal langsung dari snapshot item tagihan. Tanda <strong class="text-slate-700">&mdash;</strong> menandakan nilai sumber bernilai NULL (tidak diubah menjadi Rp 0,00).
            </p>
        </x-ui.card>
    </div>

    <!-- Rincian Bon dan Item -->
    <x-ui.card
        title="Daftar Bon & Rincian Item"
        description="Pengelompokan per Bon utuh beserta rincian snapshot item barang/jasa."
        padding="p-0"
    >
        <x-slot:headerActions>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                {{ $groupedBons->count() }} Bon &middot; {{ $invoice->items->count() }} item
            </span>
        </x-slot:headerActions>

        @if($groupedBons->isEmpty())
            <x-ui.empty-state
                type="empty"
                title="Belum ada Bon di dalam invoice ini"
                description="Tambahkan minimal satu Bon utuh dari cabang penerima sebelum menerbitkan invoice."
                :action-url="$invoice->status === 'draft' ? route('billing.invoices.edit', $invoice->id) : null"
                :action-label="$invoice->status === 'draft' ? 'Tambahkan Bon di Edit Draft' : null"
            />
        @else
            <div class="divide-y divide-slate-200">
                @foreach($groupedBons as $saleId => $bonItems)
                    @php
                        $first = $bonItems->first();
                        $bonNumber = $first?->sale_number_snapshot ?? $first?->sale?->sale_number ?? ('Bon #' . $saleId);
                        $bonDate = $first?->transaction_date_snapshot?->format('d/m/Y') ?? ($first?->sale?->transaction_date?->format('d/m/Y') ?? '—');
                        $unitName = $first?->workUnit?->name ?? $first?->work_unit_name_snapshot ?? '—';
                    @endphp
                    <div class="p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($first?->sale)
                                    <a href="{{ route('sales.show', $first->sale->id) }}" class="font-mono font-bold text-slate-900 hover:text-teal-700 transition">
                                        {{ $bonNumber }}
                                    </a>
                                @else
                                    <span class="font-mono font-bold text-slate-900">{{ $bonNumber }}</span>
                                @endif
                                <span class="text-xs text-slate-500">&middot; {{ $bonDate }}</span>
                                <span class="text-xs text-slate-600">&middot; Unit Kerja: {{ $unitName }}</span>
                            </div>
                            <span class="text-xs text-slate-500">{{ $bonItems->count() }} item</span>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">Item</th>
                                        <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga BNI</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga Koperasi</th>
                                        <th class="px-3 py-2 text-right font-semibold">Subtotal BNI</th>
                                        <th class="px-3 py-2 text-right font-semibold">Subtotal Koperasi</th>
                                        <th class="px-3 py-2 text-right font-semibold">Fee KOP</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($bonItems as $item)
                                        <tr>
                                            <td class="px-3 py-2 text-slate-800">{{ $item->item_name_snapshot }}</td>
                                            <td class="px-3 py-2 text-right text-slate-700 tabular-nums">
                                                {{ number_format((int) $item->quantity, 0, ',', '.') }}
                                                {{ $item->unit_name_snapshot }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-slate-700 tabular-nums">
                                                <x-billing.currency :value="$item->selling_price" />
                                            </td>
                                            <td class="px-3 py-2 text-right text-slate-600 tabular-nums">
                                                <x-billing.currency :value="$item->cooperative_price" />
                                            </td>
                                            <td class="px-3 py-2 text-right font-semibold text-slate-900 tabular-nums">
                                                <x-billing.currency :value="$item->subtotal_selling_price" />
                                            </td>
                                            <td class="px-3 py-2 text-right text-slate-700 tabular-nums">
                                                <x-billing.currency :value="$item->subtotal_cooperative_price" />
                                            </td>
                                            <td class="px-3 py-2 text-right text-teal-700 tabular-nums">
                                                <x-billing.currency :value="$item->subtotal_fee" />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</div>

@if($invoice->status === 'draft')
    @php
        $prefix = $officialPrefix ?? 'TLA/KSC/';
        $oldSeq = old('sequence_number');
        $previewSeq = is_string($oldSeq) && preg_match('/^\d{1,3}$/', $oldSeq) === 1 ? $oldSeq : '___';
        $modalHiddenClass = $errors->has('sequence_number') ? '' : 'hidden ';
    @endphp
    <!-- Modal Terbitkan Invoice (Input Nomor Dokumen Manual 3 Digit Tahun Dokumen) -->
    <div id="issueInvoiceModal" role="dialog" aria-modal="true" aria-labelledby="issueModalTitle" class="{{ $modalHiddenClass }}fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-white w-full max-w-lg rounded-2xl border border-slate-200 p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="issueModalTitle" class="text-base font-bold text-slate-900">Konfirmasi Penerbitan Invoice</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Penerbitan bersifat final dan akan mengunci transaksi secara atomik.
                    </p>
                </div>
                <button type="button" data-close-billing-modal="issueInvoiceModal" aria-label="Tutup modal penerbitan" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-950 space-y-1">
                <p class="font-bold">Konsekuensi Penerbitan Invoice:</p>
                <ul class="list-disc list-inside text-amber-900 space-y-0.5">
                    <li>Status invoice berubah permanen menjadi <strong>Issued</strong>.</li>
                    <li>Seluruh Bon terkait diklaim aktif agar tidak terjadi penagihan ganda.</li>
                    <li>Nomor dokumen <span class="font-mono font-semibold">{{ $prefix }}XXX</span> tahun {{ $documentYear ?? '—' }} bersifat permanen.</li>
                    <li>Draft tidak lagi dapat diedit seperti sebelumnya.</li>
                </ul>
            </div>

            <form id="issue-invoice-form" method="POST" action="{{ route('billing.invoices.issue', $invoice->id) }}" data-billing-submit-form class="space-y-4">
                @csrf

                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Cabang &amp; Total Tagihan</span>
                        <span class="font-bold text-slate-900">
                            {{ $branchLabel }} &middot; <x-billing.currency :value="$invoice->total_selling_amount" />
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Tahun Penomoran (Tanggal Invoice)</span>
                        <span class="font-bold text-slate-900">{{ $documentYear ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Pratinjau Nomor Dokumen Lengkap</span>
                        <span id="issue-number-preview" class="font-mono font-bold text-teal-700">{{ $prefix . $previewSeq }}</span>
                    </div>
                </div>

                <div>
                    <label for="issue_sequence_number" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Nomor Dokumen Resmi (3 Digit) <span class="text-rose-600">*</span>
                    </label>
                    <div class="flex rounded-xl border {{ $errors->has('sequence_number') ? 'border-rose-300' : 'border-slate-300' }} focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:border-teal-500 overflow-hidden bg-white">
                        <span class="inline-flex items-center px-3.5 py-2.5 bg-slate-100 border-r border-slate-300 font-mono text-sm font-bold text-slate-700 select-none">
                            {{ $prefix }}
                        </span>
                        <input
                            id="issue_sequence_number"
                            type="text"
                            name="sequence_number"
                            value="{{ old('sequence_number') }}"
                            inputmode="numeric"
                            maxlength="3"
                            pattern="[0-9]{3}"
                            required
                            autocomplete="off"
                            placeholder="001"
                            data-prefix="{{ $prefix }}"
                            class="flex-1 min-w-0 px-3.5 py-2.5 font-mono text-sm font-semibold text-slate-900 focus:outline-none"
                        >
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                        Masukkan tiga digit nomor dokumen sesuai pencatatan administrasi koperasi. Nomor boleh melompat dan tidak harus berurutan, tetapi tidak boleh digunakan kembali pada tahun yang sama untuk Nota Tagihan maupun Surat Pengantar.
                    </p>
                    <p id="issue-sequence-client-error" class="hidden text-xs font-medium text-rose-600 mt-1.5"></p>
                    @error('sequence_number')
                        <div class="mt-2 rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[11px] text-slate-600">
                    @if(empty($usedNumbersThisYear))
                        Belum ada nomor terdaftar pada tahun {{ $documentYear ?? 'ini' }}. Anda dapat mengisi nomor 3 digit mulai dari <span class="font-mono font-semibold text-slate-800">001</span>.
                    @else
                        <span class="font-semibold text-slate-700">Nomor terpakai tahun {{ $documentYear }} (Nota &amp; Surat):</span>
                        <span class="font-mono text-slate-800">
                            {{ collect($usedNumbersThisYear)->pluck('code')->implode(', ') }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" data-close-billing-modal="issueInvoiceModal" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" data-loading-text="Menerbitkan..." class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 transition cursor-pointer">
                        Ya, Terbitkan Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Draft -->
    <div id="deleteDraftModal" role="dialog" aria-modal="true" aria-labelledby="deleteInvoiceModalTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 p-6 space-y-4 shadow-xl">
            <div>
                <h3 id="deleteInvoiceModalTitle" class="text-base font-bold text-slate-900">Hapus Draft Invoice #{{ $invoice->id }}?</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Draft invoice ini akan dihapus secara permanen. Bon dan item sumber tidak akan ikut terhapus, status penagihan Bon tetap <span class="font-semibold">unbilled</span>, dan tidak ada nomor dokumen yang direservasi.
                </p>
            </div>
            <form method="POST" action="{{ route('billing.invoices.destroy', $invoice->id) }}" data-billing-submit-form class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2 border-t border-slate-100">
                @csrf
                @method('DELETE')
                <button type="button" data-close-billing-modal="deleteDraftModal" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" data-loading-text="Menghapus..." class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 cursor-pointer">
                    Ya, Hapus Draft
                </button>
            </form>
        </div>
    </div>
@endif
@endsection

