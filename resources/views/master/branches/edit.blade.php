@extends('layouts.app')

@section('title', 'Edit Cabang BNI')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <x-ui.page-header
        title="Edit Cabang BNI"
        :description="'Perbarui informasi cabang: ' . $branch->name"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Cabang BNI', 'url' => route('master.branches.index')],
            ['label' => 'Edit'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('master.branches.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="POST" action="{{ route('master.branches.update', $branch) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Identitas Cabang -->
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                    Identitas Cabang
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-1">
                        <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kode Cabang <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                        </label>
                        <input
                            type="text"
                            name="code"
                            id="code"
                            value="{{ old('code', $branch->code) }}"
                            placeholder="Contoh: KCU-TA"
                            class="w-full px-4 py-2.5 rounded-xl border @error('code') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                        >
                        @error('code')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Cabang BNI <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            id="name"
                            value="{{ old('name', $branch->name) }}"
                            placeholder="Contoh: BNI KCU Tulungagung"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border @error('name') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                        >
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Kontak & Alamat -->
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                    Kontak &amp; Alamat
                </h2>

                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nomor Telepon <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        name="phone"
                        id="phone"
                        value="{{ old('phone', $branch->phone) }}"
                        placeholder="Contoh: (0355) 321xxx"
                        class="w-full px-4 py-2.5 rounded-xl border @error('phone') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    @error('phone')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="address" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Kantor Cabang <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <textarea
                        name="address"
                        id="address"
                        rows="3"
                        placeholder="Alamat lengkap kantor cabang BNI..."
                        class="w-full px-4 py-2.5 rounded-xl border @error('address') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >{{ old('address', $branch->address) }}</textarea>
                    @error('address')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-1">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $branch->is_active) ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-teal-600 border-slate-300 focus:ring-teal-500"
                    >
                    <span class="text-sm font-semibold text-slate-700">Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.branches.index') }}"
                    class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
