@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Berita Acara Stock Opname ' . $opname->id)
@section('pdf-heading', 'BERITA ACARA STOCK OPNAME GUDANG SERAGAM')
@section('pdf-subheading', 'Kode Dokumen: ' . $opname->id . ' • Tanggal Opname: ' . ($opname->tanggal_opname?->format('d/m/Y') ?? '-'))

@section('pdf-css')
    <style>
        table.opname-table {
            table-layout: fixed;
            width: 100%;
        }
        table.opname-table th,
        table.opname-table td {
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: middle;
        }
        table.opname-table tfoot th {
            text-transform: none;
        }
        .cur { white-space: nowrap; }
    </style>
@endsection

@section('pdf-content')
    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Dokumen &amp; Cakupan Unit</div>
                <div class="kpi-value">{{ $opname->id }}</div>
                <div class="kpi-sub">Cakupan: {{ $opname->unit }} &bull; Petugas: {{ $opname->user?->name ?? '-' }}</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Total SKU Diperiksa</div>
                <div class="kpi-value">{{ number_format($opname->total_sku, 0, ',', '.') }} SKU</div>
                <div class="kpi-sub">Tanggal opname: {{ $opname->tanggal_opname?->format('d/m/Y') ?? '-' }}</div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-label">Selisih Lebih (+)</div>
                <div class="kpi-value">+{{ number_format($opname->total_selisih_plus, 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Stok fisik melebihi catatan sistem</div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-label">Selisih Kurang (-)</div>
                <div class="kpi-value">-{{ number_format($opname->total_selisih_minus, 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Catatan: {{ $opname->catatan ?: '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="report-table opname-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 12%;">
            <col style="width: 24%;">
            <col style="width: 6%;">
            <col style="width: 9%;">
            <col style="width: 8%;">
            <col style="width: 8%;">
            <col style="width: 8%;">
            <col style="width: 9%;">
            <col style="width: 12%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Kode SKU</th>
                <th>Nama Barang &amp; Kategori</th>
                <th class="text-center">Unit</th>
                <th class="text-center">Ukuran</th>
                <th class="text-center">Sistem</th>
                <th class="text-center">Fisik</th>
                <th class="text-center">Selisih</th>
                <th class="text-center">Status</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($opname->details as $idx => $detail)
                @php
                    $barang = $detail->barangUkuran?->barang;
                    $selisih = (int) $detail->selisih;
                    $statusBadge = $selisih === 0 ? 'badge-success' : ($selisih > 0 ? 'badge-info' : 'badge-danger');
                    $statusLabel = $selisih === 0 ? 'Cocok' : ($selisih > 0 ? 'Lebih' : 'Kurang');
                    $unitBadge = match ($barang?->unit) {
                        'PG' => 'badge-success',
                        'TK' => 'badge-warning',
                        'SD' => 'badge-info',
                        default => 'badge-secondary',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ $detail->barang_ukuran_id }}</td>
                    <td>
                        <div class="font-bold">{{ $barang?->nama_barang ?? '-' }}</div>
                        <div class="text-muted">{{ $barang?->kategori?->nama_kategori ?? '-' }}</div>
                    </td>
                    <td class="text-center"><span class="badge {{ $unitBadge }}">{{ $barang?->unit ?? '-' }}</span></td>
                    <td class="text-center font-bold">{{ $detail->barangUkuran?->ukuran ?? '-' }}</td>
                    <td class="text-center cur">{{ number_format($detail->stok_sistem, 0, ',', '.') }}</td>
                    <td class="text-center font-bold cur">{{ number_format($detail->stok_fisik, 0, ',', '.') }}</td>
                    <td class="text-center font-bold cur">{{ $selisih > 0 ? '+' . $selisih : $selisih }}</td>
                    <td class="text-center"><span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span></td>
                    <td>{{ $detail->catatan ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted" style="padding: 14px;">
                        Tidak ada rincian item pada berita acara opname ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($opname->details->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">TOTAL KESELURUHAN</th>
                    <th class="text-center cur">{{ number_format($opname->details->sum('stok_sistem'), 0, ',', '.') }}</th>
                    <th class="text-center cur">{{ number_format($opname->details->sum('stok_fisik'), 0, ',', '.') }}</th>
                    <th class="text-center cur">
                        @php $net = (int) $opname->total_selisih_plus - (int) $opname->total_selisih_minus; @endphp
                        {{ $net > 0 ? '+' . $net : $net }}
                    </th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        @endif
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div class="font-bold">Kepala Unit / Keuangan Yayasan</div>
                <div class="sign-space"></div>
                <div>( ___________________________ )</div>
            </td>
            <td>
                <div>Garut, {{ ($opname->tanggal_opname ?? now())->translatedFormat('d F Y') }}</div>
                <div class="font-bold">Petugas Gudang / Bagian Seragam</div>
                <div class="sign-space"></div>
                <div>( {{ $opname->user?->name ?? ($printedBy ?? 'Petugas') }} )</div>
            </td>
        </tr>
    </table>
@endsection

