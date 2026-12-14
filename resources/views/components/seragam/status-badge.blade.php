@props(['value'])

@php
    $classes = match ($value) {
        'Selesai', 'PG' => 'badge-success',
        'Pending', 'TK' => 'badge-warning',
        'Gagal' => 'badge-danger',
        'Retur', 'SD' => 'badge-info',
        default => 'badge-secondary',
    };
@endphp

<span class="badge {{ $classes }}">{{ $value }}</span>

