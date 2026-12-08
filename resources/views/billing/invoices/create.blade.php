@extends('layouts.app')

@section('title', 'Buat Draft Invoice')

@section('content')
<div id="billing-create-page" data-candidates-url="{{ route('billing.candidates.index') }}" class="max-w-5xl mx-auto space-y-6">
    <x-ui.page-header
        title="Buat Draft Invoice"
        description="Pilih satu cabang penerima dan satu atau beberapa Bon utuh. Nilai final tetap dihitung dan diverifikasi oleh server."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penagihan'],
            ['label' => 'Daftar Invoice', 'url' => route('billing.invoices.index')],
            ['label' => 'Buat Draft Invoice'],
        ]"
        badge="Draft"
    >
        <x-slot:actions>
            <a href="{{ route('billing.candidates.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Lihat Kandidat Bon
            </a>
            <a href="{{ route('billing.invoices.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Kembali ke Daftar Invoice
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($branches->isEmpty())
        <x-ui.card>
            <x-ui.empty-state
                type="prerequisite"
                title="Cabang BNI Aktif Belum Tersedia"
                description="Tambahkan atau aktifkan minimal 1 Cabang BNI di Master Data terlebih dahulu sebelum membuat draft invoice."
                :action-url="route('master.branches.index')"
                action-label="Kelola Cabang & Unit Kerja"
                :secondary-url="route('billing.invoices.index')"
                secondary-label="Kembali ke Daftar Invoice"
            />
        </x-ui.card>
    @else
        <x-ui.alert type="info" title="Pembuatan Draft Invoice &amp; Aturan Whole-Bon">
            <p class="text-xs leading-relaxed mt-0.5">
                Beberapa Bon berstatus Posted &amp; unbilled dari cabang yang sama dapat digabungkan menjadi satu draft invoice. Penyimpanan draft belum mereservasi nomor dokumen TBD-07 dan belum mengklaim item Bon sumber.
            </p>
        </x-ui.alert>

        @if($errors->any())
            <x-ui.alert type="error" title="Periksa kembali data draft invoice:">
                <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('billing.invoices.store') }}" data-billing-submit-form class="space-y-6">
            @csrf

            <!-- Metadata Header Draft -->
            <x-ui.card title="Informasi Header Draft">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="branch_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            Cabang BNI Penerima <span class="text-rose-600">*</span>
                        </label>
                        <select id="branch_id" name="branch_id" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                            <option value="">Pilih Cabang BNI</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) $selectedBranchId === (int) $branch->id)>
                                    {{ $branch->name }} @if($branch->code) ({{ $branch->code }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="invoice_date" class="block text-xs font-semibold text-slate-700 mb-1">
                            Tanggal Invoice <span class="text-rose-600">*</span>
                        </label>
                        <input id="invoice_date" type="date" name="invoice_date" required value="{{ old('invoice_date', $defaultInvoiceDate) }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>

                    <div>
                        <label for="period_start" class="block text-xs font-semibold text-slate-700 mb-1">Periode Awal (Opsional)</label>
                        <input id="period_start" type="date" name="period_start" value="{{ old('period_start') }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>

                    <div>
                        <label for="period_end" class="block text-xs font-semibold text-slate-700 mb-1">Periode Akhir (Opsional)</label>
                        <input id="period_end" type="date" name="period_end" value="{{ old('period_end') }}" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="subject" class="block text-xs font-semibold text-slate-700 mb-1">Perihal / Subjek Tagihan</label>
                        <input id="subject" type="text" name="subject" maxlength="200" value="{{ old('subject') }}" placeholder="Contoh: Tagihan ATK &amp; Konsumsi November 2026" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="2000" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </x-ui.card>

            <!-- Pemilihan Bon Utuh -->
            <x-ui.card
                title="Pilih Bon Utuh (Cabang Sama)"
                description="Seluruh item di dalam Bon terpilih akan disalin bersama tanpa mengunci SaleItem selama status draft."
            >
                <x-slot:headerActions>
                    <div class="text-xs text-slate-600 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200">
                        Dipilih: <span id="create-selected-count" class="font-bold text-slate-900">0</span> Bon
                        &middot; Total sementara: <span id="create-selected-total" class="font-bold text-slate-900 tabular-nums">Rp 0,00</span>
                    </div>
                </x-slot:headerActions>

                <div class="space-y-4">
                    <div id="create-candidate-loading" class="hidden text-xs font-medium text-teal-700">
                        Memuat daftar kandidat Bon cabang...
                    </div>
                    <div id="create-candidate-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-2 text-xs text-rose-700"></div>

                    <div id="create-candidate-list">
                        @if(!$selectedBranchId)
                            <p class="text-sm text-slate-500">Pilih cabang terlebih dahulu untuk menampilkan kandidat Bon utuh.</p>
                        @elseif($candidates->isEmpty())
                            <x-ui.empty-state
                                type="empty"
                                title="Tidak ada kandidat Bon utuh pada cabang ini"
                                description="Pastikan Bon pada cabang ini sudah berstatus Posted dan seluruh itemnya berstatus unbilled."
                            />
                        @else
                            <div class="space-y-2">
                                @foreach($candidates as $sale)
                                    <label class="flex items-start justify-between gap-4 p-3.5 rounded-xl border border-slate-200 hover:border-teal-300 cursor-pointer transition">
                                        <div class="flex items-start gap-3">
                                            <input
                                                type="checkbox"
                                                name="sale_ids[]"
                                                value="{{ $sale->id }}"
                                                data-selling-amount="{{ $sale->total_selling_amount }}"
                                                @checked(in_array((int) $sale->id, $preselectedSaleIds, true))
                                                class="mt-1 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                            >
                                            <div class="text-sm">
                                                <div class="font-mono font-semibold text-slate-900">{{ $sale->sale_number }}</div>
                                                <div class="text-xs text-slate-500">
                                                    {{ $sale->transaction_date ? $sale->transaction_date->format('d/m/Y') : '—' }}
                                                    &middot; Unit: {{ $sale->workUnit?->name ?? '—' }}
                                                    &middot; {{ $sale->items_count ?? $sale->items->count() }} item
                                                </div>
                                                <ul class="mt-1 text-xs text-slate-600 space-y-0.5">
                                                    @foreach($sale->items as $item)
                                                        <li>{{ $item->item_name_snapshot }} ({{ $item->quantity }} {{ $item->unit_name_snapshot }})</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="text-sm font-semibold text-slate-900 whitespace-nowrap">
                                            <x-billing.currency :value="$sale->total_selling_amount" />
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                        <a href="{{ route('billing.invoices.index') }}" class="inline-flex items-center justify-center min-h-[42px] px-5 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button type="submit" data-loading-text="Menyimpan Draft..." class="inline-flex items-center justify-center min-h-[42px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 transition cursor-pointer">
                            Simpan Draft Invoice
                        </button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </form>
    @endif
</div>
@endsection

