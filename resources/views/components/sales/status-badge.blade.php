@props([
    'type' => 'status',
    'value' => null,
])

@php
    if ($type === 'billing') {
        $config = match ($value) {
            'unbilled' => [
                'classes' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot'     => 'bg-amber-500',
                'label'   => 'Unbilled',
            ],
            'partially_billed' => [
                'classes' => 'bg-sky-50 text-sky-700 border-sky-200',
                'dot'     => 'bg-sky-500',
                'label'   => 'Sebagian Ditagih',
            ],
            'billed' => [
                'classes' => 'bg-teal-50 text-teal-700 border-teal-200',
                'dot'     => 'bg-teal-500',
                'label'   => 'Billed',
            ],
            'non_billable' => [
                'classes' => 'bg-slate-100 text-slate-600 border-slate-200',
                'dot'     => 'bg-slate-400',
                'label'   => 'Non-Billable',
            ],
            default => [
                'classes' => 'bg-slate-100 text-slate-500 border-slate-200',
                'dot'     => 'bg-slate-400',
                'label'   => 'Belum Terbit',
            ],
        };
    } else {
        $config = match ($value) {
            'posted' => [
                'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot'     => 'bg-emerald-500',
                'label'   => 'Posted',
            ],
            'cancelled' => [
                'classes' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot'     => 'bg-rose-500',
                'label'   => 'Cancelled',
            ],
            default => [
                'classes' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot'     => 'bg-amber-500',
                'label'   => 'Draft',
            ],
        };
    }
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap ' . $config['classes']]) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $config['dot'] }}"></span>
    <span>{{ $config['label'] }}</span>
</span>
