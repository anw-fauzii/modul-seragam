@extends('layouts.appui')

@section('title')
    <title>Detail Barang - {{ $barang->nama_barang }}</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            :title="$barang->nama_barang"
            :subtitle="'Kode: ' . $barang->id"
            icon="pe-7s-box2"
            :back-route="route('admin.seragam.barang.index')"
        >
            <x-slot:actions>
                @can('create', \App\Models\Admin\Seragam\BarangUkuran::class)
                    <a href="{{ route('admin.seragam.barang-ukuran.create', ['barang_id' => $barang->id]) }}"
                        class="btn btn-success shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-plus-circle mr-1"></i> Tambah Ukuran
                    </a>
                @endcan
                @can('update', $barang)
                    <a href="{{ route('admin.seragam.barang.edit', $barang) }}"
                        class="btn btn-secondary shadow-sm" style="border-radius: 8px;">
                        <i class="fa fa-edit mr-1"></i> Edit Barang
                    </a>
                @endcan
            </x-slot:actions>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-header">Informasi Barang</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <div class="small text-muted">Kode Barang</div>
                        <strong>{{ $barang->id }}</strong>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="small text-muted">Unit</div>
                        <x-seragam.status-badge :value="$barang->unit" />
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="small text-muted">Kategori</div>
                        <strong>{{ $barang->kategori?->nama_kategori ?? '-' }}</strong>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="small text-muted">Supplier</div>
                        <strong>{{ $barang->supplier?->nama_supplier ?? '-' }}</strong>
                    </div>
                    <div class="col-md-8 mb-2">
                        <div class="small text-muted">Foto</div>
                        @if ($barang->foto)
                            <img src="{{ asset('storage/' . $barang->foto) }}" alt="{{ $barang->nama_barang }}"
                                class="rounded border mt-1" style="max-height: 120px; object-fit: cover;">
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card card mb-3">
            <div class="card-header">Daftar Ukuran &amp; Harga</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Kode Ukuran</th>
                                <th>Ukuran</th>
                                <th class="text-right">Harga Dasar</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-center">Stok</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barang->ukurans as $ukuran)
                                <tr>
                                    <td><strong>{{ $ukuran->id }}</strong></td>
                                    <td>{{ $ukuran->ukuran }}</td>
                                    <td class="text-right">Rp {{ number_format($ukuran->harga_dasar, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($ukuran->harga_jual, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($ukuran->diskon ?? 0, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ ($ukuran->stok ?? 0) > 0 ? 'badge-success' : 'badge-danger' }}">
                                            {{ $ukuran->stok ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$ukuran"
                                            :edit-route="route('admin.seragam.barang-ukuran.edit', $ukuran)"
                                            :destroy-route="route('admin.seragam.barang-ukuran.destroy', $ukuran)"
                                        >
                                            @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                                                <a href="{{ route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $ukuran->id]) }}"
                                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                                                    <i class="fa fa-cubes text-emerald-500" style="width: 14px;"></i>
                                                    <span>Mutasi Stok</span>
                                                </a>
                                            @endcan
                                        </x-seragam.resource-actions>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Belum ada ukuran terdaftar untuk barang ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

