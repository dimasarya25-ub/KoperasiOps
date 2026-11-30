@props([
    'title' => 'Belum ada transaksi Bon',
    'description' => 'Data transaksi Bon Unit Kerja BNI yang sesuai filter akan tampil di halaman ini.',
    'resetUrl' => null,
    'resetLabel' => 'Reset Filter',
])

<div {{ $attributes->merge(['class' => 'py-12 px-6 text-center']) }}>
    <div class="max-w-sm mx-auto space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto border border-slate-200/70">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
        </div>
        <div class="space-y-1">
            <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
            <p class="text-xs text-slate-500 leading-relaxed">{{ $description }}</p>
        </div>
        @if ($resetUrl)
            <div class="pt-1">
                <a href="{{ $resetUrl }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                    {{ $resetLabel }}
                </a>
            </div>
        @endif
    </div>
</div>
