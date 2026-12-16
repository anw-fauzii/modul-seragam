@php
    $browserPrint = (bool) ($isBrowserPrint ?? false);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $pesanan->id }}</title>
    <style>
        @page {
            @if ($browserPrint)
                size: 80mm auto;
            @endif
            margin: 4mm 4mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #000000;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 7.4pt;
            line-height: 1.28;
        }

        @if ($browserPrint)
            body {
                width: 72mm;
                margin: 12px auto;
            }
            .no-print-bar {
                display: flex;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 10px;
                padding-bottom: 8px;
                border-bottom: 1px solid #e2e8f0;
            }
            .no-print-btn {
                padding: 6px 12px;
                font-size: 11px;
                font-weight: 700;
                border-radius: 6px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #0f172a;
                cursor: pointer;
                text-decoration: none;
            }
            .no-print-btn.primary {
                background: #ea580c;
                border-color: #ea580c;
                color: #ffffff;
            }
            @media print {
                body {
                    width: 100%;
                    margin: 0;
                }
                .no-print-bar {
                    display: none !important;
                }
            }
        @endif

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }

        .receipt-header {
            text-align: center;
            padding-bottom: 5pt;
            border-bottom: 1pt dashed #000000;
            margin-bottom: 5pt;
        }

        .store-name {
            font-size: 9.2pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #000000;
        }

        .store-unit {
            font-size: 7.2pt;
            font-weight: bold;
            color: #000000;
            margin-top: 1pt;
        }

        .store-sub {
            font-size: 6.6pt;
            color: #000000;
            margin-top: 1pt;
        }

        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5pt;
        }

        table.meta-table td {
            padding: 1pt 0;
            font-size: 7pt;
            vertical-align: top;
            color: #000000;
        }

        table.meta-table td.meta-val {
            text-align: right;
            font-weight: bold;
        }

        .divider-dashed {
            border-top: 1pt dashed #000000;
            margin: 4pt 0;
        }

        .divider-solid {
            border-top: 1.2pt solid #000000;
            margin: 4pt 0;
        }

        .item-block {
            padding: 2.5pt 0;
            border-bottom: 0.5pt dotted #000000;
        }

        .item-name {
            font-size: 7.3pt;
            font-weight: bold;
            color: #000000;
        }

        table.item-sub-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1pt;
        }

        table.item-sub-table td {
            padding: 0;
            font-size: 6.9pt;
            color: #000000;
        }

        .item-disc {
            font-size: 6.4pt;
            color: #000000;
            margin-top: 0.5pt;
        }

        table.summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3pt;
        }

        table.summary-table td {
            padding: 1.2pt 0;
            font-size: 7.2pt;
            color: #000000;
        }

        .total-row td {
            padding-top: 3pt;
            font-size: 9pt;
            font-weight: bold;
            border-top: 1pt dashed #000000;
        }

        .retur-section {
            margin-top: 5pt;
            padding-top: 4pt;
            border-top: 1pt dashed #000000;
            font-size: 6.6pt;
        }

        .barcode-wrap {
            text-align: center;
            margin-top: 6pt;
            padding-top: 5pt;
            border-top: 1pt dashed #000000;
        }

        .barcode-wrap img {
            width: 48mm;
            height: 7.5mm;
            display: block;
            margin: 0 auto;
        }

        .barcode-text {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 6.8pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            margin-top: 1.5pt;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 5pt;
            font-size: 6.6pt;
            line-height: 1.3;
            color: #000000;
        }
    </style>
