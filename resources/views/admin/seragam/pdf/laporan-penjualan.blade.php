@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Laporan Penjualan & Laba Seragam')
@section('pdf-heading', 'LAPORAN PENJUALAN & LABA SERAGAM')
@section('pdf-subheading', 'Ringkasan omzet, estimasi HPP, margin keuntungan, peringkat produk terlaris, dan rincian transaksi.')

@section('pdf-content')
    @php
        $kpi = $overview['kpi'];
        $statusMap = $overview['status_breakdown'];
        $returStat = $overview['retur'];
        $unitChart = $overview['chart_unit'];
    @endphp

    <table class="kpi-grid-table">
        <tr>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Total Omzet Penjualan</div>
                <div class="kpi-value">Rp {{ number_format($kpi['total_omzet'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ number_format($kpi['total_pesanan'], 0, ',', '.') }} transaksi | Rata-rata Rp {{ number_format($kpi['rata_transaksi'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell" style="width: 26%;">
                <div class="kpi-label">Estimasi HPP &amp; Laba Kotor</div>
                <div class="kpi-value">Rp {{ number_format($kpi['estimasi_laba'], 0, ',', '.') }}</div>
                <div class="kpi-sub">HPP: Rp {{ number_format($kpi['total_hpp'], 0, ',', '.') }} | Margin: {{ $kpi['margin_persen'] }}%</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Volume Terjual &amp; Diskon</div>
                <div class="kpi-value">{{ number_format($kpi['total_qty'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Total diskon: Rp {{ number_format($kpi['total_diskon'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell" style="width: 24%;">
                <div class="kpi-label">Status &amp; Aktivitas Retur</div>
                <div class="kpi-value">Retur: {{ number_format($returStat['total_qty_retur'], 0, ',', '.') }} pcs</div>
                <div class="kpi-sub">Selesai: {{ $statusMap['Selesai']['jumlah'] }} | Pending: {{ $statusMap['Pending']['jumlah'] }} | Gagal: {{ $statusMap['Gagal']['jumlah'] }}</div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan per Unit & per Kategori berdampingan -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
        <tr>
            <td style="width: 42%; vertical-align: top; padding-right: 8px;">
                <div class="section-title">Performa Penjualan per Unit</div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th class="text-center">Qty Terjual</th>
                            <th class="text-right">Omzet</th>
                            <th class="text-right">Porsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $totalUnitOmzet = max(1, array_sum($unitChart['omzet'])); @endphp
                        @foreach ($unitChart['labels'] as $idx => $uLabel)
                            @php $uOmzet = (int) ($unitChart['omzet'][$idx] ?? 0); @endphp
                            <tr>
                                <td class="font-bold">Unit {{ $uLabel }}</td>
                                <td class="text-center">{{ number_format($unitChart['qty'][$idx] ?? 0, 0, ',', '.') }} pcs</td>
                                <td class="text-right nowrap">Rp {{ number_format($uOmzet, 0, ',', '.') }}</td>
                                <td class="text-right">{{ round(($uOmzet / $totalUnitOmzet) * 100, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 58%; vertical-align: top; padding-left: 8px;">
                <div class="section-title">Rekap Penjualan per Kategori</div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Terjual</th>
                            <th class="text-right">Omzet</th>
                            <th class="text-right">Est. Laba</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap['kategori'] as $kat)
                            <tr>
                                <td class="font-bold">{{ $kat['nama'] }}</td>
                                <td class="text-center">{{ number_format($kat['sisa_stok'], 0, ',', '.') }}</td>
                                <td class="text-center">{{ number_format($kat['qty_terjual'], 0, ',', '.') }} pcs</td>
                                <td class="text-right nowrap">Rp {{ number_format($kat['omzet'], 0, ',', '.') }}</td>
                                <td class="text-right nowrap">Rp {{ number_format($kat['estimasi_laba'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada data kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Top Produk Terlaris -->
    <div class="section-title">Produk &amp; Ukuran Terlaris (Top {{ $topProduks->count() }})</div>
    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 12%;">Kode SKU</th>
                <th style="width: 28%;">Barang &amp; Kategori</th>
                <th class="text-center" style="width: 6%;">Unit</th>
                <th class="text-center" style="width: 8%;">Ukuran</th>
                <th class="text-center" style="width: 10%;">Qty Terjual</th>
                <th class="text-right" style="width: 12%;">Omzet</th>
                <th class="text-right" style="width: 12%;">Est. Laba</th>
                <th class="text-center" style="width: 8%;">Sisa Stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($topProduks as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold nowrap">{{ $row->sku_id }}</td>
                    <td>
                        <div class="font-bold">{{ $row->nama_barang }}</div>
                        <div class="text-muted">{{ $row->nama_kategori ?? '-' }}</div>
                    </td>
                    <td class="text-center font-bold">{{ $row->unit }}</td>
                    <td class="text-center font-bold">{{ $row->ukuran }}</td>
                    <td class="text-center font-bold">{{ number_format((int) $row->qty_terjual, 0, ',', '.') }} pcs</td>
                    <td class="text-right nowrap">Rp {{ number_format((int) $row->omzet, 0, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format((int) $row->estimasi_laba, 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format((int) $row->sisa_stok, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted" style="padding: 12px;">
                        Belum ada data penjualan produk pada periode filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Rincian Transaksi Penjualan -->
    <div class="section-title">Rincian Transaksi Penjualan ({{ $pesanans->count() }} Transaksi)</div>
    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 13%;">Invoice &amp; Tanggal</th>
                <th style="width: 18%;">Siswa &amp; Pemesan</th>
                <th style="width: 7%;">Kelas</th>
                <th style="width: 30%;">Rincian Barang &amp; Ukuran</th>
                <th style="width: 10%;">Petugas</th>
                <th class="text-center" style="width: 7%;">Status</th>
                <th class="text-right" style="width: 11%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotalTransaksi = 0; @endphp
            @forelse ($pesanans as $idx => $pesanan)
                @php
                    $grandTotalTransaksi += (int) $pesanan->total_harga;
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
                    <td>
                        <div class="font-bold">{{ $pesanan->nama_siswa }}</div>
                        <div class="text-muted">Pemesan: {{ $pesanan->nama_pemesan }}</div>
                    </td>
                    <td>{{ $pesanan->kelas }}</td>
                    <td>
                        @foreach ($pesanan->details as $detail)
                            <div>
                                &bull; {{ $detail->barangUkuran?->barang?->nama_barang ?? '-' }}
                                ({{ $detail->barangUkuran?->ukuran ?? '-' }})
                                &times; {{ $detail->kuantitas }}
                                <span class="text-muted">— Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </td>
                    <td>{{ $pesanan->user?->name ?? '-' }}</td>
                    <td class="text-center"><span class="badge {{ $statusClass }}">{{ $pesanan->status }}</span></td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 12px;">
                        Tidak ada transaksi pesanan pada periode filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($pesanans->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="7" class="text-right">TOTAL NILAI TRANSAKSI</th>
                    <th class="text-right nowrap">Rp {{ number_format($grandTotalTransaksi, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        @endif
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div class="font-bold">Bagian Keuangan / Kepala Unit</div>
                <div class="sign-space"></div>
                <div>( ___________________________ )</div>
            </td>
            <td>
                <div>Garut, {{ now()->translatedFormat('d F Y') }}</div>
                <div class="font-bold">Bagian Seragam</div>
                <div class="sign-space"></div>
                <div>( {{ $printedBy ?? (auth()->user()?->name ?? '___________________________') }} )</div>
            </td>
        </tr>
    </table>
@endsection

