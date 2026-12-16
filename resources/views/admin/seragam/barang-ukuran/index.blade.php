@extends('layouts.appui')

@section('title')
    <title>Stok &amp; Harga Ukuran Seragam</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Stok &amp; Harga Ukuran Seragam"
            subtitle="Pantau ketersediaan stok per ukuran, margin harga, dan kondisi stok menipis."
            icon="pe-7s-graph2"
            :create-route="route('admin.seragam.barang-ukuran.create')"
            :create-policy-model="\App\Models\Admin\Seragam\BarangUkuran::class"
        >
            @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                <a href="{{ route('admin.seragam.stok-barang.create') }}"
                    class="btn btn-secondary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                    <i class="fa fa-cubes mr-1"></i> Restock Massal
                </a>
            @endcan
            <select id="barcodePaperSelect" class="form-select shadow-sm"
                style="width: auto; min-width: 215px; min-height: 36px; border-radius: 8px; font-size: 0.8rem;"
                aria-label="Ukuran Label Barcode">
                @foreach (\App\Services\Admin\Seragam\SeragamPdfReportService::barcodePaperLabels() as $paperKey => $paperLabel)
                    <option value="{{ $paperKey }}" @selected($paperKey === \App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER)>
                        {{ $paperLabel }}
                    </option>
                @endforeach
            </select>
            <button type="button" id="downloadBarcodePdfBtn"
                class="btn btn-outline-secondary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-barcode mr-1"></i> Cetak Barcode PDF
            </button>
            <button type="button" id="downloadStokPdfBtn"
                class="btn btn-danger shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-file-pdf mr-1"></i> Download PDF Stok
            </button>
        </x-seragam.page-header>

        <!-- Ringkasan KPI Stok & Nilai Aset -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-seragam.kpi-card
                label="Total Varian SKU"
                :value="number_format($stats['total_varian'], 0, ',', '.')"
                :sublabel="'Total stok fisik: ' . number_format($stats['total_stok'], 0, ',', '.') . ' pcs'"
                icon="fa-tags"
                color="sky"
                data-stok-kpi=""
                style="cursor: pointer;"
            />
            <x-seragam.kpi-card
                label="Stok Habis (0)"
                :value="number_format($stats['stok_habis'], 0, ',', '.')"
                sublabel="Klik untuk filter stok habis"
                icon="fa-exclamation-triangle"
                color="rose"
                data-stok-kpi="habis"
                style="cursor: pointer;"
            />
            <x-seragam.kpi-card
                label="Stok Menipis (1-5)"
                :value="number_format($stats['stok_menipis'], 0, ',', '.')"
                sublabel="Klik untuk filter stok menipis"
                icon="fa-clock"
                color="amber"
                data-stok-kpi="menipis"
                style="cursor: pointer;"
            />
            <x-seragam.kpi-card
                label="Nilai Aset Gudang"
                :value="'Rp ' . number_format($stats['nilai_aset'], 0, ',', '.')"
                :sublabel="'Potensi omzet: Rp ' . number_format($stats['potensi_omzet'], 0, ',', '.')"
                icon="fa-wallet"
                color="emerald"
            />
        </div>

        <div class="main-card card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.seragam.barang-ukuran.index', array_merge(request()->except('page'), ['view' => 'matrix'])) }}"
                        class="btn btn-sm {{ $viewMode === 'matrix' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <i class="fa fa-th-large mr-1"></i> Tampilan per Barang (Matriks)
                    </a>
                    <a href="{{ route('admin.seragam.barang-ukuran.index', array_merge(request()->except('page'), ['view' => 'detail'])) }}"
                        class="btn btn-sm {{ $viewMode === 'detail' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <i class="fa fa-list mr-1"></i> Tampilan Detail per SKU
                    </a>
                </div>
                <div class="small text-muted">
                    <span class="badge badge-danger mr-1">0</span> Habis
                    <span class="badge badge-warning mx-1">1-5</span> Menipis
                    <span class="badge badge-success ml-1">&gt;5</span> Aman
                </div>
            </div>

            <div class="card-body">
                <form id="ukuranFilterForm" class="mb-3 pb-3 border-b border-slate-100">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div style="min-width: 155px;">
                            <select name="unit" class="form-select" data-searchable-select data-placeholder="Semua Unit">
                                <option value="">Semua Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($viewMode === 'matrix')
                            <div style="min-width: 195px;">
                                <select name="kategori_id" class="form-select" data-searchable-select data-placeholder="Semua Kategori">
                                    <option value="">Semua Kategori</option>
                                    @foreach ($options['kategoris'] as $kategori)
                                        <option value="{{ $kategori->id }}" @selected(request('kategori_id') === $kategori->id)>
                                            {{ $kategori->nama_kategori }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div style="min-width: 240px;">
                                <select name="barang_id" class="form-select" data-searchable-select data-placeholder="Semua Barang">
                                    <option value="">Semua Barang</option>
                                    @foreach ($options['barangs'] as $barang)
                                        <option value="{{ $barang->id }}" @selected(request('barang_id') === $barang->id)>
                                            [{{ $barang->unit }}] {{ $barang->nama_barang }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div style="min-width: 190px;">
                            <select name="stok_status" id="filterStokStatus" class="form-select" data-searchable-select data-placeholder="Semua Kondisi Stok">
                                <option value="">Semua Kondisi Stok</option>
                                <option value="habis" @selected(request('stok_status') === 'habis')>Stok Habis (0)</option>
                                <option value="menipis" @selected(request('stok_status') === 'menipis')>Stok Menipis (1-5)</option>
                                <option value="aman" @selected(request('stok_status') === 'aman')>Stok Aman (&gt;5)</option>
                            </select>
                        </div>

                        <button type="button" data-dt-reset class="btn btn-secondary btn-sm px-3 py-2">
                            Reset Filter
                        </button>
                    </div>
                </form>

                @if ($viewMode === 'matrix')
                    <table class="mb-0 table table-hover table-striped" id="barangUkuranTable">
                        <thead>
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th style="width: 24%;">Barang</th>
                                <th class="text-center" style="width: 7%;">Unit</th>
                                <th style="width: 17%;">Harga Jual &amp; Margin</th>
                                <th style="width: 34%;">Matriks Ukuran &amp; Stok</th>
                                <th class="text-center" style="width: 7%;">Total</th>
                                <th class="text-center" style="width: 7%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <table class="mb-0 table table-hover table-striped" id="barangUkuranTable">
                        <thead>
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th>Kode SKU</th>
                                <th>Barang</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-right">Harga Dasar</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-right">Harga Bersih</th>
                                <th class="text-right">Margin</th>
                                <th class="text-center">Stok</th>
                                <th style="width: 10%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
    <x-seragam.barcode-print-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const viewMode = @js($viewMode);
            const columns = viewMode === 'matrix'
                ? [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'barang', name: 'barang' },
                    { data: 'unit', name: 'unit', className: 'text-center' },
                    { data: 'harga_margin', orderable: false, searchable: false },
                    { data: 'matriks_ukuran', orderable: false, searchable: false },
                    { data: 'total_stok', name: 'total_stok', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ]
                : [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'id', name: 'id' },
                    { data: 'barang', orderable: false, searchable: false },
                    { data: 'unit', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'ukuran', name: 'ukuran', className: 'text-center' },
                    { data: 'harga_dasar', name: 'harga_dasar', className: 'text-right' },
                    { data: 'harga_jual', name: 'harga_jual', className: 'text-right' },
                    { data: 'diskon', name: 'diskon', className: 'text-right' },
                    { data: 'harga_bersih', orderable: false, searchable: false, className: 'text-right' },
                    { data: 'margin', orderable: false, searchable: false, className: 'text-right' },
                    { data: 'stok', name: 'stok', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ];

            const table = window.initSeragamDataTable('#barangUkuranTable', {
                ajaxUrl: @js(route('admin.seragam.barang-ukuran.data')),
                filterSelector: '#ukuranFilterForm',
                columns,
            });

            const stokSelect = document.getElementById('filterStokStatus');
            document.querySelectorAll('[data-stok-kpi]').forEach((card) => {
                card.addEventListener('click', () => {
                    if (!stokSelect) return;
                    stokSelect.value = card.dataset.stokKpi || '';
                    stokSelect.dispatchEvent(new Event('searchable-select:refresh'));
                    table?.ajax.reload();
                });
            });

            document.getElementById('downloadStokPdfBtn')?.addEventListener('click', () => {
                window.downloadSeragamFilteredPdf(@js(route('admin.seragam.barang-ukuran.pdf')), '#ukuranFilterForm', table);
            });

            document.getElementById('downloadBarcodePdfBtn')?.addEventListener('click', () => {
                const paper = document.getElementById('barcodePaperSelect')?.value || @js(\App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER);
                const extraParams = {};
                const filterForm = document.getElementById('ukuranFilterForm');
                if (filterForm) {
                    for (const [key, value] of new FormData(filterForm).entries()) {
                        if (value !== '' && value !== null) {
                            extraParams[key] = String(value);
                        }
                    }
                }
                const searchQuery = table && typeof table.search === 'function' ? (table.search() || '').trim() : '';
                if (searchQuery !== '') {
                    extraParams.search = searchQuery;
                }

                window.openSeragamBarcodePrintModal({
                    url: @js(route('admin.seragam.barang-ukuran.barcode-pdf')),
                    title: 'Semua Ukuran Sesuai Filter Aktif',
                    paper,
                    extraParams,
                });
            });
        });
    </script>
@endsection
