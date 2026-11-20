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
    <!-- Header & Navigasi -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('inventory.history.index') }}" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition" title="Kembali ke Riwayat Mutasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Kartu Stok: {{ $product->name }}</h2>
                    <span class="font-mono text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                        {{ $product->code }}
                    </span>
                    @if($product->is_active)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Nonaktif
                        </span>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-500 mt-1 flex-wrap">
                    <span>Kategori: <strong class="text-slate-700">{{ $product->category->name ?? '-' }}</strong></span>
                    <span>&bull;</span>
                    <span>Satuan: <strong class="text-slate-700">{{ $product->unit->name ?? 'Unit' }}</strong></span>
                    <span>&bull;</span>
                    <span>Ambang Batas Minimum: <strong class="text-slate-700">{{ $product->min_stock !== null ? number_format($product->min_stock, 0, ',', '.') : 'Belum diatur' }}</strong></span>
                    <span>&bull;</span>
                    <span>Saldo Saat Ini: <strong class="text-slate-900">{{ number_format($currentStock, 0, ',', '.') }} {{ $product->unit->name ?? '' }}</strong></span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('inventory.overview') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <span>Overview Stok</span>
            </a>
            <a href="{{ route('inventory.adjustment.create', ['product_id' => $product->id]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 shadow-xs transition">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>Opname Fisik</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Saldo & Metrik Kartu Stok -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Saldo Berjalan Saat Ini -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs relative overflow-hidden">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Saldo Akhir Saat Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight {{ $currentStock <= 0 ? 'text-rose-600' : ($product->min_stock !== null && $currentStock <= $product->min_stock ? 'text-amber-600' : 'text-slate-900') }}">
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
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Total Masuk (IN)</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-emerald-600">
                    +{{ number_format($totalIn, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">{{ $product->unit->name ?? 'Unit' }}</span>
            </div>
            <p class="text-xs text-slate-400 mt-2.5">Akumulasi seluruh mutasi bertambah</p>
        </div>

        <!-- Total Kuantitas Keluar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Total Keluar (OUT)</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-rose-600">
                    -{{ number_format($totalOut, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">{{ $product->unit->name ?? 'Unit' }}</span>
            </div>
            <p class="text-xs text-slate-400 mt-2.5">Pemakaian, donasi, dan koreksi kurang</p>
        </div>

        <!-- Total Transaksi -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Jumlah Entri Ledger</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight text-slate-900">
                    {{ number_format($countMutations, 0, ',', '.') }}
                </span>
                <span class="text-sm font-semibold text-slate-500">Transaksi</span>
            </div>
            <p class="text-xs text-slate-400 mt-2.5">Status posted & reversed ledger</p>
        </div>
    </div>

    <!-- Informasi Audit Trail Pure Ledger -->
    <div class="rounded-2xl bg-teal-50/70 border border-teal-200/80 p-4 text-teal-900 flex items-start gap-3 shadow-xs">
        <svg class="w-5 h-5 text-teal-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="text-xs space-y-1">
            <h4 class="font-bold text-teal-950">Integritas Ledger Deterministik</h4>
            <p class="text-teal-800 leading-relaxed">
                Kartu stok ini dihitung langkah-demi-langkah dari ledger transaksi dengan urutan kronologis deterministik (<code class="bg-teal-100/80 px-1 py-0.5 rounded text-[11px] font-mono text-teal-900">transaction_at ASC, id ASC</code>). Saldo berjalan tidak disimpan statis di tabel untuk menjamin konsistensi audit mutlak saat terjadi transaksi pembalik (reversal) atau koreksi opname historis.
            </p>
        </div>
    </div>

    <!-- Tabel Kronologis Kartu Stok -->
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Kronologi Pergerakan Stok (Kartu Stok)</h3>
            <span class="text-xs text-slate-500 font-mono">Urutan: Terlama &rarr; Terbaru</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-xs font-bold uppercase tracking-wider text-slate-500">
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
                    @forelse($runningHistory as $index => $entry)
                        @php
                            $m = $entry['mutation'];
                            $running = $entry['running_balance'];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition {{ $m->status === 'reversed' ? 'bg-purple-50/30' : '' }}">
                            <!-- No urut -->
                            <td class="py-3.5 px-4 text-center text-xs text-slate-400 font-mono">
                                {{ $index + 1 }}
                            </td>

                            <!-- Waktu Transaksi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-800">
                                    {{ \Carbon\Carbon::parse($m->transaction_at)->translatedFormat('d M Y') }}
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono">
                                    {{ \Carbon\Carbon::parse($m->transaction_at)->format('H:i') }} WIB
                                </div>
                            </td>

                            <!-- No. Mutasi ID -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ route('inventory.history.show', $m->id) }}" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-teal-700 hover:text-teal-800 hover:underline">
                                    #{{ $m->id }}
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </td>

                            <!-- Jenis Mutasi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($m->mutation_type === 'initial_stock')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        Saldo Awal
                                    </span>
                                @elseif($m->mutation_type === 'purchase')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                                        Pembelian
                                    </span>
                                @elseif($m->mutation_type === 'internal_use')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Pemakaian Kantor
                                    </span>
                                @elseif($m->mutation_type === 'donation')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                                        Donasi
                                    </span>
                                @elseif($m->mutation_type === 'adjustment')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Opname Fisik
                                    </span>
                                @elseif($m->mutation_type === 'reversal')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        Reversal (Contra)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $m->mutation_type }}
                                    </span>
                                @endif
                            </td>

                            <!-- No. Referensi -->
                            <td class="py-3.5 px-4 text-xs font-mono text-slate-600">
                                {{ $m->reference_number ?? '-' }}
                            </td>

                            <!-- Masuk (+) -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($m->direction === 'in')
                                    <span class="font-bold text-emerald-600">
                                        +{{ number_format($m->quantity, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>

                            <!-- Keluar (-) -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($m->direction === 'out')
                                    <span class="font-bold text-rose-600">
                                        -{{ number_format($m->quantity, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>

                            <!-- Saldo Berjalan (Running Balance) -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <span class="font-black text-sm {{ $running < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ number_format($running, 0, ',', '.') }}
                                </span>
                                <span class="text-xs text-slate-400 ml-0.5">{{ $product->unit->name ?? '' }}</span>
                            </td>

                            <!-- Alasan / Catatan -->
                            <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs truncate" title="{{ $m->reason }}">
                                {{ $m->reason ?? '-' }}
                            </td>

                            <!-- Status Transaksi -->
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
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 px-4 text-center">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto text-slate-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-900">Belum Ada Transaksi Persediaan</h4>
                                    <p class="text-xs text-slate-500 leading-relaxed">
                                        Produk <strong>{{ $product->name }}</strong> belum memiliki catatan transaksi mutasi persediaan yang sah (posted) di dalam ledger.
                                    </p>
                                    <div class="flex items-center justify-center gap-2 pt-2">
                                        <a href="{{ route('inventory.initial-stock.create') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-teal-600 text-white text-xs font-semibold hover:bg-teal-700 transition">
                                            Inisialisasi Saldo Awal
                                        </a>
                                        <a href="{{ route('inventory.in.create') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                                            Catat Pembelian
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
