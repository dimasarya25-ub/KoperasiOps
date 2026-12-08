@extends('layouts.app')

@section('title', 'Tambah Unit Kerja BNI')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <x-ui.page-header
        title="Tambah Unit Kerja BNI"
        description="Daftarkan divisi atau bagian pemesan baru di bawah kantor cabang BNI."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Unit Kerja BNI', 'url' => route('master.work-units.index')],
            ['label' => 'Tambah Baru'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('master.work-units.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($branches->isEmpty())
        <x-ui.alert type="warning" title="Belum Ada Cabang BNI Aktif">
            <p>
                Tambahkan kantor cabang BNI aktif terlebih dahulu sebelum membuat unit kerja.
                <a href="{{ route('master.branches.create') }}" class="font-semibold underline hover:text-amber-950">Tambah Cabang BNI</a>
            </p>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <form method="POST" action="{{ route('master.work-units.store') }}" class="space-y-6">
            @csrf

            <!-- Identitas Unit Kerja -->
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                    Identitas Unit Kerja
                </h2>

                <div>
                    <label for="branch_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Cabang BNI <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="branch_id"
                        id="branch_id"
                        required
                        class="w-full px-4 py-2.5 rounded-xl border @error('branch_id') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                        <option value="">-- Pilih Kantor Cabang BNI --</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-1">
                        <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kode Unit Kerja <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                        </label>
                        <input
                            type="text"
                            name="code"
                            id="code"
                            value="{{ old('code') }}"
                            placeholder="Contoh: FL, PMC-1"
                            class="w-full px-4 py-2.5 rounded-xl border @error('code') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                        >
                        @error('code')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Unit Kerja / Bagian <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            id="name"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Frontliner, PMC 1, PMC 2, Operasional"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border @error('name') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                        >
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Penanggung Jawab & Keterangan -->
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                    Penanggung Jawab &amp; Keterangan
                </h2>

                <div>
                    <label for="pic_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama PIC / Penanggung Jawab <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        name="pic_name"
                        id="pic_name"
                        value="{{ old('pic_name') }}"
                        placeholder="Contoh: Ibu Rina (Head Teller)"
                        class="w-full px-4 py-2.5 rounded-xl border @error('pic_name') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >
                    @error('pic_name')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Keterangan <span class="text-xs font-normal text-slate-400 normal-case">(Opsional)</span>
                    </label>
                    <textarea
                        name="description"
                        id="description"
                        rows="3"
                        placeholder="Catatan tambahan mengenai unit kerja ini..."
                        class="w-full px-4 py-2.5 rounded-xl border @error('description') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                    >{{ old('description') }}</textarea>
                    @error('description')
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
                        {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-teal-600 border-slate-300 focus:ring-teal-500"
                    >
                    <span class="text-sm font-semibold text-slate-700">Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.work-units.index') }}"
                    class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center min-h-[40px] px-6 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition cursor-pointer">
                    Simpan Unit Kerja
                </button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
