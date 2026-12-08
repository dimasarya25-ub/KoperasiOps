@extends('layouts.app')

@section('title', 'Tambah Produk & Layanan')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <x-ui.page-header
        title="Tambah Produk / Layanan"
        description="Daftarkan barang persediaan fisik atau layanan jasa baru ke dalam katalog."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Produk & Layanan', 'url' => route('master.products.index')],
            ['label' => 'Tambah Baru'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('master.products.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($categories->isEmpty() || $units->isEmpty())
        <x-ui.alert type="warning" title="Prasyarat Master Data Belum Lengkap">
            <p>
                Untuk menambahkan produk baru, pastikan kategori dan satuan aktif sudah tersedia.
                @if($categories->isEmpty())
                    <a href="{{ route('master.categories.create') }}" class="font-semibold underline hover:text-amber-950">Tambah Kategori</a>
                @endif
                @if($categories->isEmpty() && $units->isEmpty()) · @endif
                @if($units->isEmpty())
                    <a href="{{ route('master.units.create') }}" class="font-semibold underline hover:text-amber-950">Tambah Satuan</a>
                @endif
            </p>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <form method="POST" action="{{ route('master.products.store') }}" class="space-y-6">
            @csrf

            <!-- Jenis Item: Goods vs Service -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Jenis Item <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/40">
                        <input
                            type="radio"
                            name="type"
                            value="goods"
                            id="type_goods"
                            {{ old('type', 'goods') === 'goods' ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 text-teal-600 focus:ring-teal-500"
                            onchange="toggleProductType()"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Barang Fisik (Goods)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Memiliki stok fisik &amp; kartu persediaan</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-purple-500 has-[:checked]:bg-purple-50/40">
                        <input
                            type="radio"
                            name="type"
                            value="service"
                            id="type_service"
                            {{ old('type') === 'service' ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 text-purple-600 focus:ring-purple-500"
                            onchange="toggleProductType()"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Layanan Jasa (Service)</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Non-stok (misal: Fotocopy, Jilid)</span>
                        </div>
                    </label>
                </div>
                @error('type')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kode & Nama -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                <div class="sm:col-span-1">
                    <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kode Produk <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code') }}"
                        placeholder="PRD-001"
                        class="w-full px-4 py-2.5 rounded-xl border @error('code') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    @error('code')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Produk / Layanan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name') }}"
                        placeholder="Contoh: Aqua Galon 19L, Jasa Fotocopy A4"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border @error('name') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Kategori & Satuan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="category_id"
                        id="category_id"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border @error('category_id') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="unit_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Satuan Dasar <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="unit_id"
                        id="unit_id"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border @error('unit_id') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                        <option value="">-- Pilih Satuan --</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->symbol ?? $unit->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('unit_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Minimum Stock (Goods Only) -->
            <div id="min_stock_container">
                <label for="min_stock" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Batas Minimum Stok <span class="text-rose-500">*</span>
                </label>
                <input
                    type="number"
                    name="min_stock"
                    id="min_stock"
                    value="{{ old('min_stock', '0') }}"
                    min="0"
                    class="w-full px-4 py-2.5 rounded-xl border @error('min_stock') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                <p class="text-xs text-slate-500 mt-1.5">Peringatan stok menipis akan muncul di halaman Ringkasan Stok jika saldo berada di bawah batas ini.</p>
                @error('min_stock')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Service Notice Alert -->
            <div id="service_notice" class="hidden p-3.5 rounded-xl bg-purple-50 border border-purple-200 text-xs text-purple-800">
                <div class="flex items-center gap-2 font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Layanan Non-Inventori</span>
                </div>
                <p class="mt-1 text-purple-700">Item jenis layanan jasa tidak memiliki batas stok fisik dan dikecualikan dari kartu persediaan barang.</p>
            </div>

            <!-- Deskripsi -->
            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Keterangan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    placeholder="Spesifikasi barang atau ketentuan layanan jasa..."
                    class="w-full px-4 py-2.5 rounded-xl border @error('description') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-1">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-teal-600 border-slate-300 focus:ring-teal-500"
                    >
                    <span class="text-sm font-semibold text-slate-700">Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.products.index') }}"
                    class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer">
                    Simpan Produk
                </button>
            </div>
        </form>
    </x-ui.card>
</div>

<script>
    function toggleProductType() {
        const isService = document.getElementById('type_service').checked;
        const minStockContainer = document.getElementById('min_stock_container');
        const minStockInput = document.getElementById('min_stock');
        const serviceNotice = document.getElementById('service_notice');

        if (isService) {
            minStockContainer.classList.add('hidden');
            minStockInput.removeAttribute('required');
            minStockInput.value = '';
            serviceNotice.classList.remove('hidden');
        } else {
            minStockContainer.classList.remove('hidden');
            minStockInput.setAttribute('required', 'required');
            if (!minStockInput.value) {
                minStockInput.value = '0';
            }
            serviceNotice.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', toggleProductType);
</script>
@endsection
