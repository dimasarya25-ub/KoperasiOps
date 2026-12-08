@extends('layouts.app')

@section('title', 'Unit Kerja BNI Terhapus')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Unit Kerja Terhapus (Kotak Sampah)"
        description="Daftar unit kerja yang telah di-soft delete. Anda dapat memulihkan (restore) data jika diperlukan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Unit Kerja BNI', 'url' => route('master.work-units.index')],
            ['label' => 'Kotak Sampah'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('master.work-units.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali ke Daftar
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card padding="p-0">
        @if($workUnits->isEmpty())
            <x-ui.empty-state
                type="empty"
                title="Kotak sampah unit kerja kosong"
                description="Tidak ada data unit kerja BNI yang berada di kotak sampah."
                :action-url="route('master.work-units.index')"
                action-label="Kembali ke Daftar Unit Kerja"
            />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Nama Unit Kerja</th>
                            <th class="px-5 py-3.5">Cabang BNI</th>
                            <th class="px-5 py-3.5">Dihapus Pada</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($workUnits as $workUnit)
                            <tr class="hover:bg-slate-50/60 transition bg-rose-50/20">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $workUnit->code ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
                                    {{ $workUnit->name }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    {{ $workUnit->branch->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-500 text-xs font-mono whitespace-nowrap">
                                    {{ $workUnit->deleted_at->format('d M Y H:i') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('master.work-units.restore', $workUnit->id) }}" class="inline-block"
                                        data-confirm-modal
                                        data-confirm-title="Konfirmasi Pulihkan Unit Kerja"
                                        data-confirm-message="Apakah Anda yakin ingin memulihkan unit kerja '{{ $workUnit->name }}'?"
                                        data-confirm-consequence="Unit kerja akan dikembalikan ke daftar aktif."
                                        data-confirm-ok="Ya, Pulihkan"
                                        data-confirm-cancel="Batal"
                                        data-confirm-variant="primary">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            <span>Pulihkan</span>
                                        </button>
                                    </form>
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
