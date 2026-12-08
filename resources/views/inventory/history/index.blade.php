@extends('layouts.app')

@section('title', 'Riwayat Mutasi Persediaan — Audit Ledger')

@section('content')
@php
    $isFiltered = request()->filled('product_id')
        || request()->filled('mutation_type')
        || request()->filled('status')
        || request()->filled('date_from')
        || request()->filled('date_to');
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Riwayat Mutasi Persediaan"
        description="Audit log kronologis seluruh transaksi barang masuk, keluar, opname, dan contra-entry reversal."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Riwayat Mutasi'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Stock Overview
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter Toolbar -->
    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('inventory.history.index') }}" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Filter Produk -->
                <div class="lg:col-span-2">
                    <label for="history-product" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Produk Barang
                    </label>
                    <select id="history-product" name="product_id"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Produk Barang</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ request('product_id') == $prod->id ? 'selected' : '' }}>
                                {{ $prod->code ? '['.$prod->code.'] ' : '' }}{{ $prod->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Jenis Mutasi -->
                <div>
                    <label for="history-type" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Jenis Mutasi
                    </label>
                    <select id="history-type" name="mutation_type"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Tipe Mutasi</option>
                        <option value="initial_stock" {{ request('mutation_type') === 'initial_stock' ? 'selected' : '' }}>Saldo Awal</option>
                        <option value="purchase" {{ request('mutation_type') === 'purchase' ? 'selected' : '' }}>Pembelian</option>
                        <option value="internal_use" {{ request('mutation_type') === 'internal_use' ? 'selected' : '' }}>Pemakaian Kantor</option>
                        <option value="donation" {{ request('mutation_type') === 'donation' ? 'selected' : '' }}>Donasi</option>
                        <option value="adjustment" {{ request('mutation_type') === 'adjustment' ? 'selected' : '' }}>Opname Fisik</option>
                        <option value="reversal" {{ request('mutation_type') === 'reversal' ? 'selected' : '' }}>Reversal (Pembalik)</option>
                    </select>
                </div>

                <!-- Filter Status Transaksi -->
                <div>
                    <label for="history-status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Status Ledger
                    </label>
                    <select id="history-status" name="status"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Status</option>
                        <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>POSTED (Sah)</option>
                        <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>REVERSED (Dibatalkan)</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>DRAFT (Konsep)</option>
                    </select>
                </div>

                <!-- Rentang Tanggal -->
                <div>
                    <label for="history-date-from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Dari Tanggal
                    </label>
                    <input
                        id="history-date-from"
                        type="date"
                        name="date_from"
                        value="{{ request('date_from') }}"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                </div>
                <div>
                    <label for="history-date-to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Sampai Tanggal
                    </label>
                    <input
                        id="history-date-to"
                        type="date"
                        name="date_to"
                        value="{{ request('date_to') }}"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    @if($isFiltered)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200 font-medium">
                            Filter aktif diterapkan
                        </span>
                    @else
                        <span>Menampilkan seluruh mutasi persediaan terbaru terlebih dahulu.</span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    @if($isFiltered)
                        <a href="{{ route('inventory.history.index') }}"
                            class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                        class="inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition cursor-pointer">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </x-ui.card>

    <!-- Data Table Riwayat Mutasi -->
    <x-ui.card padding="p-0">
        @if($mutations->isEmpty())
            @if($isFiltered)
                <x-ui.empty-state
                    type="filtered"
                    title="Tidak ada mutasi yang sesuai filter"
                    description="Tidak ada catatan mutasi persediaan yang cocok dengan produk, jenis transaksi, status, atau rentang tanggal yang dipilih."
                    :action-url="route('inventory.history.index')"
                    action-label="Reset Filter"
                />
            @else
                <x-ui.empty-state
                    type="empty"
                    title="Belum ada riwayat mutasi persediaan"
                    description="Belum ada transaksi saldo awal, barang masuk, barang keluar, atau stok opname yang tercatat dalam ledger persediaan."
                    :action-url="route('inventory.in.create')"
                    action-label="Catat Barang Masuk"
                    :secondary-url="route('inventory.initial-stock.create')"
                    secondary-label="Inisialisasi Saldo Awal"
                />
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4">Waktu Transaksi</th>
                            <th class="py-3.5 px-4">No. Mutasi</th>
                            <th class="py-3.5 px-4">Barang</th>
                            <th class="py-3.5 px-4">Jenis Transaksi</th>
                            <th class="py-3.5 px-4 text-right">Kuantitas</th>
                            <th class="py-3.5 px-4">Referensi / Alasan</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mutations as $m)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">
                                        {{ \Carbon\Carbon::parse($m->transaction_at)->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        {{ \Carbon\Carbon::parse($m->transaction_at)->format('H:i') }} WIB
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold text-slate-700">#{{ $m->id }}</span>
                                    @if($m->reversal_of_id)
                                        <div class="text-[10px] text-purple-600 font-semibold mt-0.5">
                                            Contra #{{ $m->reversal_of_id }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-900">{{ $m->product->name ?? '—' }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $m->product->code ?? '—' }}</div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($m->mutation_type === 'initial_stock')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">Saldo Awal</span>
                                    @elseif($m->mutation_type === 'purchase')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">Pembelian</span>
                                    @elseif($m->mutation_type === 'internal_use')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">Pemakaian Kantor</span>
                                    @elseif($m->mutation_type === 'donation')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">Donasi</span>
                                    @elseif($m->mutation_type === 'adjustment')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Opname Fisik</span>
                                    @elseif($m->mutation_type === 'reversal')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">Reversal (Contra)</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{{ $m->mutation_type }}</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    <span class="text-sm font-bold {{ $m->direction === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $m->direction === 'in' ? '+' : '-' }}{{ number_format($m->quantity, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-slate-500 ml-1">{{ $m->unit->name ?? '' }}</span>
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    @if($m->supplier)
                                        <div class="font-medium text-slate-800">{{ $m->supplier->name }}</div>
                                    @endif
                                    @if($m->reference_number)
                                        <div class="font-mono text-slate-500 mt-0.5">Ref: {{ $m->reference_number }}</div>
                                    @elseif($m->reason)
                                        <div class="text-slate-600 mt-0.5 max-w-xs truncate" title="{{ $m->reason }}">{{ $m->reason }}</div>
                                    @elseif(!$m->supplier)
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($m->status === 'posted')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            POSTED
                                        </span>
                                    @elseif($m->status === 'reversed')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                            REVERSED
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            DRAFT
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <a href="{{ route('inventory.history.show', $m) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition">
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($mutations->hasPages())
            <x-slot:footer>
                {{ $mutations->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>
@endsection
