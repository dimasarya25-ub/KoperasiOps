@extends('layouts.app')

@section('title', 'Katalog Produk & Layanan')

@section('content')
@php
    $isFiltered = request()->filled('q') || request()->filled('category_id') || request()->filled('type') || request()->filled('status');
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Katalog Produk & Layanan"
        description="Daftar barang persediaan fisik (goods) dan layanan jasa (service) koperasi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Master Data'],
            ['label' => 'Produk & Layanan'],
        ]"
    >
        <x-slot:actions>
            @if($trashedCount > 0)
                <a href="{{ route('master.products.trash') }}"
                    class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Terhapus ({{ $trashedCount }})</span>
                </a>
            @endif
            <a href="{{ route('master.products.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Produk/Layanan</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter & Search Toolbar -->
    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('master.products.index') }}" class="flex flex-col lg:flex-row gap-3">
            <div class="flex-1 relative">
                <label for="filter-q" class="sr-only">Cari nama atau kode produk</label>
                <input
                    id="filter-q"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari berdasarkan nama atau kode produk..."
                    class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 lg:flex gap-3">
                <div class="w-full lg:w-48">
                    <label for="filter-category" class="sr-only">Filter kategori</label>
                    <select id="filter-category" name="category_id"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full lg:w-40">
                    <label for="filter-type" class="sr-only">Filter jenis item</label>
                    <select id="filter-type" name="type"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Jenis</option>
                        <option value="goods" {{ request('type') === 'goods' ? 'selected' : '' }}>Barang Fisik</option>
                        <option value="service" {{ request('type') === 'service' ? 'selected' : '' }}>Layanan Jasa</option>
                    </select>
                </div>

                <div class="w-full lg:w-36">
                    <label for="filter-status" class="sr-only">Filter status</label>
                    <select id="filter-status" name="status"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                    class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition cursor-pointer">
                    Terapkan
                </button>
                @if($isFiltered)
                    <a href="{{ route('master.products.index') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-ui.card>

    <!-- Table -->
    <x-ui.card padding="p-0">
        @if($products->isEmpty())
            @if($isFiltered)
                <x-ui.empty-state
                    type="filtered"
                    title="Produk atau layanan tidak ditemukan"
                    description="Tidak ada produk yang cocok dengan kata kunci atau filter yang dipilih. Atur ulang filter untuk menampilkan seluruh katalog."
                    :action-url="route('master.products.index')"
                    action-label="Reset Filter"
                />
            @else
                <x-ui.empty-state
                    type="empty"
                    title="Belum ada data produk atau layanan"
                    description="Mulai daftarkan barang dagang atau layanan jasa koperasi agar siap digunakan pada pencatatan persediaan dan Bon penjualan."
                    :action-url="route('master.products.create')"
                    action-label="Tambah Produk/Layanan"
                />
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Nama Produk / Layanan</th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Satuan</th>
                            <th class="px-5 py-3.5 text-center">Jenis Item</th>
                            <th class="px-5 py-3.5 text-center">Min. Stok</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $product->code ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                                    @if($product->description)
                                        <p class="text-xs text-slate-500 line-clamp-1 max-w-xs mt-0.5">{{ $product->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($product->category)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200/80">
                                            {{ $product->category->name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    {{ $product->unit->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if($product->isGoods())
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            Barang Fisik
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                            Layanan Jasa
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center font-mono text-xs tabular-nums text-slate-700 whitespace-nowrap">
                                    @if($product->isGoods())
                                        {{ $product->min_stock ?? 0 }} {{ $product->unit->symbol ?? $product->unit->name ?? '' }}
                                    @else
                                        <span class="text-slate-400 italic font-sans">Non-stok</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if($product->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('master.products.edit', $product) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 hover:bg-teal-50 border border-teal-200 transition">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('master.products.destroy', $product) }}" class="inline-block"
                                            data-confirm-modal
                                            data-confirm-title="Konfirmasi Hapus Produk"
                                            data-confirm-message="Apakah Anda yakin ingin menghapus produk '{{ $product->name }}'?"
                                            data-confirm-consequence="Data akan dipindahkan ke kotak sampah. Jika produk masih memiliki riwayat mutasi stok atau transaksi Bon, penghapusan akan ditolak otomatis oleh sistem."
                                            data-confirm-ok="Ya, Hapus"
                                            data-confirm-cancel="Batal"
                                            data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 hover:bg-rose-50 border border-rose-200 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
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
