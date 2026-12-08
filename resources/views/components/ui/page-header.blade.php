@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @if (!empty($breadcrumbs))
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
            @foreach ($breadcrumbs as $crumb)
                @if (!$loop->first)
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                @endif
                @if (!empty($crumb['url']) && !$loop->last)
                    <a href="{{ $crumb['url'] }}" class="hover:text-teal-700 transition font-medium">
                        {{ $crumb['label'] }}
                    </a>
                @else
                    <span class="{{ $loop->last ? 'text-slate-700 font-semibold' : '' }}">
                        {{ $crumb['label'] }}
                    </span>
                @endif
            @endforeach
        </nav>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $title }}</h1>
                @if ($badge)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                        {{ $badge }}
                    </span>
                @endif
            </div>
            @if ($description)
                <p class="text-sm text-slate-500 leading-relaxed">{{ $description }}</p>
            @endif
        </div>

        @if (isset($actions) || !$slot->isEmpty())
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{ $actions ?? $slot }}
            </div>
        @endif
    </div>
</div>

