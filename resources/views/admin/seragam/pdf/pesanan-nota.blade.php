@extends('admin.seragam.pdf._layout')

@section('pdf-title', 'Nota Pesanan ' . $pesanan->id)
@section('pdf-heading', 'NOTA PEMESANAN SERAGAM')
@section('pdf-subheading', 'Kode Invoice: ' . $pesanan->id)

@section('pdf-content')
    @php
        $statusClass = match ($pesanan->status) {
            'Selesai' => 'badge-success',
            'Pending' => 'badge-warning',
            'Gagal' => 'badge-danger',
            'Retur' => 'badge-info',
            default => 'badge-secondary',
        };
    @endphp

    <table class="report-table" style="margin-bottom: 12px;">
        <tbody>
            <tr>
                <td style="width: 50%; padding: 8px 10px;">
                    <div><strong>Nama Siswa:</strong> {{ $pesanan->nama_siswa }}</div>
                    <div><strong>Nama Pemesan:</strong> {{ $pesanan->nama_pemesan }}</div>
                    <div><strong>Kelas:</strong> {{ $pesanan->kelas }}</div>
                </td>
                <td style="width: 50%; padding: 8px 10px;">
                    <div><strong>Kode Invoice:</strong> {{ $pesanan->id }}</div>
                    <div><strong>Waktu Transaksi:</strong> {{ $pesanan->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                    <div><strong>Petugas:</strong> {{ $pesanan->user?->name ?? '-' }} &nbsp;|&nbsp; <strong>Status:</strong> <span class="badge {{ $statusClass }}">{{ $pesanan->status }}</span></div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Rincian Item Seragam</div>
    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 15%;">Kode SKU</th>
                <th style="width: 30%;">Nama Barang</th>
                <th class="text-center" style="width: 10%;">Ukuran</th>
                <th class="text-center" style="width: 7%;">Qty</th>
                <th class="text-right" style="width: 11%;">Harga</th>
                <th class="text-right" style="width: 10%;">Diskon</th>
                <th class="text-right" style="width: 12%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pesanan->details as $idx => $detail)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ $detail->barang_ukuran_id }}</td>
                    <td>{{ $detail->barangUkuran?->barang?->nama_barang ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $detail->barangUkuran?->ukuran ?? '-' }}</td>
                    <td class="text-center">{{ $detail->kuantitas }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($detail->harga, 0, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($detail->diskon, 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7" class="text-right">TOTAL PEMBAYARAN</th>
                <th class="text-right nowrap" style="font-size: 9pt;">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    @if ($pesanan->returs->isNotEmpty())
        <div class="section-title">Catatan Retur Terkait</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Kode Retur</th>
                    <th>Tanggal</th>
                    <th>Rincian Item Diretur &amp; Pengganti</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pesanan->returs as $retur)
                    <tr>
                        <td class="font-bold">{{ $retur->id }}</td>
                        <td>{{ $retur->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>
                            @foreach ($retur->details as $rDetail)
                                <div>
                                    &bull; {{ $rDetail->pesananDetail?->barangUkuran?->barang?->nama_barang ?? '-' }}
                                    ({{ $rDetail->pesananDetail?->barangUkuran?->ukuran ?? '-' }}) &times; {{ $rDetail->kuantitas }}
                                    @if ($rDetail->barangUkuran)
                                        &rarr; Diganti {{ $rDetail->barangUkuran->barang?->nama_barang ?? '-' }} ({{ $rDetail->barangUkuran->ukuran }})
                                    @endif
                                </div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="sign-table">
        <tr>
            <td>
                <div>Pemesan / Orang Tua,</div>
                <div class="sign-space"></div>
                <div>( {{ $pesanan->nama_pemesan }} )</div>
            </td>
            <td>
                <div>Petugas Seragam,</div>
                <div class="sign-space"></div>
                <div>( {{ $pesanan->user?->name ?? ($printedBy ?? 'Petugas') }} )</div>
            </td>
        </tr>
    </table>
@endsection

