@props([
    'amount' => null,
    'fallback' => '—',
])

@php
    $formatted = $fallback;

    if ($amount !== null && $amount !== '') {
        $raw = trim((string) $amount);

        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $raw, $matches)) {
            $isNegative = $matches[1] === '-';
            $intPart = ltrim($matches[2], '0');
            $intPart = $intPart === '' ? '0' : $intPart;
            $decRaw = $matches[3] ?? '00';
            $decPart = substr(str_pad($decRaw, 2, '0', STR_PAD_RIGHT), 0, 2);

            $groupedInt = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $intPart);
            $formatted = ($isNegative ? '-Rp ' : 'Rp ') . $groupedInt . ',' . $decPart;
        } else {
            $formatted = $raw;
        }
    }
@endphp

<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>{{ $formatted }}</span>
