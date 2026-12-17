@php
    $browserPrint = (bool) ($isBrowserPrint ?? false);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Tutup Kasir - {{ $periodeLabel }}</title>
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
            line-height: 1.3;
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

        .receipt-header {
            text-align: center;
            padding-bottom: 5pt;
            border-bottom: 1pt dashed #000000;
            margin-bottom: 5pt;
        }

        .store-name {
            font-size: 9.2pt;
            font-weight: bold;
            letter-spacing: 0.3pt;
            text-transform: uppercase;
        }

        .store-sub {
            font-size: 7pt;
            margin-top: 1pt;
        }

        .slip-title {
            font-size: 8.2pt;
            font-weight: bold;
            margin-top: 4pt;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
        }

        .meta-table,
        .summary-table,
        .sign-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table {
            padding-bottom: 5pt;
            border-bottom: 1pt dashed #000000;
            margin-bottom: 5pt;
        }

        .meta-table td {
            padding: 1.2pt 0;
            font-size: 7.2pt;
            vertical-align: top;
        }

        .meta-label {
            width: 28%;
        }

        .meta-sep {
            width: 4%;
            text-align: center;
        }

        .section-title {
            font-size: 7.4pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 3pt 0 2pt 0;
            border-bottom: 0.7pt solid #000000;
            margin-bottom: 3pt;
        }

        .summary-table {
            margin-bottom: 6pt;
            padding-bottom: 4pt;
            border-bottom: 1pt dashed #000000;
        }

        .summary-table td {
            padding: 1.8pt 0;
            font-size: 7.3pt;
            vertical-align: top;
        }

        .highlight-row td {
            font-size: 8.8pt;
            font-weight: bold;
            padding: 4pt 0;
            border-top: 1pt solid #000000;
            border-bottom: 1pt solid #000000;
        }

        .kasir-row td {
            border-bottom: 0.5pt dotted #000000;
            padding: 2.5pt 0;
        }

        .kasir-sub {
            font-size: 6.5pt;
        }

        .sign-table {
            margin-top: 8pt;
        }

        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 6.9pt;
            padding: 0 2pt;
        }

        .sign-space {
            height: 24pt;
        }

        .sign-line {
            border-top: 0.7pt solid #000000;
            width: 82%;
            margin: 0 auto 2pt auto;
        }

        .receipt-footer {
            margin-top: 7pt;
            padding-top: 4pt;
            border-top: 1pt dashed #000000;
            text-align: center;
            font-size: 6.7pt;
        }
    </style>
</head>
<body>
    @if ($browserPrint)
        <div class="no-print-bar">
            <button type="button" class="no-print-btn primary" onclick="window.print()">Cetak Tutup Kasir (80mm)</button>
            <a href="{{ route('admin.seragam.pesanan.tutup-kasir.pdf', array_filter(['dari' => $dari, 'sampai' => $sampai, 'user_id' => $user_id, 'format' => '80mm'])) }}" class="no-print-btn">Download PDF</a>
        </div>
    @endif

    <div class="receipt-header">
        <div class="store-name">Unit Seragam Sekolah</div>
        <div class="store-sub">SIPIT / Prima Insani</div>
        <div class="slip-title">Rekap Tutup Kasir Harian</div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode</td>
            <td class="meta-sep">:</td>
            <td class="font-bold">{{ $periodeLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kasir</td>
            <td class="meta-sep">:</td>
            <td>{{ $petugasLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Dicetak</td>
            <td class="meta-sep">:</td>
            <td>{{ now()->translatedFormat('d/m/Y H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="meta-label">Oleh</td>
            <td class="meta-sep">:</td>
            <td>{{ auth()->user()->name ?? 'Sistem' }}</td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Penjualan</div>
    <table class="summary-table">
        <tr>
            <td>Transaksi Lunas ({{ $summary['transaksi_lunas'] }}x)</td>
            <td class="text-right font-bold">Rp {{ number_format($summary['omzet_lunas'], 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Item Terjual Aktif</td>
            <td class="text-right font-bold">{{ number_format($summary['total_pcs_aktif'], 0, ',', '.') }} pcs</td>
        </tr>
        @if ($summary['total_diskon_lunas'] > 0)
            <tr>
                <td>Total Diskon (Lunas)</td>
                <td class="text-right">Rp {{ number_format($summary['total_diskon_lunas'], 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="highlight-row">
            <td>SETORAN LUNAS</td>
            <td class="text-right">Rp {{ number_format($summary['omzet_lunas'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="section-title">Rincian Status Pesanan</div>
    <table class="summary-table">
        @foreach (['Selesai', 'Pending', 'Retur', 'Gagal'] as $statusKey)
            @php
                $rowStat = $statusStats[$statusKey] ?? ['count' => 0, 'pcs' => 0, 'nominal' => 0];
            @endphp
            <tr>
                <td>{{ $statusKey }} ({{ $rowStat['count'] }} trx / {{ $rowStat['pcs'] }} pcs)</td>
                <td class="text-right">Rp {{ number_format($rowStat['nominal'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>

    @if ($kasirBreakdown->isNotEmpty())
        <div class="section-title">Performa Per Petugas Kasir</div>
        <table class="summary-table">
            @foreach ($kasirBreakdown as $kasir)
                <tr class="kasir-row">
                    <td>
                        <div class="font-bold">{{ $kasir['nama'] }}</div>
                        <div class="kasir-sub">Lunas: {{ $kasir['count_selesai'] }} &bull; Pending: {{ $kasir['count_pending'] }} &bull; {{ $kasir['pcs_aktif'] }} pcs</div>
                    </td>
                    <td class="text-right font-bold">
                        Rp {{ number_format($kasir['omzet_lunas'], 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </table>
    @else
        <div class="text-center" style="padding: 6pt 0; border-bottom: 1pt dashed #000000;">
            Tidak ada transaksi pada periode ini.
        </div>
    @endif

    <table class="sign-table">
        <tr>
            <td>
                <div>Kasir / Petugas</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div>(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</div>
            </td>
            <td>
                <div>Bendahara / Penerima</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div>(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</div>
            </td>
        </tr>
    </table>

    <div class="receipt-footer">
        <div>Lampiran serah terima uang kasir harian</div>
        <div>Kertas Thermal 80mm &bull; Unit Seragam Sekolah</div>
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

