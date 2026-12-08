@extends('layouts.app')

@section('title', 'Unit Kerja / Bagian BNI')

@section('content')
@php
    $isFiltered = request()->filled('q') || request()->filled('branch_id') || request()->filled('status');
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Unit Kerja / Bagian BNI"
        description="Daftar unit atau divisi kerja (misal: Frontliner, PMC 1, PMC 2, Operasional) pemakai barang/jasa."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Master Data'],
            ['label' => 'Unit Kerja BNI'],
        ]"
    >
        <x-slot:actions>
            @if($trashedCount > 0)
                <a href="{{ route('master.work-units.trash') }}"
                    class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Terhapus ({{ $trashedCount }})</span>
                </a>
            @endif
            <a href="{{ route('master.work-units.create') }}"
                class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Unit Kerja</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter & Search Toolbar -->
    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('master.work-units.index') }}" class="flex flex-col lg:flex-row gap-3">
            <div class="flex-1 relative">
                <label for="filter-q" class="sr-only">Cari nama unit kerja, kode, atau PIC</label>
                <input
                    id="filter-q"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari berdasarkan nama unit, kode, atau PIC..."
                    class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"
                >
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex gap-3">
                <div class="w-full lg:w-56">
                    <label for="filter-branch" class="sr-only">Filter cabang BNI</label>
                    <select id="filter-branch" name="branch_id"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                        <option value="">Semua Cabang BNI</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full lg:w-40">
                    <label for="filter-status" class="sr-only">Filter status unit kerja</label>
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
                    <a href="{{ route('master.work-units.index') }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-ui.card>

    <!-- Table -->
    <x-ui.card padding="p-0">
        @if($workUnits->isEmpty())
            @if($isFiltered)
                <x-ui.empty-state
                    type="filtered"
                    title="Unit kerja tidak ditemukan"
                    description="Tidak ada unit kerja yang cocok dengan kata kunci atau filter cabang/status yang dipilih."
                    :action-url="route('master.work-units.index')"
                    action-label="Reset Filter"
                />
            @else
                <x-ui.empty-state
                    type="empty"
                    title="Belum ada data unit kerja BNI"
                    description="Tambahkan unit atau bagian kerja di bawah cabang BNI agar dapat dipilih saat mencatat Bon penjualan."
                    :action-url="route('master.work-units.create')"
                    action-label="Tambah Unit Kerja"
                />
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Nama Unit Kerja</th>
                            <th class="px-5 py-3.5">Cabang BNI</th>
                            <th class="px-5 py-3.5">PIC / Narahubung</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($workUnits as $workUnit)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $workUnit->code ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $workUnit->name }}</p>
                                    @if($workUnit->description)
                                        <p class="text-xs text-slate-500 line-clamp-1 max-w-xs mt-0.5">{{ $workUnit->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-800 border border-slate-200/80">
                                        {{ $workUnit->branch->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    {{ $workUnit->pic_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if($workUnit->is_active)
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
                                        <a href="{{ route('master.work-units.edit', $workUnit) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 hover:bg-teal-50 border border-teal-200 transition">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('master.work-units.destroy', $workUnit) }}" class="inline-block"
                                            data-confirm-modal
                                            data-confirm-title="Konfirmasi Hapus Unit Kerja"
                                            data-confirm-message="Apakah Anda yakin ingin menghapus unit kerja '{{ $workUnit->name }}'?"
                                            data-confirm-consequence="Unit kerja akan dipindahkan ke kotak sampah dan tidak lagi muncul sebagai pilihan aktif pada pembuatan Bon baru."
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

        @if($workUnits->hasPages())
            <x-slot:footer>
                {{ $workUnits->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>
@endsection
