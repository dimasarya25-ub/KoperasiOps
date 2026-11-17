@extends('layouts.app')

@section('title', 'Tambah Satuan')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Satuan</h2>
            <p class="text-sm text-slate-500 mt-1">Daftarkan satuan hitung baru untuk produk atau layanan.</p>
        </div>
        <a href="{{ route('master.units.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali
        </a>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="POST" action="{{ route('master.units.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Nama Satuan <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Pcs, Dus, Galon, Rim, Lembar"
                    required
                    class="w-full px-4 py-2.5 rounded-xl border @error('name') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                @error('name')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="symbol" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Simbol / Singkatan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                </label>
                <input
                    type="text"
                    name="symbol"
                    id="symbol"
                    value="{{ old('symbol') }}"
                    placeholder="Contoh: pcs, dus, gln, rim, lbr"
                    class="w-full px-4 py-2.5 rounded-xl border @error('symbol') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                @error('symbol')
                    <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Keterangan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="3"
                    placeholder="Catatan tambahan mengenai satuan ini..."
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >{{ old('description') }}</textarea>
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
                        {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-teal-600 border-slate-300 focus:ring-teal-500"
                    >
                    <span class="text-sm font-semibold text-slate-700">Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.units.index') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition">
                    Simpan Satuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

