@extends('layouts.appui')

@section('title')
    <title>Mutasi Stok Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Mutasi Stok Seragam"
            subtitle="Riwayat stok masuk, koreksi opname, keterangan sumber, dan restock massal per barang."
            icon="pe-7s-albums"
            :create-route="route('admin.seragam.stok-barang.create')"
            :create-policy-model="\App\Models\Admin\Seragam\StokBarang::class"
            create-label="RESTOCK / MUTASI STOK"
        >
            <a href="{{ route('admin.seragam.kartu-stok.index') }}"
                class="btn btn-secondary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-clipboard-list mr-1"></i> Kartu Stok
            </a>
            @can('viewAny', \App\Models\Admin\Seragam\StockOpname::class)
                <a href="{{ route('admin.seragam.stock-opname.index') }}"
                    class="btn btn-warning shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                    <i class="fa fa-balance-scale mr-1"></i> Stock Opname
                </a>
            @endcan
        </x-seragam.page-header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <x-seragam.kpi-card
                label="Total Catatan Mutasi"
                :value="number_format($stats['total_mutasi'], 0, ',', '.')"
                sublabel="Klik untuk tampilkan semua mutasi"
                icon="fa-history"
                color="sky"
                data-jenis-kpi=""
                style="cursor: pointer;"
            />
            <x-seragam.kpi-card
                label="Akumulasi Stok Masuk (+)"
                :value="'+' . number_format($stats['total_masuk'], 0, ',', '.') . ' pcs'"
                sublabel="Klik untuk filter mutasi masuk"
                icon="fa-arrow-circle-up"
                color="emerald"
                data-jenis-kpi="masuk"
                style="cursor: pointer;"
            />
            <x-seragam.kpi-card
                label="Akumulasi Koreksi Keluar (-)"
                :value="'-' . number_format($stats['total_keluar'], 0, ',', '.') . ' pcs'"
                sublabel="Klik untuk filter mutasi keluar"
                icon="fa-arrow-circle-down"
                color="rose"
                data-jenis-kpi="keluar"
                style="cursor: pointer;"
            />
        </div>

        <div class="main-card card mb-3">
            <div class="card-body">
                <form id="stokFilterForm" class="mb-3 pb-3 border-b border-slate-100">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div style="min-width: 165px;">
                            <select name="unit" class="form-select" data-searchable-select data-placeholder="Semua Unit">
                                <option value="">Semua Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="min-width: 215px;">
                            <select name="jenis" id="filterJenisMutasi" class="form-select" data-searchable-select data-placeholder="Semua Jenis Mutasi">
                                <option value="">Semua Jenis Mutasi</option>
                                <option value="masuk" @selected(request('jenis') === 'masuk')>Stok Masuk (+)</option>
                                <option value="keluar" @selected(request('jenis') === 'keluar')>Koreksi Keluar (-)</option>
                                @foreach (\App\Models\Admin\Seragam\StokBarang::JENIS_LABELS as $kode => $label)
                                    <option value="{{ $kode }}" @selected(request('jenis') === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" data-dt-reset class="btn btn-secondary btn-sm px-3 py-2">
                            Reset Filter
                        </button>
                    </div>
                </form>

                <table class="mb-0 table table-hover table-striped" id="stokTable">
                    <thead>
                        <tr>
                            <th style="width: 5%;" class="text-center">No</th>
                            <th>Waktu Catat</th>
                            <th>Kode SKU</th>
                            <th>Barang, Ukuran &amp; Keterangan</th>
                            <th class="text-center">Unit</th>
                            <th class="text-center">Jenis</th>
                            <th class="text-center">Perubahan</th>
                            <th class="text-center">Stok Aktual</th>
                            <th>Petugas</th>
                            <th style="width: 10%; text-align: center;">Aksi</th>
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
            const table = window.initSeragamDataTable('#stokTable', {
                ajaxUrl: @js(route('admin.seragam.stok-barang.data')),
                filterSelector: '#stokFilterForm',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'barang_ukuran_id', name: 'barang_ukuran_id' },
                    { data: 'barang_ukuran', orderable: false, searchable: false },
                    { data: 'unit', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'jenis', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'perubahan', name: 'perubahan', className: 'text-center' },
                    { data: 'stok_aktual', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'petugas', orderable: false, searchable: false },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            const jenisSelect = document.getElementById('filterJenisMutasi');
            document.querySelectorAll('[data-jenis-kpi]').forEach((card) => {
                card.addEventListener('click', () => {
                    if (!jenisSelect) return;
                    jenisSelect.value = card.dataset.jenisKpi || '';
                    jenisSelect.dispatchEvent(new Event('searchable-select:refresh'));
                    table?.ajax.reload();
                });
            });
        });
    </script>
@endsection
