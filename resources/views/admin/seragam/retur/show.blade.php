@extends('layouts.appui')

@section('title')
    <title>Detail Retur - {{ $retur->id }}</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            :title="'Retur ' . $retur->id"
            :subtitle="'Pesanan: ' . $retur->pesanan_id"
            icon="pe-7s-refresh-2"
            :back-route="route('admin.seragam.retur.index')"
        >
            <x-slot:actions>
                @can('update', $retur)
                    <a href="{{ route('admin.seragam.retur.edit', $retur) }}"
                        class="btn btn-secondary shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-edit mr-1"></i> Edit Retur
                    </a>
                @endcan
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-header">Informasi Retur &amp; Pesanan</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kode Retur</div>
                        <strong>{{ $retur->id }}</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Kode Pesanan</div>
                        @if ($retur->pesanan)
                            <a href="{{ route('admin.seragam.pesanan.show', $retur->pesanan) }}"
                                class="font-weight-bold text-orange-600">
                                {{ $retur->pesanan_id }}
                            </a>
                        @else
                            <strong>{{ $retur->pesanan_id }}</strong>
                        @endif
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Siswa</div>
                        <strong>{{ $retur->pesanan?->nama_siswa ?? '-' }} ({{ $retur->pesanan?->kelas ?? '-' }})</strong>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="small text-muted">Tanggal Retur</div>
                        <strong>{{ $retur->created_at?->format('d/m/Y H:i') ?? '-' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card card mb-3">
            <div class="card-header">Rincian Item Retur</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Item Asal</th>
                                <th class="text-center">Kuantitas Retur</th>
                                <th>Barang &amp; Ukuran Pengganti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($retur->details as $index => $detail)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <strong>{{ $detail->pesananDetail?->barangUkuran?->barang?->nama_barang ?? '-' }}</strong>
                                        <span class="badge badge-secondary ml-1">
                                            {{ $detail->pesananDetail?->barangUkuran?->ukuran ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $detail->kuantitas }}</td>
                                    <td>
                                        @if ($detail->barangUkuran)
                                            <strong>{{ $detail->barangUkuran->barang?->nama_barang ?? '-' }}</strong>
                                            <span class="badge badge-success ml-1">{{ $detail->barangUkuran->ukuran }}</span>
                                        @else
                                            <span class="text-muted">Pengembalian tanpa pengganti</span>
                                        @endif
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

