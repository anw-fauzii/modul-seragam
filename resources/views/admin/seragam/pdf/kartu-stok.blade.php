@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Kartu Stok SKU ' . $ukuran->id)
@section('pdf-heading', 'KARTU STOK BARANG SERAGAM (STOCK CARD)')
@section('pdf-subheading', ($ukuran->barang?->nama_barang ?? '-') . ' — Ukuran ' . $ukuran->ukuran . ' (' . $ukuran->id . ')')

@section('pdf-css')
    <style>
        table.ledger-table {
            table-layout: fixed;
            width: 100%;
        }
        table.ledger-table th,
        table.ledger-table td {
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: middle;
        }
        table.ledger-table tfoot th {
            text-transform: none;
        }
        .cur { white-space: nowrap; }
        table.ledger-table .badge { white-space: nowrap; }
    </style>
@endsection

@section('pdf-content')
    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Saldo Awal Periode</div>
                <div class="kpi-value">{{ number_format($summary['saldo_awal'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Unit: {{ $ukuran->barang?->unit ?? '-' }} &bull; {{ $ukuran->barang?->kategori?->nama_kategori ?? '-' }}</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Total Masuk (+)</div>
                <div class="kpi-value">+{{ number_format($summary['total_masuk'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Restock, retur masuk, opname lebih</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Total Keluar (-)</div>
                <div class="kpi-value">-{{ number_format($summary['total_keluar'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Penjualan, tukar retur, opname kurang</div>
            </td>
            <td class="kpi-cell" style="width: 28%;">
                <div class="kpi-label">Saldo Akhir / Stok Aktual</div>
                <div class="kpi-value">{{ number_format($summary['saldo_akhir'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Stok master saat ini: {{ number_format($summary['stok_aktual'], 0, ',', '.') }} pcs</div>
            </td>
        </tr>
    </table>

    <table class="report-table ledger-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 12%;">
            <col style="width: 17%;">
            <col style="width: 12%;">
            <col style="width: 28%;">
            <col style="width: 10%;">
            <col style="width: 6%;">
            <col style="width: 6%;">
            <col style="width: 5%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Waktu</th>
                <th>Sumber Aktivitas</th>
                <th>No. Referensi</th>
                <th>Keterangan / Siswa</th>
                <th>Petugas</th>
                <th class="text-center">Masuk</th>
                <th class="text-center">Keluar</th>
                <th class="text-center">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background-color: #f8fafc;">
                <td class="text-center">-</td>
                <td class="nowrap">{{ $filters['dari'] !== '' ? \Carbon\Carbon::parse($filters['dari'])->format('d/m/Y') : 'Awal' }}</td>
                <td><span class="badge badge-secondary">Saldo Awal</span></td>
                <td class="text-muted">-</td>
                <td class="font-bold">Saldo awal sebelum pergerakan periode ini</td>
                <td class="text-muted">-</td>
                <td class="text-center">-</td>
                <td class="text-center">-</td>
                <td class="text-center font-bold cur">{{ number_format($summary['saldo_awal'], 0, ',', '.') }}</td>
            </tr>
            @forelse ($entries as $idx => $entry)
                @php
                    $badgeClass = match ($entry['badge_color']) {
                        'success' => 'badge-success',
                        'warning' => 'badge-warning',
                        'danger' => 'badge-danger',
                        'info' => 'badge-info',
                        default => 'badge-secondary',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">{{ \Carbon\Carbon::parse($entry['trx_at'])->format('d/m/Y H:i') }}</td>
                    <td><span class="badge {{ $badgeClass }}">{{ $entry['sumber_label'] }}</span></td>
                    <td class="font-bold">{{ $entry['ref_code'] }}</td>
                    <td>{{ $entry['keterangan'] }}</td>
                    <td>{{ $entry['petugas'] }}</td>
                    <td class="text-center font-bold cur" style="color: #047857;">
                        {{ $entry['masuk'] > 0 ? '+' . number_format($entry['masuk'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-center font-bold cur" style="color: #be123c;">
                        {{ $entry['keluar'] > 0 ? '-' . number_format($entry['keluar'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-center font-bold cur">{{ number_format($entry['saldo_setelah'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted" style="padding: 14px;">
                        Tidak ada pergerakan stok tercatat pada rentang filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" class="text-right">TOTAL PERGERAKAN &amp; SALDO AKHIR</th>
                <th class="text-center cur">+{{ number_format($summary['total_masuk'], 0, ',', '.') }}</th>
                <th class="text-center cur">-{{ number_format($summary['total_keluar'], 0, ',', '.') }}</th>
                <th class="text-center cur">{{ number_format($summary['saldo_akhir'], 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>
@endsection
