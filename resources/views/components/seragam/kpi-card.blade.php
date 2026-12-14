@props([
    'label',
    'value',
    'sublabel' => null,
    'icon' => 'fa-cubes',
    'color' => 'orange',
    'href' => null,
    'valueId' => null,
    'sublabelId' => null,
])

@php
    $palette = match ($color) {
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'ring' => 'border-emerald-200/80'],
        'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'ring' => 'border-amber-200/80'],
        'rose' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-600', 'ring' => 'border-rose-200/80'],
        'sky' => ['bg' => 'bg-sky-50', 'text' => 'text-sky-600', 'ring' => 'border-sky-200/80'],
        default => ['bg' => 'bg-orange-50', 'text' => 'text-orange-600', 'ring' => 'border-orange-200/80'],
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "block card seragam-kpi-card border {$palette['ring']} hover:shadow-md transition-all text-decoration-none"]) }}>
@else
    <div {{ $attributes->merge(['class' => "card seragam-kpi-card border {$palette['ring']}"]) }}>
@endif
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <div class="font-weight-bold text-uppercase text-muted"
                style="font-size: 0.7rem; letter-spacing: 0.04em; line-height: 1.35;">
                {{ $label }}
            </div>
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $palette['bg'] }} {{ $palette['text'] }}">
                <i class="fa {{ $icon }}" style="font-size: 0.95rem;"></i>
            </div>
        </div>

        <div @if ($valueId) id="{{ $valueId }}" @endif
            class="font-weight-bold text-slate-900"
            style="font-size: 1.25rem; line-height: 1.25; letter-spacing: -0.015em; white-space: nowrap;">
            {{ $value }}
        </div>

        @if ($sublabel !== null || $sublabelId !== null)
            <div @if ($sublabelId) id="{{ $sublabelId }}" @endif
                class="text-muted mt-2 pt-2 border-t border-slate-100"
                style="font-size: 0.75rem; line-height: 1.4;">
                {{ $sublabel }}
            </div>
        @endif
@if ($href)
    </a>
@else
    </div>
@endif
