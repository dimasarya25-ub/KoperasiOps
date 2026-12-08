@extends('layouts.app')

@section('title', 'Daftar Bon Unit Kerja BNI')

@section('content')
@php
    $hasActiveFilters = ($filters['q'] ?? '') !== ''
        || ($filters['sale_number'] ?? '') !== ''
        || ($filters['pic_name'] ?? '') !== ''
        || ($filters['status'] ?? '') !== ''
        || !empty($filters['branch_id'])
        || ($filters['date_from'] ?? '') !== ''
        || ($filters['date_to'] ?? '') !== '';
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Daftar Bon Unit Kerja BNI"
        description="Pantau seluruh transaksi pemakaian barang dan jasa oleh unit kerja BNI beserta status pembukuan dan penagihannya."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Bon & Penjualan'],
        ]"
        badge="WIB (Asia/Jakarta)"
    >
        <x-slot:actions>
            <a href="{{ route('sales.create') }}" class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/25 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Bon Baru</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Summary Counts (Derived strictly from active query & database) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">
                {{ $hasActiveFilters ? 'Total Bon (Terfilter)' : 'Total Transaksi Bon' }}
            </span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['total'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500">dokumen</span>
            </div>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Draft</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-amber-700 tabular-nums">{{ number_format($summary['draft'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-amber-700 font-medium">belum dibukukan</span>
            </div>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Posted</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums">{{ number_format($summary['posted'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-emerald-600 font-medium">sah / terbukukan</span>
            </div>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Cancelled</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-bold text-rose-600 tabular-nums">{{ number_format($summary['cancelled'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-rose-600 font-medium">dibatalkan</span>
            </div>
        </div>
    </div>

    <!-- Filter Query Validation Alert -->
    @if(isset($filterErrors) && $filterErrors->any())
        <x-ui.alert type="warning" title="Beberapa parameter filter tidak valid dan diabaikan:">
            <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                @foreach($filterErrors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <!-- Filter & Search Toolbar -->
    <x-ui.card
        title="Filter & Pencarian Bon"
        description="Saring daftar Bon berdasarkan nomor Bon, PIC, status pembukuan, cabang BNI, atau rentang tanggal transaksi."
    >
        <form method="GET" action="{{ route('sales.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label for="filter_sale_number" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Nomor Bon
                </label>
                <input
                    id="filter_sale_number"
                    type="text"
                    name="sale_number"
                    value="{{ $filters['sale_number'] ?? '' }}"
                    placeholder="BON-202611-... / fisik"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
            </div>

            <div>
                <label for="filter_pic_name" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    PIC / Pemohon
                </label>
                <input
                    id="filter_pic_name"
                    type="text"
                    name="pic_name"
                    value="{{ $filters['pic_name'] ?? '' }}"
                    placeholder="Nama PIC unit kerja"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
            </div>

            <div>
                <label for="filter_status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Status Bon
                </label>
                <select
                    id="filter_status"
                    name="status"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                    <option value="">Semua Status</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="posted" {{ ($filters['status'] ?? '') === 'posted' ? 'selected' : '' }}>Posted</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label for="filter_branch_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Cabang BNI
                </label>
                <select
                    id="filter_branch_id"
                    name="branch_id"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ (string) ($filters['branch_id'] ?? '') === (string) $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}@if(!$branch->is_active) (Nonaktif)@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter_date_from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Dari Tanggal (WIB)
                </label>
                <input
                    id="filter_date_from"
                    type="date"
                    name="date_from"
                    value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
            </div>

            <div>
                <label for="filter_date_to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Sampai Tanggal (WIB)
                </label>
                <input
                    id="filter_date_to"
                    type="date"
                    name="date_to"
                    value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
            </div>

            <div class="sm:col-span-2 lg:col-span-6 flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700">{{ number_format($sales->total(), 0, ',', '.') }}</span> dokumen Bon (urut tanggal transaksi terbaru).
                </p>
                <div class="flex items-center gap-2">
                    @if($hasActiveFilters)
                        <a href="{{ route('sales.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </x-ui.card>

    <!-- Listing Container -->
    <x-ui.card padding="p-0">
        @if($sales->isEmpty())
            <x-ui.empty-state
                :type="$hasActiveFilters ? 'filtered' : 'empty'"
                :title="$hasActiveFilters ? 'Tidak ada transaksi Bon yang cocok' : 'Belum ada transaksi Bon tercatat'"
                :description="$hasActiveFilters ? 'Coba sesuaikan filter nomor Bon, PIC, status, cabang, atau rentang tanggal transaksi.' : 'Daftar transaksi pemakaian barang dan jasa per unit kerja BNI akan tampil di sini setelah Bon dibuat.'"
                :action-url="$hasActiveFilters ? route('sales.index') : route('sales.create')"
                :action-label="$hasActiveFilters ? 'Reset Filter' : 'Buat Bon Baru'"
            />
        @else
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4 whitespace-nowrap">Nomor Bon</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Tanggal</th>
                            <th class="py-3.5 px-4">Cabang &amp; Unit Kerja</th>
                            <th class="py-3.5 px-4">PIC / Pemohon</th>
                            <th class="py-3.5 px-4 text-right whitespace-nowrap">Total Penagihan BNI</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status Bon</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status Billing</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($sales as $sale)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4 whitespace-nowrap align-top">
                                    @if($sale->sale_number)
                                        <a href="{{ route('sales.show', $sale->id) }}" class="font-mono text-xs font-bold text-slate-900 hover:text-teal-700 transition">
                                            {{ $sale->sale_number }}
                                        </a>
                                    @else
                                        <a href="{{ route('sales.show', $sale->id) }}" class="text-xs font-semibold text-amber-800 hover:text-amber-900 transition">
                                            Draft #{{ $sale->id }}
                                        </a>
                                        <span class="block text-[11px] text-slate-400">Nomor belum terbit</span>
                                    @endif

                                    @if($sale->physical_bon_number)
                                        <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                            Fisik: {{ $sale->physical_bon_number }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap align-top">
                                    <div class="font-semibold text-slate-800">
                                        {{ $sale->transaction_date ? $sale->transaction_date->translatedFormat('d M Y') : '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        @if($sale->transaction_at)
                                            {{ $sale->transaction_at->format('H:i') }} WIB
                                        @else
                                            Waktu belum dicatat
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top max-w-[240px]">
                                    <div class="font-semibold text-slate-900 break-words">
                                        {{ $sale->branch?->name ?? 'Cabang belum dipilih' }}
                                    </div>
                                    <div class="text-xs text-slate-500 break-words mt-0.5">
                                        {{ $sale->workUnit?->name ?? 'Unit kerja belum dipilih' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top max-w-[180px]">
                                    <span class="text-slate-700 font-medium break-words">
                                        {{ $sale->pic_name ?: '—' }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap align-top">
                                    <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" class="font-bold text-slate-900" />
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        {{ number_format($sale->items_count ?? 0, 0, ',', '.') }} item
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap align-top">
                                    <x-sales.status-badge type="status" :value="$sale->status" />
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap align-top">
                                    <x-sales.status-badge type="billing" :value="$sale->billing_status" />
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap align-top">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition">
                                            Detail
                                        </a>
                                        @if($sale->status === 'draft')
                                            <a href="{{ route('sales.edit', $sale->id) }}" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 border border-slate-200/80 hover:bg-slate-200 transition">
                                                Edit
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Responsive Cards -->
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($sales as $sale)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @if($sale->sale_number)
                                    <p class="font-mono text-sm font-bold text-slate-900 break-all">{{ $sale->sale_number }}</p>
                                @else
                                    <p class="text-sm font-bold text-amber-800">Draft #{{ $sale->id }}</p>
                                    <p class="text-[11px] text-slate-400">Nomor belum diterbitkan</p>
                                @endif
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $sale->transaction_date ? $sale->transaction_date->translatedFormat('d M Y') : '—' }}
                                    @if($sale->transaction_at)
                                        &middot; {{ $sale->transaction_at->format('H:i') }} WIB
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <x-sales.status-badge type="status" :value="$sale->status" />
                                <x-sales.status-badge type="billing" :value="$sale->billing_status" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 rounded-xl p-3 border border-slate-100">
                            <div class="min-w-0">
                                <span class="text-[11px] text-slate-400 block">Cabang / Unit</span>
                                <span class="font-semibold text-slate-800 break-words block">{{ $sale->branch?->name ?? 'Belum dipilih' }}</span>
                                <span class="text-slate-500 break-words block">{{ $sale->workUnit?->name ?? 'Belum dipilih' }}</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] text-slate-400 block">PIC / Pemohon</span>
                                <span class="font-medium text-slate-800 break-words block">{{ $sale->pic_name ?: '—' }}</span>
                                @if($sale->physical_bon_number)
                                    <span class="font-mono text-[11px] text-slate-500 break-all block mt-0.5">Fisik: {{ $sale->physical_bon_number }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <div>
                                <span class="text-[11px] text-slate-400 block">Total Penagihan BNI</span>
                                <x-sales.currency :amount="$sale->getRawOriginal('total_selling_amount') ?? $sale->total_selling_amount" class="text-sm font-bold text-slate-900" />
                                <span class="text-[11px] text-slate-400 ml-1">({{ number_format($sale->items_count ?? 0, 0, ',', '.') }} item)</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if($sale->status === 'draft')
                                    <a href="{{ route('sales.edit', $sale->id) }}" class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 border border-slate-200 hover:bg-slate-200 transition">
                                        Edit
                                    </a>
                                @endif
                                <a href="{{ route('sales.show', $sale->id) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                                    Detail
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($sales->hasPages())
                <x-slot:footer>
                    {{ $sales->links() }}
                </x-slot:footer>
            @endif
        @endif
    </x-ui.card>
</div>
@endsection
