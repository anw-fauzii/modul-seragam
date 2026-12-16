@php
    $preset = $paperPreset ?? '33x15-2';
    $cols = max(1, (int) ($paperCols ?? ($preset === 'a4' ? 3 : 1)));
    $isThermal = $isThermal ?? ($preset !== 'a4');
    $total = count($labels ?? []);

    $styleSpec = match ($preset) {
        '33x15-2', '33x15-3' => [
            'margin' => '0.6mm 1.5mm 0mm 1.5mm',
            'slot_pct' => $cols === 3 ? '32%' : '48.5%',
            'gap_pct' => $cols === 3 ? '2%' : '3%',
            'title_limit' => 19,
            'title_pt' => '4.6pt',
            'meta_pt' => '4.3pt',
            'bar_w' => '90%',
            'bar_h' => '5.0mm',
            'sku_pt' => '4.7pt',
            'gap_title' => '0.7pt',
            'gap_meta' => '1pt',
            'gap_sku' => '0.7pt',
        ],
        '33x19-2' => [
            'margin' => '0.9mm 1.5mm 0mm 1.5mm',
            'slot_pct' => '48.5%',
            'gap_pct' => '3%',
            'title_limit' => 21,
            'title_pt' => '5.2pt',
            'meta_pt' => '4.8pt',
            'bar_w' => '90%',
            'bar_h' => '7.0mm',
            'sku_pt' => '5.2pt',
            'gap_title' => '0.9pt',
            'gap_meta' => '1.3pt',
            'gap_sku' => '1pt',
        ],
        '40x30' => [
            'margin' => '1.2mm 2mm',
            'slot_pct' => '100%',
            'gap_pct' => '0',
            'title_limit' => 34,
            'title_pt' => '5.8pt',
            'meta_pt' => '5.6pt',
            'bar_w' => '34mm',
            'bar_h' => '8.5mm',
            'sku_pt' => '6.3pt',
            'gap_title' => '1pt',
            'gap_meta' => '1.5pt',
            'gap_sku' => '1pt',
        ],
        '58x40' => [
            'margin' => '2mm 3mm',
            'slot_pct' => '100%',
            'gap_pct' => '0',
            'title_limit' => 44,
            'title_pt' => '8pt',
            'meta_pt' => '7.5pt',
            'bar_w' => '50mm',
            'bar_h' => '13mm',
            'sku_pt' => '8.2pt',
            'gap_title' => '2pt',
            'gap_meta' => '2.5pt',
            'gap_sku' => '2pt',
        ],
        '100x50' => [
            'margin' => '3mm 4mm',
            'slot_pct' => '100%',
            'gap_pct' => '0',
            'title_limit' => 64,
            'title_pt' => '10.5pt',
            'meta_pt' => '9.2pt',
            'bar_w' => '86mm',
            'bar_h' => '16.5mm',
            'sku_pt' => '9.8pt',
            'gap_title' => '2.5pt',
            'gap_meta' => '3pt',
            'gap_sku' => '2.5pt',
        ],
        default => [
            'margin' => '1.2mm 2.5mm',
            'slot_pct' => '100%',
            'gap_pct' => '0',
            'title_limit' => 38,
            'title_pt' => '6.6pt',
            'meta_pt' => '6.3pt',
            'bar_w' => '43mm',
            'bar_h' => '8.8mm',
            'sku_pt' => '7.1pt',
            'gap_title' => '1pt',
            'gap_meta' => '1.8pt',
            'gap_sku' => '1.2pt',
        ],
    };

    $chunks = $total > 0 ? array_chunk($labels, $cols) : [];
    $chunkCount = count($chunks);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Barcode SKU ({{ strtoupper($preset) }})</title>
    <style>
        @page {
            margin: {{ $isThermal ? $styleSpec['margin'] : '10mm 10mm' }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #000000;
            font-family: "DejaVu Sans", sans-serif;
        }

        .empty-state {
            text-align: center;
            padding: 6pt 4pt;
            font-size: 6.5pt;
            color: #000000;
        }

        /* Mode Roll Thermal Polos (Xprinter XP-410B 1 / 2 / 3 Kolom) */
        .thermal-page {
            width: 100%;
            text-align: center;
        }

        .thermal-break {
            page-break-after: always;
        }

        table.thermal-row-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
            padding: 0;
        }

        td.thermal-slot {
            width: {{ $styleSpec['slot_pct'] }};
            padding: 0;
            vertical-align: top;
            text-align: center;
        }

        td.thermal-gap {
            width: {{ $styleSpec['gap_pct'] }};
            padding: 0;
        }

        .t-title {
            font-size: {{ $styleSpec['title_pt'] }};
            font-weight: bold;
            line-height: 1.05;
            color: #000000;
            margin: 0 0 {{ $styleSpec['gap_title'] }} 0;
        }

        .t-meta {
            font-size: {{ $styleSpec['meta_pt'] }};
            font-weight: bold;
            line-height: 1.05;
            color: #000000;
            margin: 0 0 {{ $styleSpec['gap_meta'] }} 0;
        }

        .t-bars {
            text-align: center;
            margin: 0;
            padding: 0;
        }

        .t-bars img {
            width: {{ $styleSpec['bar_w'] }};
            height: {{ $styleSpec['bar_h'] }};
            display: block;
            margin: 0 auto;
        }

        .t-sku {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: {{ $styleSpec['sku_pt'] }};
            font-weight: bold;
            letter-spacing: 0.4px;
            line-height: 1.05;
            color: #000000;
            margin: {{ $styleSpec['gap_sku'] }} 0 0 0;
        }

        /* Mode A4 Polos 3 Kolom */
        table.a4-plain-grid {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 6px 6px;
            margin: -6px;
        }

        table.a4-plain-grid tr {
            page-break-inside: avoid;
        }

        td.a4-plain-card {
            width: 33.33%;
            border: 0.75pt dashed #64748b;
            background-color: #ffffff;
            padding: 6px 7px;
            vertical-align: top;
            text-align: center;
        }

        td.a4-plain-empty {
            width: 33.33%;
            border: none;
        }

        .a4-title {
            font-size: 7.3pt;
            font-weight: bold;
            line-height: 1.2;
            color: #000000;
            margin-bottom: 2px;
        }

        .a4-meta {
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.2;
            color: #000000;
            margin-bottom: 3px;
        }

        .a4-bars img {
            width: 146pt;
            height: 29pt;
            display: block;
            margin: 0 auto;
        }

        .a4-sku {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.9px;
            color: #000000;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    @if ($total === 0)
        <div class="empty-state">
            Tidak ada varian ukuran barang untuk dicetak.
        </div>
    @elseif ($isThermal && $cols === 1)
        @foreach ($labels as $idx => $label)
            <div class="thermal-page{{ $idx < $total - 1 ? ' thermal-break' : '' }}">
                <div class="t-title">{{ \Illuminate\Support\Str::limit($label['nama_barang'], $styleSpec['title_limit']) }}</div>
                <div class="t-meta">
                    {{ $label['unit'] }} &bull; Uk. {{ $label['ukuran'] }}
                </div>
                <div class="t-bars">
                    <img src="{{ $label['barcode_uri'] }}" alt="Barcode {{ $label['sku'] }}">
                </div>
                <div class="t-sku">{{ $label['sku'] }}</div>
            </div>
        @endforeach
    @elseif ($isThermal)
        @foreach ($chunks as $chunkIdx => $rowLabels)
            <table class="thermal-row-table{{ $chunkIdx < $chunkCount - 1 ? ' thermal-break' : '' }}">
                <tbody>
                    <tr>
                        @for ($col = 0; $col < $cols; $col++)
                            @if ($col > 0)
                                <td class="thermal-gap"></td>
                            @endif
                            <td class="thermal-slot">
                                @if (isset($rowLabels[$col]))
                                    @php $label = $rowLabels[$col]; @endphp
                                    <div class="t-title">{{ \Illuminate\Support\Str::limit($label['nama_barang'], $styleSpec['title_limit'], '..') }}</div>
                                    <div class="t-meta">
                                        {{ $label['unit'] }} &bull; Uk. {{ $label['ukuran'] }}
                                    </div>
                                    <div class="t-bars">
                                        <img src="{{ $label['barcode_uri'] }}" alt="Barcode {{ $label['sku'] }}">
                                    </div>
                                    <div class="t-sku">{{ $label['sku'] }}</div>
                                @endif
                            </td>
                        @endfor
                    </tr>
                </tbody>
            </table>
        @endforeach
    @else
        <table class="a4-plain-grid">
            <tbody>
                @foreach ($chunks as $rowLabels)
                    <tr>
                        @foreach ($rowLabels as $label)
                            <td class="a4-plain-card">
                                <div class="a4-title">{{ \Illuminate\Support\Str::limit($label['nama_barang'], 42) }}</div>
                                <div class="a4-meta">
                                    {{ $label['unit'] }} &bull; Uk. {{ $label['ukuran'] }}
                                </div>
                                <div class="a4-bars">
                                    <img src="{{ $label['barcode_uri'] }}" alt="Barcode {{ $label['sku'] }}">
                                </div>
                                <div class="a4-sku">{{ $label['sku'] }}</div>
                            </td>
                        @endforeach
                        @for ($emptyIdx = count($rowLabels); $emptyIdx < 3; $emptyIdx++)
                            <td class="a4-plain-empty"></td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
