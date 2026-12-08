@extends('layouts.app')

@section('title', 'Ringkasan Stok (Stock Overview) — Persediaan')

@section('content')
@php
    $isFiltered = request()->filled('q') || request()->filled('category_id') || request()->filled('status');
@endphp

<div class="space-y-6">
    <!-- Header Section -->
    <x-ui.page-header
        title="Stock Overview"
        description="Ringkasan saldo fisik barang koperasi berdasarkan catatan ledger transaksi persediaan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Persediaan'],
            ['label' => 'Ringkasan Stok'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.initial-stock.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                <span>Saldo Awal</span>
            </a>

            <a href="{{ route('inventory.in.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l7-7m7 7V3" />
                </svg>
                <span>Barang Masuk (In)</span>
            </a>

            <a href="{{ route('inventory.out.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                </svg>
                <span>Barang Keluar (Out)</span>
            </a>

            <a href="{{ route('inventory.adjustment.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>Opname Fisik</span>
            </a>

            <a href="{{ route('inventory.history.index') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Riwayat Mutasi</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Alert Anomali Saldo Negatif Bila Ada -->
    @if(isset($stats['negatif']) && $stats['negatif'] > 0)
        <x-ui.alert type="error" title="Perhatian: Terdeteksi Saldo Negatif">
            Terdapat {{ $stats['negatif'] }} produk barang dengan saldo buku bernilai negatif. Harap periksa riwayat mutasi atau lakukan opname fisik untuk sinkronisasi saldo.
        </x-ui.alert>
    @endif

    <!-- Metric Cards Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Barang Fisik -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 text-xs font-semibold uppercase tracking-wider">
                <span>Total Barang Fisik</span>
                <span class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums text-slate-900">{{ $stats['total'] ?? 0 }}</span>
                <span class="text-xs text-slate-500">produk aktif</span>
            </div>
        </div>

        <!-- Stok Aman -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 text-xs font-semibold uppercase tracking-wider">
                <span>Stok Aman</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums text-emerald-600">{{ $stats['aman'] ?? 0 }}</span>
                <span class="text-xs text-emerald-700 font-medium">di atas batas minimum</span>
            </div>
        </div>

        <!-- Stok Menipis -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 text-xs font-semibold uppercase tracking-wider">
                <span>Stok Menipis</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums text-amber-600">{{ $stats['menipis'] ?? 0 }}</span>
                <span class="text-xs text-amber-700 font-medium">mencapai batas minimum</span>
            </div>
        </div>

        <!-- Stok Habis -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 text-xs font-semibold uppercase tracking-wider">
                <span>Stok Habis</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tabular-nums text-rose-600">{{ $stats['habis'] ?? 0 }}</span>
                <span class="text-xs text-rose-700 font-medium">saldo kosong (&le; 0)</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('inventory.overview') }}" class="flex flex-col lg:flex-row gap-3">
            <div class="flex-1 relative">
                <label for="overview-search" class="sr-only">Cari nama atau kode barang fisik</label>
                <input
                    id="overview-search"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari nama atau kode barang fisik..."
                    class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex gap-3">
                <div class="w-full lg:w-48">
                    <label for="overview-category" class="sr-only">Filter kategori barang</label>
                    <select id="overview-category" name="category_id"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full lg:w-44">
                    <label for="overview-status" class="sr-only">Filter status stok</label>
                    <select id="overview-status" name="status"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Status Stok</option>
                        <option value="aman" {{ request('status') === 'aman' ? 'selected' : '' }}>Stok Aman</option>
                        <option value="menipis" {{ request('status') === 'menipis' ? 'selected' : '' }}>Stok Menipis</option>
                        <option value="habis" {{ request('status') === 'habis' ? 'selected' : '' }}>Stok Habis (&le; 0)</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                    class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition cursor-pointer">
                    Terapkan
                </button>

                @if($isFiltered)
                    <a href="{{ route('inventory.overview') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-ui.card>

    <!-- Data Table -->
    <x-ui.card padding="p-0">
        @if($products->isEmpty())
            @if($isFiltered)
                <x-ui.empty-state
                    type="filtered"
                    title="Barang persediaan tidak ditemukan"
                    description="Tidak ada barang persediaan yang cocok dengan kata kunci atau filter kategori/status yang dipilih."
                    :action-url="route('inventory.overview')"
                    action-label="Bersihkan Filter"
                />
            @else
                <x-ui.empty-state
                    type="prerequisite"
                    title="Belum ada produk barang fisik aktif"
                    description="Tambahkan produk bertipe Barang Fisik (Goods) di Master Data Produk sebelum mencatat saldo awal atau mutasi persediaan."
                    :action-url="route('master.products.create')"
                    action-label="Tambah Produk Barang"
                />
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4">Barang &amp; Kategori</th>
                            <th class="py-3.5 px-4">Kode Produk</th>
                            <th class="py-3.5 px-4">Satuan</th>
                            <th class="py-3.5 px-4 text-center">Ambang Min.</th>
                            <th class="py-3.5 px-4 text-right">Saldo Buku</th>
                            <th class="py-3.5 px-4 text-center">Status Stok</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            <tr class="hover:bg-slate-50/60 transition">
                                <!-- Nama & Kategori -->
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-900">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $product->category->name ?? 'Tanpa Kategori' }}</div>
                                </td>

                                <!-- Kode Produk -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($product->code)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium bg-slate-100 text-slate-700 border border-slate-200/80">
                                            {{ $product->code }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>

                                <!-- Satuan -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200/60">
                                        {{ $product->unit->name ?? 'Pcs' }}
                                    </span>
                                </td>

                                <!-- Ambang Minimum -->
                                <td class="py-3.5 px-4 text-center text-slate-600 font-medium tabular-nums">
                                    {{ number_format($product->min_stock ?? 0, 0, ',', '.') }}
                                </td>

                                <!-- Saldo Terkini -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <span class="text-base font-extrabold tabular-nums
                                        @if($product->current_stock < 0) text-rose-700
                                        @elseif($product->current_stock == 0) text-rose-600
                                        @elseif($product->stock_status === 'menipis') text-amber-600
                                        @else text-emerald-600 @endif">
                                        {{ number_format($product->current_stock, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-slate-500 ml-1">{{ $product->unit->name ?? '' }}</span>
                                </td>

                                <!-- Status Stok -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($product->current_stock < 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                            <svg class="w-3.5 h-3.5 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                            </svg>
                                            DEFISIT
                                        </span>
                                    @elseif($product->stock_status === 'aman')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            AMAN
                                        </span>
                                    @elseif($product->stock_status === 'menipis')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            MENIPIS
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            HABIS
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <a href="{{ route('inventory.card', $product) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition"
                                        title="Lihat Kartu Stok Kronologis">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>Kartu Stok</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($products->hasPages())
            <x-slot:footer>
                {{ $products->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>
@endsection
