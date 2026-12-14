@extends('layouts.appui')

@section('title')
    <title>Mutasi Stok Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Mutasi Stok Seragam"
            subtitle="Catat penambahan maupun penyesuaian stok barang seragam."
            icon="pe-7s-albums"
            :create-route="route('admin.seragam.stok-barang.create')"
            :create-policy-model="\App\Models\Admin\Seragam\StokBarang::class"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.stok-barang.index')"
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
                </x-seragam.filter-bar>

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Tanggal</th>
                                <th>Kode Ukuran</th>
                                <th>Barang &amp; Ukuran</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Mutasi Stok</th>
                                <th class="text-center">Stok Terkini</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stokLogs as $index => $item)
                                <tr>
                                    <td>{{ ($stokLogs->firstItem() ?? 1) + $index }}</td>
                                    <td>{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td><strong>{{ $item->barang_ukuran_id }}</strong></td>
                                    <td>
                                        {{ $item->barangUkuran?->barang?->nama_barang ?? '-' }}
                                        <span class="badge badge-secondary ml-1">{{ $item->barangUkuran?->ukuran ?? '-' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if ($item->barangUkuran?->barang)
                                            <x-seragam.status-badge :value="$item->barangUkuran->barang->unit" />
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $item->stok >= 0 ? 'badge-success' : 'badge-danger' }}">
                                            {{ $item->stok >= 0 ? '+' . $item->stok : $item->stok }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $item->barangUkuran?->stok ?? 0 }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :edit-route="route('admin.seragam.stok-barang.edit', $item)"
                                            :destroy-route="route('admin.seragam.stok-barang.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada catatan mutasi stok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$stokLogs" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

