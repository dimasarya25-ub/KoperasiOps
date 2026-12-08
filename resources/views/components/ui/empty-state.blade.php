@props([
    'type' => 'empty', // empty | not_found | filtered | prerequisite
    'title' => null,
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
    'secondaryUrl' => null,
    'secondaryLabel' => null,
])

@php
    $preset = match ($type) {
        'not_found' => [
            'title'       => 'Data tidak ditemukan',
            'description' => 'Data yang Anda cari tidak tersedia atau telah dihapus dari sistem.',
            'iconBg'      => 'bg-amber-50 text-amber-600 border-amber-200',
            'iconPath'    => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
        ],
        'filtered' => [
            'title'       => 'Tidak ada data yang sesuai filter',
            'description' => 'Coba ubah kata kunci pencarian atau atur ulang filter untuk melihat data lainnya.',
            'iconBg'      => 'bg-sky-50 text-sky-600 border-sky-200',
            'iconPath'    => 'M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z',
        ],
        'prerequisite' => [
            'title'       => 'Prasyarat data belum terpenuhi',
            'description' => 'Lengkapi data pendukung yang diperlukan terlebih dahulu sebelum melanjutkan proses ini.',
            'iconBg'      => 'bg-amber-50 text-amber-600 border-amber-200',
            'iconPath'    => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        ],
        default => [
            'title'       => 'Belum ada data tersedia',
            'description' => 'Belum ada catatan yang ditambahkan pada bagian ini.',
            'iconBg'      => 'bg-slate-100 text-slate-400 border-slate-200/80',
            'iconPath'    => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4',
        ],
    };

    $resolvedTitle = $title ?? $preset['title'];
    $resolvedDescription = $description ?? $preset['description'];
@endphp

<div {{ $attributes->merge(['class' => 'py-12 px-6 text-center']) }} data-empty-state="{{ $type }}">
    <div class="max-w-md mx-auto space-y-3.5">
        <div class="w-12 h-12 rounded-2xl border flex items-center justify-center mx-auto {{ $preset['iconBg'] }}">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $preset['iconPath'] }}" />
            </svg>
        </div>

        <div class="space-y-1.5">
            <p class="text-sm font-semibold text-slate-800">{{ $resolvedTitle }}</p>
            <p class="text-xs text-slate-500 leading-relaxed">{{ $resolvedDescription }}</p>
        </div>

        @if ($actionUrl || $secondaryUrl || isset($actions) || !$slot->isEmpty())
            <div class="pt-1 flex flex-wrap items-center justify-center gap-2.5">
                @if ($actionUrl && $actionLabel)
                    <a href="{{ $actionUrl }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold hover:bg-teal-700 transition">
                        {{ $actionLabel }}
                    </a>
                @endif
                @if ($secondaryUrl && $secondaryLabel)
                    <a href="{{ $secondaryUrl }}"
                        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                        {{ $secondaryLabel }}
                    </a>
                @endif
                {{ $actions ?? $slot }}
            </div>
        @endif
    </div>
</div>

