@extends('layouts.app')

@section('title', 'Edit Produk / Layanan')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Produk / Layanan</h2>
            <p class="text-sm text-slate-500 mt-1">Perbarui informasi katalog: {{ $product->name }}</p>
        </div>
        <a href="{{ route('master.products.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="POST" action="{{ route('master.products.update', $product) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Jenis Item: Goods vs Service -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Jenis Item <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/30">
                        <input
                            type="radio"
                            name="type"
                            value="goods"
                            id="type_goods"
                            {{ old('type', $product->type) === 'goods' ? 'checked' : '' }}
                            class="w-4 h-4 text-teal-600 focus:ring-teal-500"
                            onchange="toggleProductType()"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Barang Fisik (Goods)</span>
                            <span class="block text-xs text-slate-500">Memiliki stok fisik & kartu persediaan</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-purple-500 has-[:checked]:bg-purple-50/30">
                        <input
                            type="radio"
                            name="type"
                            value="service"
                            id="type_service"
                            {{ old('type', $product->type) === 'service' ? 'checked' : '' }}
                            class="w-4 h-4 text-purple-600 focus:ring-purple-500"
                            onchange="toggleProductType()"
                        >
                        <div>
                            <span class="block text-sm font-semibold text-slate-900">Layanan Jasa (Service)</span>
                            <span class="block text-xs text-slate-500">Non-stok (misal: Fotocopy, Jilid)</span>
                        </div>
                    </label>
                </div>
                @error('type')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kode & Nama -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-1">
                    <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Kode Produk <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code', $product->code) }}"
                        placeholder="PRD-001"
                        class="w-full px-4 py-2.5 rounded-xl border @error('code') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    @error('code')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Nama Produk / Layanan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $product->name) }}"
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
                    <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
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
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="unit_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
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
                            <option value="{{ $unit->id }}" {{ old('unit_id', $product->unit_id) == $unit->id ? 'selected' : '' }}>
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
                <label for="min_stock" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Batas Minimum Stok <span class="text-rose-500">*</span>
                </label>
                <input
                    type="number"
                    name="min_stock"
                    id="min_stock"
                    value="{{ old('min_stock', $product->min_stock ?? 0) }}"
                    min="0"
                    class="w-full px-4 py-2.5 rounded-xl border @error('min_stock') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                <p class="text-xs text-slate-500 mt-1">Peringatan stok menipis akan muncul di dashboard jika stok berada di bawah batas ini.</p>
                @error('min_stock')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <!-- Service Notice Alert -->
            <div id="service_notice" class="hidden p-3.5 rounded-xl bg-purple-50 border border-purple-200 text-xs text-purple-700">
                <div class="flex items-center gap-2 font-semibold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Layanan Non-Inventori</span>
                </div>
                <p class="mt-1 text-purple-600">Item jenis layanan jasa tidak memiliki batas stok fisik dan dikecualikan dari kartu persediaan persediaan barang.</p>
            </div>

            <!-- Deskripsi -->
            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Keterangan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >{{ old('description', $product->description) }}</textarea>
                @error('description')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $product->is_active) ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-teal-600 border-slate-300 focus:ring-teal-500"
                    >
                    <span class="text-sm font-semibold text-slate-700">Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.products.index') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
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

