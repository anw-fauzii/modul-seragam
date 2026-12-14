@extends('layouts.appui')

@section('title')
    <title>Data Barang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Data Barang Seragam"
            subtitle="Kelola data master barang seragam dan perlengkapan per unit."
            icon="pe-7s-box2"
            :create-route="route('admin.seragam.barang.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Barang::class"
        >
            <button type="button" id="downloadStokPdfBtn"
                class="btn btn-danger shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-file-pdf mr-1"></i> Download PDF Stok
            </button>
        </x-seragam.page-header>

        <div class="main-card card mb-3">
            <div class="card-body">
                <form id="barangFilterForm" class="mb-3 pb-3 border-b border-slate-100">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div style="min-width: 165px;">
                            <select name="unit" class="form-select" data-searchable-select data-placeholder="Semua Unit">
                                <option value="">Semua Unit</option>
                                @foreach ($options['units'] as $unit)
                                    <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="min-width: 210px;">
                            <select name="kategori_id" class="form-select" data-searchable-select data-placeholder="Semua Kategori">
                                <option value="">Semua Kategori</option>
                                @foreach ($options['kategoris'] as $kategori)
                                    <option value="{{ $kategori->id }}" @selected(request('kategori_id') === $kategori->id)>
                                        {{ $kategori->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" data-dt-reset class="btn btn-secondary btn-sm px-3 py-2">
                            Reset Filter
                        </button>
                    </div>
                </form>

                <table class="mb-0 table table-hover table-striped" id="barangTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th class="text-center">Unit</th>
                            <th class="text-center">Varian Ukuran</th>
                            <th class="text-center">Total Stok</th>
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
            const table = window.initSeragamDataTable('#barangTable', {
                ajaxUrl: @js(route('admin.seragam.barang.data')),
                filterSelector: '#barangFilterForm',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'barang', name: 'barang' },
                    { data: 'kategori', orderable: false, searchable: false },
                    { data: 'supplier', orderable: false, searchable: false },
                    { data: 'unit', name: 'unit', className: 'text-center' },
                    { data: 'ukurans_count', name: 'ukurans_count', className: 'text-center' },
                    { data: 'total_stok', name: 'total_stok', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            document.getElementById('downloadStokPdfBtn')?.addEventListener('click', () => {
                window.downloadSeragamFilteredPdf(@js(route('admin.seragam.barang-ukuran.pdf')), '#barangFilterForm', table);
            });
        });
    </script>
@endsection
