@extends('layouts.appui')

@section('title')
    <title>Ukuran &amp; Harga Barang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Ukuran & Harga Seragam"
            subtitle="Kelola varian ukuran, harga dasar, harga jual, diskon, dan stok barang."
            icon="pe-7s-ticket"
            :create-route="route('admin.seragam.barang-ukuran.create')"
            :create-policy-model="\App\Models\Admin\Seragam\BarangUkuran::class"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.barang-ukuran.index')"
                    search-placeholder="Cari kode ukuran, nama barang, atau ukuran..."
                >
                    <div style="min-width: 140px;">
                        <select name="unit" class="form-select">
                            <option value="">Semua Unit</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 200px;">
                        <select name="barang_id" class="form-select">
                            <option value="">Semua Barang</option>
                            @foreach ($options['barangs'] as $barang)
                                <option value="{{ $barang->id }}" @selected(request('barang_id') === $barang->id)>
                                    [{{ $barang->unit }}] {{ $barang->nama_barang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </x-seragam.filter-bar>

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode Ukuran</th>
                                <th>Barang</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-right">Harga Dasar</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-center">Stok</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ukurans as $index => $item)
                                <tr>
                                    <td>{{ ($ukurans->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->id }}</strong></td>
                                    <td>
                                        {{ $item->barang?->nama_barang ?? '-' }}
                                        <div class="small text-muted">{{ $item->barang?->kategori?->nama_kategori ?? '-' }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if ($item->barang)
                                            <x-seragam.status-badge :value="$item->barang->unit" />
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-center"><strong>{{ $item->ukuran }}</strong></td>
                                    <td class="text-right">Rp {{ number_format($item->harga_dasar, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</td>
                                    <td class="text-right">Rp {{ number_format($item->diskon ?? 0, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ ($item->stok ?? 0) > 0 ? 'badge-success' : 'badge-danger' }}">
                                            {{ $item->stok ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :edit-route="route('admin.seragam.barang-ukuran.edit', $item)"
                                            :destroy-route="route('admin.seragam.barang-ukuran.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data ukuran barang.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$ukurans" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

