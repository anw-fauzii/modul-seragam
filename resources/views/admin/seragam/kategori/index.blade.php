@extends('layouts.appui')

@section('title')
    <title>Kategori Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Kategori Seragam"
            subtitle="Kelola data master kategori barang seragam dan perlengkapan."
            icon="pe-7s-ribbon"
            :create-route="route('admin.seragam.kategori.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Kategori::class"
        />

        <div class="main-card card mb-3">
            <div class="card-body">
                <x-seragam.filter-bar
                    :action="route('admin.seragam.kategori.index')"
                    search-placeholder="Cari kode atau nama kategori..."
                />

                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode</th>
                                <th>Nama Kategori</th>
                                <th class="text-center">Jumlah Barang</th>
                                <th style="width: 15%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kategoris as $index => $item)
                                <tr>
                                    <td>{{ ($kategoris->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->id }}</strong></td>
                                    <td>{{ $item->nama_kategori }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $item->barangs_count ?? 0 }}</span>
                                    </td>
                                    <td class="text-center">
                                        <x-seragam.resource-actions
                                            :model="$item"
                                            :edit-route="route('admin.seragam.kategori.edit', $item)"
                                            :destroy-route="route('admin.seragam.kategori.destroy', $item)"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data kategori seragam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-seragam.pagination-info :paginator="$kategoris" />
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
@endsection

