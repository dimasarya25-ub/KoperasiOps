@props([
    'value' => null,
    'nullLabel' => '—',
])

@php
    $formatted = $nullLabel;

    if ($value !== null && $value !== '') {
        $raw = trim((string) $value);
        $negative = str_starts_with($raw, '-');
        if ($negative) {
            $raw = substr($raw, 1);
        }

        $parts = explode('.', $raw, 2);
        $intPart = preg_replace('/\D/', '', $parts[0] ?? '0');
        $intPart = $intPart === '' ? '0' : (ltrim($intPart, '0') ?: '0');
        $decPart = str_pad(substr(preg_replace('/\D/', '', $parts[1] ?? ''), 0, 2), 2, '0', STR_PAD_RIGHT);

        $groupedInt = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $intPart);
        $prefix = $negative ? '-Rp ' : 'Rp ';
        $formatted = $prefix . $groupedInt . ',' . $decPart;
    }
@endphp

<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ $formatted }}</span>

