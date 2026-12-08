@extends('layouts.app')

@section('title', 'Pratinjau Nota Tagihan')

@section('content')
<div class="max-w-5xl mx-auto space-y-4">
    <!-- Toolbar Non-Print -->
    <div class="print:hidden space-y-3">
        <x-ui.page-header
            title="HTML Preview Internal"
            description="Pratinjau dokumen nota tagihan internal Bendahara berdasarkan snapshot data invoice."
            :breadcrumbs="[
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Penagihan'],
                ['label' => 'Daftar Invoice', 'url' => route('billing.invoices.index')],
                ['label' => $invoice->invoice_number ?? ('Draft #' . $invoice->id), 'url' => route('billing.invoices.show', $invoice->id)],
                ['label' => 'HTML Preview Internal'],
            ]"
        >
            <x-slot:actions>
                <a href="{{ route('billing.invoices.show', $invoice->id) }}" class="inline-flex items-center justify-center min-h-[38px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                    Kembali ke Detail Invoice
                </a>
                @if($invoice->status === 'issued')
                    <a href="{{ route('billing.invoices.pdf', $invoice->id) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center min-h-[38px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                        Buka PDF Nota Tagihan
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="inline-flex items-center justify-center min-h-[38px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition cursor-pointer">
                    Cetak Pratinjau
                </button>
            </x-slot:actions>
        </x-ui.page-header>
    </div>

    <!-- Dokumen Nota -->
    <div class="bg-white p-6 sm:p-10 rounded-2xl border border-slate-300 shadow-xs space-y-6">
        <div class="border-b border-slate-300 pb-4 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-slate-500 font-semibold">Koperasi Pegawai Swadharma BNI Tulungagung</p>
                <h3 class="text-xl font-bold text-slate-900 mt-1">NOTA TAGIHAN PENJUALAN &amp; JASA</h3>
            </div>
            <div class="text-sm sm:text-right space-y-0.5">
                <div class="font-mono font-bold text-slate-900">
                    {{ $invoice->invoice_number ?? ('DRAFT #' . $invoice->id) }}
                </div>
                <div class="text-xs text-slate-500">Status: {{ strtoupper($invoice->status) }}</div>
                <div class="text-xs text-slate-600">Tanggal: {{ $invoice->invoice_date?->format('d/m/Y') ?? '—' }}</div>
            </div>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
                <dt class="text-slate-500 uppercase tracking-wider">Kepada Cabang BNI</dt>
                <dd class="text-sm font-semibold text-slate-900 mt-0.5">
                    {{ $invoice->branch_name_snapshot ?? $invoice->branch?->name ?? '—' }}
                    @if($invoice->branch_code_snapshot) ({{ $invoice->branch_code_snapshot }}) @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-500 uppercase tracking-wider">Periode Tagihan</dt>
                <dd class="text-sm text-slate-800 mt-0.5">
                    @if($invoice->period_start || $invoice->period_end)
                        {{ $invoice->period_start?->format('d/m/Y') ?? '—' }} s/d {{ $invoice->period_end?->format('d/m/Y') ?? '—' }}
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-500 uppercase tracking-wider">Perihal</dt>
                <dd class="text-sm text-slate-800 mt-0.5">{{ $invoice->subject ?? '—' }}</dd>
            </div>
        </dl>

        @if($groupedByUnit->isEmpty())
            <div class="py-8 text-center text-sm text-slate-500 border border-dashed border-slate-200 rounded-xl">
                Belum ada item tagihan di dalam nota ini.
            </div>
        @else
            <div class="space-y-6">
                @foreach($groupedByUnit as $unitName => $items)
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Unit Kerja: {{ $unitName }}
                        </h4>
                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">No.</th>
                                        <th class="px-3 py-2 text-left font-semibold">No. Bon</th>
                                        <th class="px-3 py-2 text-left font-semibold">Tanggal</th>
                                        <th class="px-3 py-2 text-left font-semibold">Uraian Barang / Jasa</th>
                                        <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga Satuan</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga Koperasi</th>
                                        <th class="px-3 py-2 text-right font-semibold">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($items as $index => $item)
                                        <tr>
                                            <td class="px-3 py-2 text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-3 py-2 font-mono text-slate-700">{{ $item->sale_number_snapshot }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $item->transaction_date_snapshot?->format('d/m/Y') ?? '—' }}</td>
                                            <td class="px-3 py-2 text-slate-900">{{ $item->item_name_snapshot }}</td>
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
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Total Akhir (Backend Snapshot) -->
        <div class="border-t border-slate-300 pt-4 flex flex-col sm:flex-row sm:justify-between gap-4 text-sm">
            <div class="text-xs text-slate-500 max-w-md">
                @if($invoice->notes)
                    <span class="font-semibold text-slate-700">Catatan:</span> {{ $invoice->notes }}
                @endif
            </div>
            <dl class="w-full sm:w-80 space-y-2 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-600">Total Tagihan</dt>
                    <dd class="font-bold text-slate-900 tabular-nums"><x-billing.currency :value="$invoice->total_selling_amount" /></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-600">Total Harga Koperasi</dt>
                    <dd class="font-medium text-slate-800 tabular-nums"><x-billing.currency :value="$invoice->total_cooperative_amount" /></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-600">Total Fee / Selisih</dt>
                    <dd class="font-medium text-slate-800 tabular-nums"><x-billing.currency :value="$invoice->total_fee_amount" /></dd>
                </div>
            </dl>
        </div>
    </div>
</div>
@endsection

