@extends('layouts.app')

@section('title', 'Kandidat Tagihan (Bon Utuh)')

@section('content')
@php
    $hasActiveFilters = ($filters['q'] ?? '') !== ''
        || !empty($filters['branch_id'])
        || ($filters['date_from'] ?? '') !== ''
        || ($filters['date_to'] ?? '') !== '';
@endphp

<div id="billing-candidates-page" class="space-y-6">
    <x-ui.page-header
        title="Kandidat Tagihan"
        description="Daftar Bon berstatus posted yang seluruh itemnya belum ditagihkan. Pemilihan dilakukan per Bon utuh dan beberapa Bon dari cabang yang sama dapat digabungkan menjadi satu invoice."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penagihan'],
            ['label' => 'Kandidat Tagihan'],
        ]"
        badge="Whole-Bon Billing"
    >
        <x-slot:actions>
            <a href="{{ route('billing.invoices.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Daftar Invoice
            </a>
            <a href="{{ route('billing.invoices.create') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/25 transition">
                Buat Draft Invoice
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert type="info" title="Aturan Pemilihan Bon (Whole-Bon Billing)">
        <p class="text-xs leading-relaxed mt-0.5">
            Daftar ini hanya menampilkan Bon berstatus <strong>Posted</strong> yang seluruh itemnya masih <strong>unbilled</strong> dan belum diklaim oleh invoice terbit lain. Pilih satu atau beberapa Bon dari <strong>cabang BNI yang sama</strong> untuk digabungkan ke dalam satu draft invoice.
        </p>
    </x-ui.alert>

    <!-- Ringkasan Kandidat -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Bon Kandidat</span>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">
                {{ number_format($summary['total_bons'] ?? 0, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Tagihan (BNI)</span>
            <div class="mt-2 text-lg sm:text-xl font-bold text-slate-900">
                <x-billing.currency :value="$summary['total_selling_amount'] ?? '0.00'" />
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Harga Koperasi</span>
            <div class="mt-2 text-lg sm:text-xl font-bold text-slate-900">
                <x-billing.currency :value="$summary['total_cooperative_amount'] ?? null" />
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Total Fee KOP</span>
            <div class="mt-2 text-lg sm:text-xl font-bold text-teal-700">
                <x-billing.currency :value="$summary['total_fee_amount'] ?? '0.00'" />
            </div>
        </div>
    </div>

    <!-- Filter Kandidat -->
    <x-ui.card
        title="Filter Kandidat Bon"
        description="Saring kandidat Bon berdasarkan cabang BNI, rentang tanggal transaksi, nomor Bon, atau PIC pemohon."
    >
        <form method="GET" action="{{ route('billing.candidates.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="branch_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cabang BNI</label>
                <select id="branch_id" name="branch_id" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) ($filters['branch_id'] ?? 0) === (int) $branch->id)>
                            {{ $branch->name }}@if(!$branch->is_active) (Nonaktif)@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Awal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div>
                <label for="date_to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Akhir</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div>
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cari No. Bon / PIC</label>
                <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="BON-... / nama PIC" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition">
                    Terapkan Filter
                </button>
                @if($hasActiveFilters)
                    <a href="{{ route('billing.candidates.index') }}" class="min-h-[40px] inline-flex items-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-ui.card>

    <!-- Form Pilih Bon Utuh untuk Membuat Draft -->
    <form id="candidate-selection-form" method="GET" action="{{ route('billing.invoices.create') }}" class="space-y-4">
        <input id="candidate-selected-branch-id" type="hidden" name="branch_id" value="">

        <div id="candidate-selection-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-700"></div>

        <x-ui.card padding="p-0">
            <x-slot:headerActions>
                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-between">
                    <div class="text-xs text-slate-600">
                        Terpilih: <span id="candidate-selected-count" class="font-bold text-slate-900">0</span> Bon utuh
                        &middot; Total sementara: <span id="candidate-selected-total" class="font-bold text-slate-900 tabular-nums">Rp 0,00</span>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 transition cursor-pointer">
                        Lanjut Buat Draft dari Bon Terpilih
                    </button>
                </div>
            </x-slot:headerActions>

            @if($candidates->isEmpty())
                <x-ui.empty-state
                    :type="$hasActiveFilters ? 'filtered' : 'empty'"
                    :title="$hasActiveFilters ? 'Tidak ada kandidat Bon yang cocok' : 'Belum ada Bon yang siap ditagihkan'"
                    :description="$hasActiveFilters ? 'Coba ubah filter cabang BNI, tanggal transaksi, atau kata kunci pencarian.' : 'Hanya Bon berstatus Posted dengan item unbilled yang dapat dipilih sebagai kandidat tagihan.'"
                    :action-url="$hasActiveFilters ? route('billing.candidates.index') : route('sales.index')"
                    :action-label="$hasActiveFilters ? 'Reset Filter' : 'Lihat Daftar Bon'"
                />
            @else
                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left w-10">Pilih</th>
                                <th class="px-4 py-3 text-left">Nomor Bon</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Cabang &amp; Unit Kerja</th>
                                <th class="px-4 py-3 text-left">Rincian Item (Utuh)</th>
                                <th class="px-4 py-3 text-right">Nilai Tagihan BNI</th>
                                <th class="px-4 py-3 text-right">Fee KOP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($candidates as $sale)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-4 py-3 align-top">
                                        <input
                                            type="checkbox"
                                            name="sale_ids[]"
                                            value="{{ $sale->id }}"
                                            data-branch-id="{{ $sale->branch_id }}"
                                            data-selling-amount="{{ $sale->total_selling_amount }}"
                                            class="rounded border-slate-300 text-teal-600 focus:ring-teal-500 mt-1"
                                        >
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-mono font-semibold text-slate-900">{{ $sale->sale_number }}</div>
                                        @if($sale->physical_bon_number)
                                            <div class="text-xs text-slate-500">Fisik: {{ $sale->physical_bon_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-slate-700 whitespace-nowrap">
                                        {{ $sale->transaction_date ? $sale->transaction_date->format('d/m/Y') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-medium text-slate-900">{{ $sale->branch?->name ?? '—' }}</div>
                                        <div class="text-xs text-slate-500">
                                            Unit: {{ $sale->workUnit?->name ?? '—' }}
                                            @if($sale->pic_name)
                                                &middot; PIC: {{ $sale->pic_name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top text-xs text-slate-600">
                                        <div class="font-semibold text-slate-700 mb-1">{{ $sale->items_count ?? $sale->items->count() }} item</div>
                                        <ul class="space-y-0.5">
                                            @foreach($sale->items as $item)
                                                <li>
                                                    {{ $item->item_name_snapshot }} ({{ $item->quantity }} {{ $item->unit_name_snapshot }})
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="px-4 py-3 align-top text-right font-semibold text-slate-900 whitespace-nowrap">
                                        <x-billing.currency :value="$sale->total_selling_amount" />
                                    </td>
                                    <td class="px-4 py-3 align-top text-right text-teal-700 whitespace-nowrap">
                                        <x-billing.currency :value="$sale->total_fee_amount" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div class="md:hidden divide-y divide-slate-100">
                    @foreach($candidates as $sale)
                        <label class="block p-4 space-y-2.5 cursor-pointer hover:bg-slate-50/70">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        name="sale_ids[]"
                                        value="{{ $sale->id }}"
                                        data-branch-id="{{ $sale->branch_id }}"
                                        data-selling-amount="{{ $sale->total_selling_amount }}"
                                        class="rounded border-slate-300 text-teal-600 focus:ring-teal-500 mt-1"
                                    >
                                    <div>
                                        <div class="font-mono font-bold text-sm text-slate-900">{{ $sale->sale_number }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ $sale->transaction_date ? $sale->transaction_date->format('d/m/Y') : '—' }} &middot; {{ $sale->branch?->name ?? '—' }}
                                        </div>
                                        <div class="text-xs text-slate-600">Unit: {{ $sale->workUnit?->name ?? '—' }}</div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <x-billing.currency :value="$sale->total_selling_amount" class="text-sm font-bold text-slate-900" />
                                    <div class="text-[11px] text-slate-400">{{ $sale->items_count ?? $sale->items->count() }} item</div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>

                @if($candidates->hasPages())
                    <x-slot:footer>
                        {{ $candidates->links() }}
                    </x-slot:footer>
                @endif
            @endif
        </x-ui.card>
    </form>
</div>
@endsection

