@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $config = match ($type) {
        'success' => [
            'wrapper' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'icon'    => 'text-emerald-600',
            'path'    => 'M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z',
        ],
        'error' => [
            'wrapper' => 'bg-rose-50 border-rose-200 text-rose-800',
            'icon'    => 'text-rose-600',
            'path'    => 'M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z',
        ],
        'warning' => [
            'wrapper' => 'bg-amber-50 border-amber-200 text-amber-900',
            'icon'    => 'text-amber-600',
            'path'    => 'M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z',
        ],
        default => [
            'wrapper' => 'bg-sky-50 border-sky-200 text-sky-900',
            'icon'    => 'text-sky-600',
            'path'    => 'M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z',
        ],
    };
@endphp

<div data-ui-alert role="alert"
    {{ $attributes->merge(['class' => 'rounded-xl border p-4 text-sm flex items-start justify-between gap-3 ' . $config['wrapper']]) }}>
    <div class="flex items-start gap-3 min-w-0">
        <svg class="w-5 h-5 shrink-0 mt-0.5 {{ $config['icon'] }}" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="{{ $config['path'] }}" clip-rule="evenodd" />
        </svg>
        <div class="min-w-0 space-y-0.5">
            @if ($title)
                <p class="font-semibold">{{ $title }}</p>
            @endif
            <div>{{ $slot }}</div>
        </div>
    </div>

    @if ($dismissible)
        <button type="button"
            onclick="this.closest('[data-ui-alert]')?.remove()"
            aria-label="Tutup pemberitahuan"
            class="p-1 rounded-lg opacity-70 hover:opacity-100 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>

