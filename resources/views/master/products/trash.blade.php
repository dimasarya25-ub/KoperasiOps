@extends('layouts.app')

@section('title', 'Produk & Layanan Terhapus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="{{ route('master.products.index') }}" class="hover:text-teal-600 transition">Produk & Layanan</a>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Data Terhapus</span>
            </div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Produk & Layanan Terhapus (Kotak Sampah)</h2>
            <p class="text-sm text-slate-500 mt-1">Daftar produk atau jasa yang telah di-soft delete. Anda dapat memulihkan (restore) data jika diperlukan.</p>
        </div>
        <a href="{{ route('master.products.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali ke Daftar
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Produk</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4">Jenis</th>
                        <th class="px-6 py-4">Dihapus Pada</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50/60 transition bg-rose-50/20">
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-700">
                                {{ $product->code ?? '-' }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-900">
                                {{ $product->name }}
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ $product->category->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                @if($product->isGoods())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                        Barang
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                        Jasa
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-500 text-xs font-mono">
                                {{ $product->deleted_at->format('d M Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('master.products.restore', $product->id) }}" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin memulihkan produk ini?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Pulihkan</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada data produk yang berada di kotak sampah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

