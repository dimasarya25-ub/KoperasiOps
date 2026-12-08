@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-5 sm:p-6',
    'headerPadding' => 'px-5 sm:px-6 py-4',
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden']) }}>
    @if ($title || isset($headerActions))
        <div class="{{ $headerPadding }} border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $description }}</p>
                @endif
            </div>
            @isset($headerActions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 sm:px-6 py-3.5 bg-slate-50/80 border-t border-slate-100">
            {{ $footer }}
        </div>
    @endisset
</div>