</head>
<body>
    @if ($browserPrint)
        <div class="no-print-bar">
            <a href="{{ route('admin.seragam.pesanan.show', $pesanan) }}" class="no-print-btn">&larr; Detail Pesanan</a>
            <button type="button" onclick="window.print()" class="no-print-btn primary">Cetak Struk 80mm</button>
        </div>
    @endif
    <div class="receipt-header">
        <div class="store-name">YAYASAN PRIMA INSANI</div>
        <div class="store-unit">UNIT SERAGAM SEKOLAH</div>
        <div class="store-sub">Struk Transaksi Pesanan Seragam</div>
    </div>

    <table class="meta-table">
        <tbody>
            <tr>
                <td>No. Invoice</td>
                <td class="meta-val mono">{{ $pesanan->id }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td class="meta-val">{{ $pesanan->created_at?->format('d/m/Y H:i') ?? ($printedAt ?? '-') }}</td>
            </tr>
            <tr>
                <td>Siswa</td>
                <td class="meta-val">{{ $pesanan->nama_siswa }} ({{ $pesanan->kelas }})</td>
            </tr>
            <tr>
                <td>Pemesan</td>
                <td class="meta-val">{{ $pesanan->nama_pemesan }}</td>
            </tr>
            <tr>
                <td>Petugas</td>
                <td class="meta-val">{{ $pesanan->user?->name ?? ($printedBy ?? 'Petugas') }}</td>
            </tr>
            <tr>
                <td>Status</td>
                <td class="meta-val">[{{ strtoupper($pesanan->status) }}]</td>
            </tr>
        </tbody>
    </table>

    <div class="divider-solid"></div>

    @foreach ($pesanan->details as $detail)
        @php
            $unit = $detail->barangUkuran?->barang?->unit ?? '-';
            $nama = $detail->barangUkuran?->barang?->nama_barang ?? '-';
            $ukuran = $detail->barangUkuran?->ukuran ?? '-';
            $qty = (int) $detail->kuantitas;
            $harga = (int) $detail->harga;
            $diskon = (int) ($detail->diskon ?? 0);
            $subtotal = (int) $detail->subtotal;
        @endphp
        <div class="item-block">
            <div class="item-name">[{{ $unit }}] {{ $nama }} (Uk. {{ $ukuran }})</div>
            <table class="item-sub-table">
                <tbody>
                    <tr>
                        <td>{{ $qty }} x Rp {{ number_format($harga, 0, ',', '.') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
            @if ($diskon > 0)
                <div class="item-disc">Diskon: Rp {{ number_format($diskon, 0, ',', '.') }}/pcs</div>
            @endif
        </div>
    @endforeach

    <table class="summary-table">
        <tbody>
            <tr>
                <td>Jumlah Item</td>
                <td class="text-right font-bold">{{ $pesanan->details->count() }} item ({{ $totalPcs }} pcs)</td>
            </tr>
            @if ($totalDiskon > 0)
                <tr>
                    <td>Total Diskon</td>
                    <td class="text-right font-bold">- Rp {{ number_format($totalDiskon, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td>TOTAL BAYAR</td>
                <td class="text-right">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if ($pesanan->returs->isNotEmpty())
        <div class="retur-section">
            <div class="font-bold">Catatan Retur:</div>
            @foreach ($pesanan->returs as $retur)
                <div>
                    &bull; {{ $retur->id }} ({{ $retur->created_at?->format('d/m/Y') ?? '-' }})
                    @foreach ($retur->details as $rDetail)
                        <div>
                            - {{ $rDetail->pesananDetail?->barangUkuran?->barang?->nama_barang ?? '-' }}
                            ({{ $rDetail->pesananDetail?->barangUkuran?->ukuran ?? '-' }}) &times;{{ $rDetail->kuantitas }}
                            @if ($rDetail->barangUkuran)
                                &rarr; {{ $rDetail->barangUkuran->ukuran }}
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($invoiceBarcodeUri))
        <div class="barcode-wrap">
            <img src="{{ $invoiceBarcodeUri }}" alt="Barcode {{ $pesanan->id }}">
            <div class="barcode-text">{{ $pesanan->id }}</div>
        </div>
    @endif

    <div class="receipt-footer">
        <div class="font-bold">Terima kasih atas kunjungan Anda</div>
        <div>Simpan struk ini sebagai bukti transaksi &amp; penukaran ukuran.</div>
    </div>

    @if ($browserPrint)
        <script>
            window.addEventListener('load', () => {
                if (window.top === window.self) {
                    setTimeout(() => {
                        window.focus();
                        window.print();
                    }, 180);
                }
            });
        </script>
    @endif
</body>
</html>

