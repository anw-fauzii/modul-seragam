@extends('layouts.appui')

@section('title')
    <title>Berita Acara Stock Opname - {{ $opname->id }}</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            :title="'Stock Opname ' . $opname->id"
            :subtitle="'Tanggal: ' . ($opname->tanggal_opname?->format('d/m/Y') ?? '-') . ' • Cakupan: ' . $opname->unit"
            icon="pe-7s-check"
            :back-route="route('admin.seragam.stock-opname.index')"
        >
            <x-slot:actions>
                <a href="{{ route('admin.seragam.stock-opname.pdf', $opname) }}"
                    class="btn btn-danger shadow-sm" style="border-radius: 8px;">
                    <i class="fa fa-file-pdf mr-1"></i> Cetak Berita Acara PDF
                </a>
                @can('delete', $opname)
                    <form method="POST" action="{{ route('admin.seragam.stock-opname.destroy', $opname) }}" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-outline-danger shadow-sm delete-button" style="border-radius: 8px;">
                            <i class="fa fa-undo mr-1"></i> Batalkan Opname
                        </button>
                    </form>
                @endcan
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-seragam.kpi-card
                label="Total SKU Diperiksa"
                :value="number_format($opname->total_sku, 0, ',', '.') . ' SKU'"
                :sublabel="'Petugas: ' . ($opname->user?->name ?? '-')"
                icon="fa-boxes"
                color="sky"
            />
            <x-seragam.kpi-card
                label="Total Sistem vs Fisik"
                :value="number_format($opname->details->sum('stok_sistem'), 0, ',', '.') . ' / ' . number_format($opname->details->sum('stok_fisik'), 0, ',', '.')"
                sublabel="Perbandingan akumulasi unit"
                icon="fa-balance-scale"
                color="amber"
            />
            <x-seragam.kpi-card
                label="Selisih Lebih (+)"
                :value="'+' . number_format($opname->total_selisih_plus, 0, ',', '.') . ' pcs'"
                sublabel="Stok fisik lebih dari sistem"
                icon="fa-arrow-circle-up"
                color="emerald"
            />
            <x-seragam.kpi-card
                label="Selisih Kurang (-)"
                :value="'-' . number_format($opname->total_selisih_minus, 0, ',', '.') . ' pcs'"
                :sublabel="'Catatan: ' . ($opname->catatan ?: '-')"
                icon="fa-arrow-circle-down"
                color="rose"
            />
        </div>

        <div class="main-card card mb-3">
            <div class="card-header">Rincian Pemeriksaan Fisik per SKU</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode SKU</th>
                                <th>Nama Barang &amp; Kategori</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-center">Stok Sistem</th>
                                <th class="text-center">Stok Fisik</th>
                                <th class="text-center">Selisih</th>
                                <th class="text-center">Status</th>
                                <th>Catatan</th>
                                <th class="text-center">Kartu Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opname->details as $index => $detail)
                                @php
                                    $barang = $detail->barangUkuran?->barang;
                                    $selisih = (int) $detail->selisih;
                                    $statusColor = $selisih === 0 ? 'success' : ($selisih > 0 ? 'info' : 'danger');
                                    $statusText = $selisih === 0 ? 'Cocok' : ($selisih > 0 ? 'Lebih' : 'Kurang');
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><strong>{{ $detail->barang_ukuran_id }}</strong></td>
                                    <td>
                                        <div class="font-weight-bold text-slate-800">{{ $barang?->nama_barang ?? '-' }}</div>
                                        <div class="small text-muted">{{ $barang?->kategori?->nama_kategori ?? '-' }}</div>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.status-badge :value="$barang?->unit ?? '-'" />
                                    </td>
                                    <td class="text-center">
                                        {!! \App\Support\SeragamHtml::badge($detail->barangUkuran?->ukuran ?? '-', 'secondary') !!}
                                    </td>
                                    <td class="text-center">{{ number_format($detail->stok_sistem, 0, ',', '.') }}</td>
                                    <td class="text-center font-weight-bold">{{ number_format($detail->stok_fisik, 0, ',', '.') }}</td>
                                    <td class="text-center font-weight-bold">{{ $selisih > 0 ? '+' . $selisih : $selisih }}</td>
                                    <td class="text-center">
                                        {!! \App\Support\SeragamHtml::badge($statusText, $statusColor) !!}
                                    </td>
                                    <td>{{ $detail->catatan ?: '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.seragam.kartu-stok.index', ['barang_ukuran_id' => $detail->barang_ukuran_id]) }}"
                                            class="btn btn-sm btn-outline-primary px-2 py-1" style="white-space: nowrap;">
                                            <i class="fa fa-clipboard-list mr-1"></i> Kartu Stok
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
