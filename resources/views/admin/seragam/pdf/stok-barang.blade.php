@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Laporan Matriks Stok & Valuasi Seragam')
@section('pdf-heading', 'LAPORAN MATRIKS STOK & HARGA SERAGAM')
@section('pdf-subheading', 'Rekapitulasi ketersediaan stok dalam format matriks ukuran per barang, rentang harga jual, margin, dan valuasi aset.')

@section('pdf-css')
    <style>
        .chip-legend {
            margin: 0 0 7px 0;
            padding: 4px 8px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 7.2pt;
            color: #475569;
            line-height: 1.4;
        }
        .legend-label {
            display: inline-block;
            vertical-align: middle;
            font-weight: bold;
            color: #334155;
            margin: 1.5px 6px 1.5px 0;
            padding: 1.5px 0;
            line-height: 1.15;
        }
        .size-chip {
            display: inline-block;
            vertical-align: middle;
            margin: 1.5px 3px 1.5px 0;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 6.9pt;
            font-weight: bold;
            white-space: nowrap;
            line-height: 1.15;
        }
        .chip-habis {
            background-color: #fff1f2;
            border: 1px solid #fecdd3;
            color: #be123c;
        }
        .chip-menipis {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .chip-aman {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
        }
        table.matrix-table {
            table-layout: fixed;
            width: 100%;
        }
        table.matrix-table th,
        table.matrix-table td {
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: middle;
        }
        table.matrix-table tfoot th {
            text-transform: none;
            font-size: 7.5pt;
        }
        table.matrix-table td.matrix-cell {
            padding: 4px 5px;
            line-height: 1.45;
        }
        .barang-name {
            font-weight: bold;
            color: #0f172a;
            font-size: 7.7pt;
            line-height: 1.25;
        }
        .barang-meta {
            color: #64748b;
            font-size: 6.7pt;
            margin-top: 2px;
        }
        .price-text {
            font-weight: bold;
            color: #0f172a;
            font-size: 7.5pt;
            line-height: 1.3;
        }
        .margin-text {
            color: #047857;
            font-size: 6.8pt;
            margin-top: 2px;
            line-height: 1.3;
        }
        .cur {
            white-space: nowrap;
        }
    </style>
@endsection

@section('pdf-content')
    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Total Barang &amp; Varian</div>
                <div class="kpi-value">{{ number_format($summary['total_barang'] ?? $barangs->count(), 0, ',', '.') }} Barang</div>
                <div class="kpi-sub">{{ number_format($summary['total_varian'], 0, ',', '.') }} varian ukuran &bull; {{ number_format($summary['total_stok'], 0, ',', '.') }} pcs</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Stok Habis &amp; Menipis</div>
                <div class="kpi-value">Habis: {{ $summary['stok_habis'] }} | Menipis: {{ $summary['stok_menipis'] }}</div>
                <div class="kpi-sub">Batas peringatan menipis: 1 s/d 5 pcs</div>
            </td>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Nilai Aset Modal (HPP)</div>
                <div class="kpi-value">Rp {{ number_format($summary['nilai_aset'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Akumulasi (stok &times; harga dasar)</div>
            </td>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Potensi Omzet &amp; Margin</div>
                <div class="kpi-value">Rp {{ number_format($summary['potensi_omzet'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Potensi laba: Rp {{ number_format($summary['potensi_laba'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <div class="chip-legend">
        <span class="legend-label">Keterangan Matriks:</span>
        <span class="size-chip chip-aman">Ukuran : &gt; 5 (Aman)</span>
        <span class="size-chip chip-menipis">Ukuran : 1-5 (Menipis)</span>
        <span class="size-chip chip-habis">Ukuran : 0 (Habis)</span>
    </div>

    <table class="report-table matrix-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 20%;">
            <col style="width: 5%;">
            <col style="width: 17%;">
            <col style="width: 35%;">
            <col style="width: 7%;">
            <col style="width: 12%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 20%;">Barang &amp; Kategori</th>
                <th class="text-center" style="width: 5%;">Unit</th>
                <th style="width: 17%;">Harga Jual &amp; Margin</th>
                <th style="width: 35%;">Matriks Ukuran &amp; Stok</th>
                <th class="text-center" style="width: 7%;">Total</th>
                <th class="text-right" style="width: 12%;">Nilai Aset</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($barangs as $idx => $barang)
                @php
                    $sortedUkurans = \App\Support\SeragamSize::sortCollection($barang->ukurans);
                    $rowSummary = \App\Support\SeragamSize::priceAndMarginSummary($sortedUkurans);
                    $unitBadgeClass = match ($barang->unit) {
                        'PG' => 'badge-success',
                        'TK' => 'badge-warning',
                        'SD' => 'badge-info',
                        default => 'badge-secondary',
                    };
                    $priceHtml = $rowSummary !== null
                        ? implode(' &ndash; ', array_map(
                            static fn (string $part): string => '<span class="cur">'.e(trim($part)).'</span>',
                            explode('–', $rowSummary['price_range'])
                        ))
                        : '';
                    $marginHtml = $rowSummary !== null
                        ? implode(' &ndash; ', array_map(
                            static fn (string $part): string => '<span class="cur">'.e(trim($part)).'</span>',
                            explode('–', $rowSummary['margin_range'])
                        ))
                        : '';
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <div class="barang-name">{{ $barang->nama_barang }}</div>
                        <div class="barang-meta">{{ $barang->id }} &bull; {{ $barang->kategori?->nama_kategori ?? '-' }}</div>
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $unitBadgeClass }}">{{ $barang->unit }}</span>
                    </td>
                    <td>
                        @if ($rowSummary !== null)
                            <div class="price-text">{!! $priceHtml !!}</div>
                            <div class="margin-text">Margin: {!! $marginHtml !!}</div>
                        @else
                            <span class="text-muted">Belum ada harga</span>
                        @endif
                    </td>
                    <td class="matrix-cell">
                        @if ($sortedUkurans->isNotEmpty())
                            @foreach ($sortedUkurans as $u)
                                @php
                                    $qty = (int) ($u->stok ?? 0);
                                    $chipClass = $qty <= 0 ? 'chip-habis' : ($qty <= 5 ? 'chip-menipis' : 'chip-aman');
                                @endphp
                                <span class="size-chip {{ $chipClass }}">{{ $u->ukuran }} : {{ $qty }}</span>
                            @endforeach
                        @else
                            <span class="text-muted">Belum ada varian ukuran</span>
                        @endif
                    </td>
                    <td class="text-center font-bold cur">
                        {{ number_format($rowSummary['total_stok'] ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-bold cur">
                        Rp {{ number_format($rowSummary['nilai_aset'] ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted" style="padding: 16px;">
                        Tidak ada data stok seragam yang sesuai dengan filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($barangs->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">
                        TOTAL KESELURUHAN ({{ number_format($summary['total_barang'] ?? $barangs->count(), 0, ',', '.') }} BARANG / {{ number_format($summary['total_varian'], 0, ',', '.') }} VARIAN)
                    </th>
                    <th class="text-center cur">{{ number_format($summary['total_stok'], 0, ',', '.') }}</th>
                    <th class="text-right cur">Rp {{ number_format($summary['nilai_aset'], 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
