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
                <table class="mb-0 table table-hover table-striped" id="supplierTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode</th>
                            <th>Nama Supplier</th>
                            <th>Penanggung Jawab</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th class="text-center">Barang</th>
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
            window.initSeragamDataTable('#supplierTable', {
                ajaxUrl: @js(route('admin.seragam.supplier.data')),
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'nama_supplier', name: 'nama_supplier' },
                    { data: 'penanggung_jawab', name: 'penanggung_jawab' },
                    { data: 'telepon', name: 'telepon' },
                    { data: 'alamat', name: 'alamat' },
                    { data: 'barangs_count', name: 'barangs_count', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });
        });
    </script>
@endsection
