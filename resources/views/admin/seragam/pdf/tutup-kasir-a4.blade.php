@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Berita Acara Tutup Kasir Harian Seragam')
@section('pdf-heading', 'REKAPITULASI TUTUP KASIR PENJUALAN SERAGAM')
@section('pdf-subheading', 'Arsip serah terima pendapatan kasir, ringkasan status pesanan, dan rekap item seragam.')

@section('pdf-content')
    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 30%;">
                <div class="kpi-label">Total Setoran Lunas (Selesai)</div>
                <div class="kpi-value">Rp {{ number_format($summary['omzet_lunas'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ number_format($summary['transaksi_lunas'], 0, ',', '.') }} transaksi lunas</div>
            </td>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-label">Piutang / Pending</div>
                <div class="kpi-value">Rp {{ number_format($summary['nominal_pending'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ number_format($summary['transaksi_pending'], 0, ',', '.') }} transaksi menunggu pelunasan</div>
            </td>
            <td class="kpi-cell" style="width: 22%;">
                <div class="kpi-label">Total Transaksi &amp; Item</div>
                <div class="kpi-value">{{ number_format($summary['total_transaksi'], 0, ',', '.') }} Trx</div>
                <div class="kpi-sub">{{ number_format($summary['total_pcs_aktif'], 0, ',', '.') }} pcs keluar aktif</div>
            </td>
            <td class="kpi-cell" style="width: 23%;">
                <div class="kpi-label">Retur &amp; Gagal</div>
                <div class="kpi-value" style="font-size: 9pt;">
                    Retur: {{ $summary['transaksi_retur'] }} &bull; Gagal: {{ $summary['transaksi_gagal'] }}
                </div>
                <div class="kpi-sub">Diskon lunas: Rp {{ number_format($summary['total_diskon_lunas'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Performa Per Petugas Kasir</div>
    <table class="report-table" style="margin-bottom: 12px;">
        <thead>
            <tr>
                <th style="width: 30%;">Petugas Kasir</th>
                <th class="text-center" style="width: 14%;">Total Trx</th>
                <th class="text-center" style="width: 14%;">Lunas</th>
                <th class="text-center" style="width: 14%;">Pending</th>
                <th class="text-center" style="width: 12%;">Total Pcs</th>
                <th class="text-right" style="width: 16%;">Setoran Lunas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kasirBreakdown as $kasir)
                <tr>
                    <td class="font-bold">{{ $kasir['nama'] }}</td>
                    <td class="text-center">{{ number_format($kasir['count_total'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format($kasir['count_selesai'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format($kasir['count_pending'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format($kasir['pcs_aktif'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($kasir['omzet_lunas'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted" style="padding: 12px;">
                        Tidak ada transaksi pada periode {{ $periodeLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Rekap Item Seragam (Lunas &amp; Pending)</div>
    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 15%;">Kode SKU</th>
                <th style="width: 34%;">Nama Seragam</th>
                <th class="text-center" style="width: 9%;">Unit</th>
                <th class="text-center" style="width: 9%;">Ukuran</th>
                <th class="text-center" style="width: 8%;">Qty Lunas</th>
                <th class="text-center" style="width: 8%;">Qty Pending</th>
                <th class="text-right" style="width: 12%;">Nominal Lunas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($itemSummary as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">{{ $item['kode_sku'] }}</td>
                    <td class="font-bold">{{ $item['nama_barang'] }}</td>
                    <td class="text-center">{{ $item['unit'] }}</td>
                    <td class="text-center">{{ $item['ukuran'] }}</td>
                    <td class="text-center font-bold">{{ number_format($item['qty_lunas'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format($item['qty_pending'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($item['nominal_lunas'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 12px;">
                        Belum ada rincian barang terjual atau pending pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div class="text-muted">Mengetahui,</div>
                <div class="font-bold">Bendahara / Keuangan</div>
                <div class="sign-space"></div>
                <div style="border-top: 1px solid #334155; width: 170px; margin: 0 auto 4px auto;"></div>
                <div>Nama &amp; Tanda Tangan</div>
            </td>
            <td>
                <div class="text-muted">Dibuat oleh,</div>
                <div class="font-bold">Petugas Kasir Seragam</div>
                <div class="sign-space"></div>
                <div style="border-top: 1px solid #334155; width: 170px; margin: 0 auto 4px auto;"></div>
                <div>{{ auth()->user()->name ?? 'Petugas Seragam' }}</div>
            </td>
        </tr>
    </table>
@endsection
