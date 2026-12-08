@props([
    'type' => 'status',
    'value' => null,
])

@php
    $normalized = $value !== null ? strtolower((string) $value) : null;

    $styles = match ($type) {
        'payment' => match ($normalized) {
            'unpaid'         => 'bg-amber-50 text-amber-800 border-amber-200',
            'partially_paid' => 'bg-sky-50 text-sky-800 border-sky-200',
            'paid'           => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            default          => 'bg-slate-100 text-slate-600 border-slate-200',
        },
        default => match ($normalized) {
            'draft'     => 'bg-amber-50 text-amber-800 border-amber-200',
            'issued'    => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
            default     => 'bg-slate-100 text-slate-600 border-slate-200',
        },
    };

    $label = match ($type) {
        'payment' => match ($normalized) {
            'unpaid'         => 'Belum Dibayar',
            'partially_paid' => 'Dibayar Sebagian',
            'paid'           => 'Lunas',
            default          => 'Belum Terbit',
        },
        default => match ($normalized) {
            'draft'     => 'Draft',
            'issued'    => 'Terbit (Issued)',
            'cancelled' => 'Dibatalkan',
            default     => '—',
        },
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$styles}"]) }}>
    {{ $label }}
</span>

