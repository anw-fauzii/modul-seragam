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
                <table class="mb-0 table table-hover table-striped" id="kategoriTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode</th>
                            <th>Nama Kategori</th>
                            <th class="text-center">Jumlah Barang</th>
                            <th style="width: 15%; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initSeragamDataTable('#kategoriTable', {
                ajaxUrl: @js(route('admin.seragam.kategori.data')),
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'nama_kategori', name: 'nama_kategori' },
                    { data: 'barangs_count', name: 'barangs_count', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });
        });
    </script>
@endsection
