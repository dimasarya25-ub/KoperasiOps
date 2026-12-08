@extends('layouts.app')

@section('title', 'Kartu Stok — ' . $product->name)

@section('content')
@php
    $totalIn = 0;
    $totalOut = 0;
    $countMutations = count($runningHistory);
    foreach ($runningHistory as $entry) {
        if ($entry['mutation']->direction === 'in') {
            $totalIn += $entry['mutation']->quantity;
        } else {
            $totalOut += $entry['mutation']->quantity;
        }
    }
@endphp

<div class="space-y-6">
    <x-ui.page-header
        :title="'Kartu Stok: ' . $product->name"
        :badge="$product->is_active ? 'Aktif' : 'Nonaktif'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan', 'url' => route('inventory.overview')],
            ['label' => 'Kartu Stok'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.overview') }}"
                class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Overview Stok
            </a>
            <a href="{{ route('inventory.adjustment.create', ['product_id' => $product->id]) }}"
                class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition">
                Opname Fisik
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Identitas Ringkas Produk -->
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600 bg-white px-4 py-3 rounded-xl border border-slate-200/80">
        @if($product->code)
            <span class="font-mono font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                {{ $product->code }}
            </span>
        @endif
        <span>Kategori: <strong class="text-slate-800">{{ $product->category->name ?? '—' }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Satuan: <strong class="text-slate-800">{{ $product->unit->name ?? 'Unit' }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Ambang Batas Minimum: <strong class="text-slate-800 tabular-nums">{{ $product->min_stock !== null ? number_format($product->min_stock, 0, ',', '.') : 'Belum diatur' }}</strong></span>
        <span class="text-slate-300">&bull;</span>
        <span>Saldo Saat Ini: <strong class="text-slate-900 tabular-nums">{{ number_format($currentStock, 0, ',', '.') }} {{ $product->unit->name ?? '' }}</strong></span>
    </div>

    <!-- Ringkasan Saldo & Metrik Kartu Stok -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Saldo Berjalan Saat Ini -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Saldo Akhir Saat Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums tracking-tight {{ $currentStock <= 0 ? 'text-rose-600' : ($product->min_stock !== null && $currentStock <= $product->min_stock ? 'text-amber-600' : 'text-slate-900') }}">
                    {{ number_format($currentStock, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">{{ $product->unit->name ?? 'Unit' }}</span>
            </div>
            <div class="mt-2.5">
                @if($currentStock <= 0)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        Stok Habis
                    </span>
                @elseif($product->min_stock !== null && $currentStock <= $product->min_stock)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Stok Menipis (&le; {{ $product->min_stock }})
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Stok Aman
                    </span>
                @endif
            </div>
        </div>

        <!-- Total Kuantitas Masuk -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Total Masuk (IN)</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums tracking-tight text-emerald-600">
                    +{{ number_format($totalIn, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">{{ $product->unit->name ?? 'Unit' }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-2.5">Akumulasi seluruh mutasi bertambah</p>
        </div>

        <!-- Total Kuantitas Keluar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Total Keluar (OUT)</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums tracking-tight text-rose-600">
                    -{{ number_format($totalOut, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">{{ $product->unit->name ?? 'Unit' }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-2.5">Pemakaian, donasi, dan koreksi kurang</p>
        </div>

        <!-- Total Transaksi -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block">Jumlah Entri Ledger</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums tracking-tight text-slate-900">
                    {{ number_format($countMutations, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">Transaksi</span>
            </div>
            <p class="text-xs text-slate-500 mt-2.5">Status posted &amp; reversed ledger</p>
        </div>
    </div>

    <!-- Informasi Audit Trail Pure Ledger -->
    <x-ui.alert type="info" title="Integritas Ledger Deterministik">
        Kartu stok ini dihitung langkah-demi-langkah dari ledger transaksi berdasarkan urutan kronologis waktu transaksi (<code class="bg-sky-100/80 px-1 py-0.5 rounded text-[11px] font-mono text-sky-900">transaction_at ASC, id ASC</code>) agar konsisten saat terjadi pembatalan (reversal) atau opname historis.
    </x-ui.alert>

    <!-- Tabel Kronologis Kartu Stok -->
    <x-ui.card title="Kronologi Pergerakan Stok (Kartu Stok)" padding="p-0">
        <x-slot:headerActions>
            <span class="text-xs text-slate-500 font-mono">Urutan: Terlama &rarr; Terbaru</span>
        </x-slot:headerActions>

        @if(empty($runningHistory))
            <x-ui.empty-state
                type="empty"
                title="Belum Ada Transaksi Persediaan"
                :description="'Produk ' . $product->name . ' belum memiliki catatan transaksi mutasi persediaan yang sah (posted) di dalam ledger.'"
                :action-url="route('inventory.initial-stock.create')"
                action-label="Inisialisasi Saldo Awal"
                :secondary-url="route('inventory.in.create')"
                secondary-label="Catat Pembelian"
            />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4 text-center w-12">#</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Waktu Transaksi</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">No. Mutasi</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Jenis Transaksi</th>
                            <th class="py-3.5 px-4">No. Referensi</th>
                            <th class="py-3.5 px-4 text-right text-emerald-700">Masuk (+)</th>
                            <th class="py-3.5 px-4 text-right text-rose-700">Keluar (-)</th>
                            <th class="py-3.5 px-4 text-right text-slate-900 font-extrabold">Saldo Berjalan</th>
                            <th class="py-3.5 px-4">Alasan / Catatan</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($runningHistory as $index => $entry)
                            @php
                                $m = $entry['mutation'];
                                $running = $entry['running_balance'];
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition {{ $m->status === 'reversed' ? 'bg-purple-50/30' : '' }}">
                                <td class="py-3.5 px-4 text-center text-xs text-slate-400 font-mono">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">
                                        {{ \Carbon\Carbon::parse($m->transaction_at)->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        {{ \Carbon\Carbon::parse($m->transaction_at)->format('H:i') }} WIB
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <a href="{{ route('inventory.history.show', $m->id) }}"
                                        class="inline-flex items-center gap-1 font-mono text-xs font-bold text-teal-700 hover:text-teal-800 hover:underline">
                                        #{{ $m->id }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($m->mutation_type === 'initial_stock')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">Saldo Awal</span>
                                    @elseif($m->mutation_type === 'purchase')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">Pembelian</span>
                                    @elseif($m->mutation_type === 'internal_use')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">Pemakaian Kantor</span>
                                    @elseif($m->mutation_type === 'donation')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">Donasi</span>
                                    @elseif($m->mutation_type === 'adjustment')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Opname Fisik</span>
                                    @elseif($m->mutation_type === 'reversal')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">Reversal (Contra)</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">{{ $m->mutation_type }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-xs font-mono text-slate-600 whitespace-nowrap">
                                    {{ $m->reference_number ?? '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    @if($m->direction === 'in')
                                        <span class="font-bold text-emerald-600">+{{ number_format($m->quantity, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    @if($m->direction === 'out')
                                        <span class="font-bold text-rose-600">-{{ number_format($m->quantity, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    <span class="font-black text-sm {{ $running < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                        {{ number_format($running, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-slate-500 ml-0.5">{{ $product->unit->name ?? '' }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs truncate" title="{{ $m->reason }}">
                                    {{ $m->reason ?? '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($m->status === 'posted')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            POSTED
                                        </span>
                                    @elseif($m->status === 'reversed')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200" title="Transaksi telah dinetralkan oleh reversal">
                                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                            REVERSED
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                            {{ strtoupper($m->status) }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
