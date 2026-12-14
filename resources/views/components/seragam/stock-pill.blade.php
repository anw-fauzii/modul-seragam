@props([
    'stok' => 0,
    'label' => null,
])

@php
    $qty = (int) ($stok ?? 0);
    $badgeClass = $qty <= 0
        ? 'badge-danger'
        : ($qty <= 5 ? 'badge-warning' : 'badge-success');
@endphp

<span {{ $attributes->merge(['class' => "badge {$badgeClass}"]) }}>
    @if ($label !== null)
        {{ $label }}: {{ $qty }}
    @else
        {{ $qty }}
    @endif
</span>

