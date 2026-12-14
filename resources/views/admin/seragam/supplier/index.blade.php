@extends('layouts.appui')

@section('title')
    <title>Supplier Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Supplier Seragam"
            subtitle="Kelola data supplier penyedia seragam dan perlengkapan."
            icon="pe-7s-users"
            :create-route="route('admin.seragam.supplier.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Supplier::class"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.supplier.index')"
                    search-placeholder="Cari kode, nama supplier, penanggung jawab, atau telepon..."
                />

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode</th>
                                <th>Nama Supplier</th>
                                <th>Penanggung Jawab</th>
                                <th>Telepon</th>
                                <th>Alamat</th>
                                <th class="text-center">Barang</th>
                                <th style="width: 15%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($suppliers as $index => $item)
                                <tr>
                                    <td>{{ ($suppliers->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->id }}</strong></td>
                                    <td>{{ $item->nama_supplier }}</td>
                                    <td>{{ $item->penanggung_jawab ?: '-' }}</td>
                                    <td>{{ $item->telepon ?: '-' }}</td>
                                    <td>{{ $item->alamat }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $item->barangs_count ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :edit-route="route('admin.seragam.supplier.edit', $item)"
                                            :destroy-route="route('admin.seragam.supplier.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data supplier seragam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$suppliers" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

