@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Laporan Daftar Pesanan Seragam')
@section('pdf-heading', 'LAPORAN DAFTAR TRANSAKSI PESANAN SERAGAM')
@section('pdf-subheading', 'Rekap transaksi pemesanan seragam siswa lengkap dengan rincian item dan status pembayaran.')

@section('pdf-content')
    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 25%;">
                <div class="kpi-label">Total Transaksi</div>
                <div class="kpi-value">{{ number_format($summary['total_transaksi'], 0, ',', '.') }} Transaksi</div>
                <div class="kpi-sub">Total item: {{ number_format($summary['total_qty'], 0, ',', '.') }} pcs</div>
            </td>
            <td class="kpi-cell" style="width: 30%;">
                <div class="kpi-label">Total Nominal Transaksi</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Akumulasi sesuai filter aktif</div>
            </td>
            <td class="kpi-cell" style="width: 45%;">
                <div class="kpi-label">Ringkasan Status Pesanan</div>
                <div class="kpi-value" style="font-size: 9pt;">
                    Selesai: {{ $summary['status_counts']['Selesai'] ?? 0 }}
                    &bull; Pending: {{ $summary['status_counts']['Pending'] ?? 0 }}
                    &bull; Retur: {{ $summary['status_counts']['Retur'] ?? 0 }}
                    &bull; Gagal: {{ $summary['status_counts']['Gagal'] ?? 0 }}
                </div>
                <div class="kpi-sub">Distribusi status transaksi pesanan</div>
            </td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 13%;">Invoice &amp; Waktu</th>
                <th style="width: 15%;">Nama Siswa</th>
                <th style="width: 13%;">Nama Pemesan</th>
                <th style="width: 7%;">Kelas</th>
                <th style="width: 26%;">Rincian Item</th>
                <th class="text-center" style="width: 7%;">Status</th>
                <th style="width: 6%;">Petugas</th>
                <th class="text-right" style="width: 9%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pesanans as $idx => $pesanan)
                @php
                    $statusClass = match ($pesanan->status) {
                        'Selesai' => 'badge-success',
                        'Pending' => 'badge-warning',
                        'Gagal' => 'badge-danger',
                        'Retur' => 'badge-info',
                        default => 'badge-secondary',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">
                        <div class="font-bold">{{ $pesanan->id }}</div>
                        <div class="text-muted">{{ $pesanan->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                    </td>
                    <td class="font-bold">{{ $pesanan->nama_siswa }}</td>
                    <td>{{ $pesanan->nama_pemesan }}</td>
                    <td>{{ $pesanan->kelas }}</td>
                    <td>
                        @foreach ($pesanan->details as $detail)
                            <div>
                                &bull; {{ $detail->barangUkuran?->barang?->nama_barang ?? '-' }}
                                ({{ $detail->barangUkuran?->ukuran ?? '-' }})
                                &times; {{ $detail->kuantitas }}
                            </div>
                        @endforeach
                    </td>
                    <td class="text-center"><span class="badge {{ $statusClass }}">{{ $pesanan->status }}</span></td>
                    <td>{{ $pesanan->user?->name ?? '-' }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted" style="padding: 14px;">
                        Tidak ada data pesanan seragam yang sesuai dengan filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($pesanans->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="8" class="text-right">TOTAL NILAI PENJUALAN</th>
                    <th class="text-right nowrap">Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection

