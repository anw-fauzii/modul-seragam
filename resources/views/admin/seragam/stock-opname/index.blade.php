@extends('layouts.appui')

@section('title')
    <title>Stock Opname Gudang Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Stock Opname Gudang"
            subtitle="Rekonsiliasi hasil hitung fisik gudang dengan stok sistem beserta berita acara PDF."
            icon="pe-7s-check"
            :create-route="route('admin.seragam.stock-opname.create')"
            :create-policy-model="\App\Models\Admin\Seragam\StockOpname::class"
            create-label="BUAT STOCK OPNAME"
        >
            <a href="{{ route('admin.seragam.kartu-stok.index') }}"
                class="btn btn-secondary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-clipboard-list mr-1"></i> Kartu Stok
            </a>
        </x-seragam.page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-seragam.kpi-card
                label="Berita Acara Opname"
                :value="number_format($stats['total_dokumen'], 0, ',', '.')"
                sublabel="Total dokumen rekonsiliasi gudang"
                icon="fa-file-alt"
                color="sky"
            />
            <x-seragam.kpi-card
                label="Total SKU Diperiksa"
                :value="number_format($stats['total_sku'], 0, ',', '.') . ' SKU'"
                sublabel="Akumulasi varian hasil hitung fisik"
                icon="fa-boxes"
                color="amber"
            />
            <x-seragam.kpi-card
                label="Akumulasi Selisih Lebih"
                :value="'+' . number_format($stats['total_plus'], 0, ',', '.') . ' pcs'"
                sublabel="Fisik gudang lebih banyak"
                icon="fa-plus-circle"
                color="emerald"
            />
            <x-seragam.kpi-card
                label="Akumulasi Selisih Kurang"
                :value="'-' . number_format($stats['total_minus'], 0, ',', '.') . ' pcs'"
                sublabel="Fisik gudang kurang dari sistem"
                icon="fa-minus-circle"
                color="rose"
            />
        </div>

        <div class="main-card card mb-3">
            <div class="card-body">
                <form id="opnameFilterForm" class="mb-3 pb-3 border-b border-slate-100">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div style="min-width: 190px;">
                            <select name="unit" class="form-select" data-searchable-select data-placeholder="Semua Cakupan Unit">
                                @foreach ($units as $unit)
                                    <option value="{{ $unit === 'Semua' ? '' : $unit }}">{{ $unit === 'Semua' ? 'Semua Cakupan Unit' : 'Unit ' . $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" data-dt-reset class="btn btn-secondary btn-sm px-3 py-2">
                            Reset Filter
                        </button>
                    </div>
                </form>

                <table class="mb-0 table table-hover table-striped" id="opnameTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Kode &amp; Tanggal</th>
                            <th class="text-center">Cakupan</th>
                            <th class="text-center">SKU Diperiksa</th>
                            <th class="text-center">Selisih (+/-)</th>
                            <th>Catatan</th>
                            <th>Petugas</th>
                            <th style="width: 11%; text-align: center;">Aksi</th>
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
            window.initSeragamDataTable('#opnameTable', {
                ajaxUrl: @js(route('admin.seragam.stock-opname.data')),
                filterSelector: '#opnameFilterForm',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'unit', name: 'unit', className: 'text-center' },
                    { data: 'total_sku', name: 'total_sku', className: 'text-center' },
                    { data: 'selisih', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'catatan', orderable: false, searchable: false },
                    { data: 'petugas', orderable: false, searchable: false },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });
        });
    </script>
@endsection

