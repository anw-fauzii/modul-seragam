<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('pdf-title', 'Laporan Seragam Yayasan Prima Insani')</title>
    <style>
        @page {
            margin: 13mm 11mm 16mm 11mm;
            @bottom-left {
                content: "PION Seragam • Yayasan Prima Insani";
                font-family: "DejaVu Sans", sans-serif;
                font-size: 7.5pt;
                color: #64748b;
            }
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: "DejaVu Sans", sans-serif;
                font-size: 7.5pt;
                color: #64748b;
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8.2pt;
            line-height: 1.38;
            color: #1e293b;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #ea580c;
            margin-bottom: 10px;
            padding-bottom: 6px;
        }

        .kop-table td {
            vertical-align: middle;
            padding-bottom: 7px;
        }

        .kop-logo {
            max-height: 36px;
            width: auto;
        }

        .kop-org {
            font-size: 8pt;
            font-weight: bold;
            color: #ea580c;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .kop-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            margin: 1px 0 2px 0;
        }

        .kop-subtitle {
            font-size: 8pt;
            color: #475569;
        }

        .kop-meta {
            text-align: right;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.45;
        }

        .filter-strip {
            background-color: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 5px;
            padding: 5px 8px;
            margin-bottom: 10px;
            font-size: 7.6pt;
            color: #9a3412;
        }

        .kpi-grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }

        .kpi-cell {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 2.5px solid #ea580c;
            border-radius: 5px;
            padding: 6px 8px;
            vertical-align: top;
        }

        .kpi-label {
            font-size: 6.8pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 3px;
        }

        .kpi-value {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        .kpi-sub {
            font-size: 6.9pt;
            color: #64748b;
            margin-top: 2px;
        }

        .section-title {
            font-size: 9.2pt;
            font-weight: bold;
            color: #0f172a;
            margin: 10px 0 5px 0;
            padding-left: 6px;
            border-left: 3px solid #ea580c;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table.report-table thead {
            display: table-header-group;
        }

        table.report-table tr {
            page-break-inside: avoid;
        }

        table.report-table th {
            background-color: #fff7ed;
            color: #9a3412;
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.25px;
            padding: 5.5px 6px;
            border-top: 1px solid #fed7aa;
            border-bottom: 1.5px solid #ea580c;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            text-align: left;
        }

        table.report-table td {
            padding: 5px 6px;
            border: 1px solid #e2e8f0;
            font-size: 7.6pt;
            vertical-align: top;
        }

        table.report-table tbody tr:nth-child(even) {
            background-color: #fafbfd;
        }

        table.report-table tfoot th,
        table.report-table tfoot td {
            background-color: #fff7ed;
            color: #0f172a;
            font-weight: bold;
            font-size: 7.8pt;
            padding: 6px;
            border: 1px solid #fed7aa;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-muted { color: #64748b; font-size: 7pt; }
        .font-bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }

        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: bold;
        }
        .badge-success { background-color: #dcfce7; color: #166534; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        .badge-info { background-color: #e0f2fe; color: #075985; }
        .badge-secondary { background-color: #f1f5f9; color: #475569; }
        .badge-orange { background-color: #ffedd5; color: #9a3412; }

        .sign-table {
            width: 100%;
            margin-top: 14px;
            page-break-inside: avoid;
        }

        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8pt;
        }

        .sign-space {
            height: 44px;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
    @yield('pdf-css')
</head>
<body>
    <table class="kop-table">
        <tr>
            <td style="width: 68%;">
                <table style="border-collapse: collapse;">
                    <tr>
                        @if (! empty($logoDataUri))
                            <td style="padding-right: 10px; vertical-align: middle;">
                                <img src="{{ $logoDataUri }}" alt="Logo" class="kop-logo">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="kop-org">Yayasan Prima Insani &bull; Manajemen Seragam</div>
                            <div class="kop-title">@yield('pdf-heading', 'Laporan Sistem Seragam')</div>
                            <div class="kop-subtitle">@yield('pdf-subheading', '')</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="kop-meta" style="width: 32%;">
                <div><strong>Tanggal Cetak:</strong> {{ $printedAt ?? now()->format('d/m/Y H:i') }}</div>
                <div><strong>Dicetak Oleh:</strong> {{ $printedBy ?? (auth()->user()?->name ?? 'System') }}</div>
            </td>
        </tr>
    </table>

    @if (! empty($filterInfo))
        <div class="filter-strip">
            <strong>Filter Aktif:</strong>
            @foreach ($filterInfo as $label => $val)
                <span>{{ $label }}: <strong>{{ $val }}</strong></span>@if (! $loop->last) &nbsp;|&nbsp; @endif
            @endforeach
        </div>
    @endif

    @yield('pdf-content')
</body>
</html>

