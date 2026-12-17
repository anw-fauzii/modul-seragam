@props([
    'id' => 'seragamReceiptScannerBox',
    'label' => 'Scan Barcode Struk Pembeli (Pelunasan & Retur 1-Detik)',
    'placeholder' => 'Scan barcode di bawah struk (contoh: INV-241128001) atau ketik nomor invoice lalu Enter...',
    'hint' => 'Scan struk kertas Iware 80mm untuk langsung melunasi pesanan Pending, cetak ulang struk, atau proses retur tanpa mencari manual.',
    'buttonLabel' => 'Cari Struk',
    'autofocus' => false,
])

<x-seragam.barcode-scanner
    :id="$id"
    :label="$label"
    :placeholder="$placeholder"
    :hint="$hint"
    :button-label="$buttonLabel"
    :autofocus="$autofocus"
/>

