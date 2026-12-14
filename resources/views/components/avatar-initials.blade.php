@props([
    'name' => 'Pegawai',
])

@php
    $bgGradients = [
        'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)',
        'linear-gradient(135deg, #10b981 0%, #047857 100%)',
        'linear-gradient(135deg, #f59e0b 0%, #b45309 100%)',
        'linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%)',
        'linear-gradient(135deg, #ec4899 0%, #be185d 100%)',
        'linear-gradient(135deg, #06b6d4 0%, #0e7490 100%)',
        'linear-gradient(135deg, #ea580c 0%, #c2410c 100%)',
    ];

    $namaClean = trim($name ?: 'Pegawai');
    $words = explode(' ', $namaClean);
    $initials = strtoupper(
        substr($words[0] ?? 'P', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : '')
    );
    $bgGrad = $bgGradients[crc32($namaClean) % count($bgGradients)];
@endphp

<div class="avatar-circle mr-3" style="background: {{ $bgGrad }}; width: 36px; height: 36px; font-size: 12px;">
    {{ $initials }}
</div>

