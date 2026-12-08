@extends('layouts.app')

@section('title', 'Edit Draft Invoice')

@section('content')
<div id="billing-edit-page" class="max-w-6xl mx-auto space-y-6">
    <x-ui.page-header
        :title="'Edit Draft Invoice #' . $invoice->id"
        description="Kelola metadata draft dan komposisi Bon secara utuh. Nilai rincian berasal langsung dari snapshot item di backend."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penagihan'],
            ['label' => 'Daftar Invoice', 'url' => route('billing.invoices.index')],
            ['label' => 'Draft #' . $invoice->id, 'url' => route('billing.invoices.show', $invoice->id)],
            ['label' => 'Edit Draft'],
        ]"
        badge="Draft Only"
    >
        <x-slot:actions>
            <a href="{{ route('billing.invoices.show', $invoice->id) }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                Lihat Detail Invoice
            </a>
            <a href="{{ route('billing.invoices.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Daftar Invoice
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-slate-500">Status Saat Ini:</span>
        <x-billing.status-badge type="status" :value="$invoice->status" />
    </div>

    <x-ui.alert type="info" title="Draft Belum Diterbitkan &amp; Belum Mereservasi Nomor">
        <p class="text-xs leading-relaxed mt-0.5">
            Selama berstatus Draft, Anda dapat mengganti metadata atau menambah/mengeluarkan Bon secara utuh (Whole-Bon Billing). Penomoran TBD-07 hanya didaftarkan saat invoice diterbitkan.
        </p>
    </x-ui.alert>

    @if($errors->any())
        <x-ui.alert type="error" title="Periksa kembali data draft:">
            <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Metadata Header -->
        <div class="lg:col-span-2">
            <x-ui.card title="Metadata Header Draft">
                <form method="POST" action="{{ route('billing.invoices.update', $invoice->id) }}" data-billing-submit-form class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="branch_id" class="block text-xs font-semibold text-slate-700 mb-1">
                                Cabang BNI Penerima
                            </label>
                            @if($attachedBons->isEmpty())
                                <select id="branch_id" name="branch_id" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected((int) old('branch_id', $invoice->branch_id) === (int) $branch->id)>
                                            {{ $branch->name }} @if($branch->code) ({{ $branch->code }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <div class="w-full min-h-[42px] px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-700">
                                    {{ $invoice->branch_name_snapshot ?? $invoice->branch?->name ?? '—' }}
                                    @if($invoice->branch_code_snapshot)
                                        <span class="text-xs text-slate-500">({{ $invoice->branch_code_snapshot }})</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Cabang tidak dapat diubah saat draft masih memiliki Bon terlampir.</p>
                            @endif
                        </div>

                        <div>
                            <label for="invoice_date" class="block text-xs font-semibold text-slate-700 mb-1">
                                Tanggal Invoice <span class="text-rose-600">*</span>
                            </label>
                            <input id="invoice_date" type="date" name="invoice_date" required value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        </div>

                        <div>
                            <label for="period_start" class="block text-xs font-semibold text-slate-700 mb-1">Periode Awal</label>
                            <input id="period_start" type="date" name="period_start" value="{{ old('period_start', $invoice->period_start?->format('Y-m-d')) }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        </div>

                        <div>
                            <label for="period_end" class="block text-xs font-semibold text-slate-700 mb-1">Periode Akhir</label>
                            <input id="period_end" type="date" name="period_end" value="{{ old('period_end', $invoice->period_end?->format('Y-m-d')) }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="subject" class="block text-xs font-semibold text-slate-700 mb-1">Perihal / Subjek Tagihan</label>
                            <input id="subject" type="text" name="subject" maxlength="200" value="{{ old('subject', $invoice->subject) }}" placeholder="Contoh: Tagihan ATK &amp; Konsumsi" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                            <textarea id="notes" name="notes" rows="2" maxlength="2000" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">{{ old('notes', $invoice->notes) }}</textarea>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end border-t border-slate-100">
                        <button type="submit" data-loading-text="Menyimpan..." class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 transition cursor-pointer">
                            Simpan Metadata Draft
                        </button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <!-- Ringkasan Nilai Draft (Backend Truth) -->
        <x-ui.card title="Total Draft (Backend)">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Jumlah Bon Utuh</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $attachedBons->count() }} Bon</dd>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Total Tagihan BNI</dt>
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
                Kolom bertanda <span class="font-semibold text-slate-700">&mdash;</span> menandakan nilai sumber bernilai NULL (tidak diubah menjadi Rp 0,00).
            </p>
        </x-ui.card>
    </div>

    <!-- Daftar Bon Utuh yang Sudah Terlampir -->
    <x-ui.card
        title="Bon Terlampir pada Draft"
        description="Penghapusan dilakukan per Bon utuh untuk menjaga konsistensi Whole-Bon Billing tanpa menghapus transaksi Bon sumber."
        padding="p-0"
    >
        @if($attachedBons->isEmpty())
            <x-ui.empty-state
                type="empty"
                title="Belum ada Bon terlampir pada draft ini"
                description="Gunakan daftar kandidat Bon di bawah untuk melampirkan Bon utuh dari cabang penerima."
            />
        @else
            <div class="divide-y divide-slate-200">
                @foreach($attachedBons as $saleId => $bonItems)
                    @php
                        $firstItem = $bonItems->first();
                        $bonNumber = $firstItem?->sale_number_snapshot ?? $firstItem?->sale?->sale_number ?? ('Bon #' . $saleId);
                        $bonDate = $firstItem?->transaction_date_snapshot?->format('d/m/Y') ?? ($firstItem?->sale?->transaction_date?->format('d/m/Y') ?? '—');
                        $workUnitName = $firstItem?->workUnit?->name ?? $firstItem?->work_unit_name_snapshot ?? '—';
                    @endphp
                    <div class="p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-sm text-slate-900">{{ $bonNumber }}</span>
                                    <span class="text-xs text-slate-500">&middot; {{ $bonDate }}</span>
                                    <span class="text-xs text-slate-600">&middot; Unit: {{ $workUnitName }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $bonItems->count() }} baris item snapshot</p>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('billing.invoices.sales.destroy', [$invoice->id, $saleId]) }}"
                                data-billing-detach-bon
                                data-bon-label="{{ $bonNumber }}"
                                data-billing-submit-form
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" data-loading-text="Mengeluarkan..." class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition cursor-pointer">
                                    Hapus Bon Utuh
                                </button>
                            </form>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">Item</th>
                                        <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga Jual</th>
                                        <th class="px-3 py-2 text-right font-semibold">Harga Koperasi</th>
                                        <th class="px-3 py-2 text-right font-semibold">Subtotal Tagihan</th>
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

    <!-- Tambah Kandidat Bon Utuh dari Cabang Sama -->
    <x-ui.card
        :title="'Tambahkan Bon Utuh (' . ($invoice->branch_name_snapshot ?? $invoice->branch?->name ?? 'Cabang Draft') . ')'"
        description="Hanya menampilkan Bon posted bertipe Bon dan berstatus unbilled dari cabang yang sama."
    >
        @if($availableCandidates->isEmpty())
            <x-ui.empty-state
                type="empty"
                title="Tidak ada kandidat Bon tambahan pada cabang ini"
                description="Seluruh Bon posted pada cabang ini sudah terlampir atau sudah masuk ke invoice terbit."
            />
        @else
            <form method="POST" action="{{ route('billing.invoices.sales.store', $invoice->id) }}" data-billing-submit-form class="space-y-4">
                @csrf
                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                    @foreach($availableCandidates as $sale)
                        <label class="flex items-start justify-between gap-4 p-3 rounded-xl border border-slate-200 hover:border-teal-300 cursor-pointer transition">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" name="sale_ids[]" value="{{ $sale->id }}" class="mt-1 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                <div class="text-sm">
                                    <div class="font-semibold text-slate-900 font-mono">{{ $sale->sale_number }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $sale->transaction_date?->format('d/m/Y') }}
                                        &middot; Unit: {{ $sale->workUnit?->name ?? '—' }}
                                        &middot; {{ $sale->items->count() }} item
                                    </div>
                                </div>
                            </div>
                            <div class="text-sm font-semibold text-slate-900 tabular-nums shrink-0">
                                <x-billing.currency :value="$sale->total_selling_amount" />
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit" data-loading-text="Menambahkan..." class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 transition cursor-pointer">
                        Tambahkan Bon Utuh Terpilih
                    </button>
                </div>
            </form>
        @endif
    </x-ui.card>
</div>
@endsection

