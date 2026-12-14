@extends('layouts.appui')

@section('title')
    <title>Statistik &amp; Analitik Seragam</title>
@endsection

@section('content')
    @php
        $f = $overview['filters'];
        $kpi = $overview['kpi'];
        $statusMap = $overview['status_breakdown'];
        $returStat = $overview['retur'];
        $stokStat = $overview['stok'];
    @endphp

    <div class="app-main__inner">
        <x-seragam.page-header
            title="Statistik & Analitik Seragam"
            subtitle="Pantau omzet penjualan, estimasi laba kotor, tren periode, produk terlaris, dan peringatan stok."
            icon="pe-7s-display1"
        >
            <button type="button" id="downloadPenjualanPdfBtn"
                class="btn btn-danger shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-file-pdf mr-1"></i> PDF Penjualan
            </button>
            <button type="button" id="downloadStatStokPdfBtn"
                class="btn btn-secondary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-boxes mr-1"></i> PDF Data Stok
            </button>
        </x-seragam.page-header>

        <!-- Filter Bar (Zero Reload) -->
        <div class="main-card card mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span><i class="fa fa-sliders-h text-primary mr-2"></i>Filter Analisis Statistik</span>
                <button type="button" id="statResetBtn" class="btn btn-sm btn-secondary">
                    <i class="fa fa-undo mr-1"></i> Reset Filter
                </button>
            </div>
            <div class="card-body">
                <form id="statFilterForm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="statPreset" class="text-xs font-semibold text-slate-600 mb-1">Periode</label>
                            <select name="preset" id="statPreset" class="form-select" data-searchable-select data-placeholder="Pilih Periode" data-default-value="all">
                                @foreach ($options['presets'] as $presetKey => $presetLabel)
                                    <option value="{{ $presetKey }}" @selected($f['preset'] === $presetKey)>{{ $presetLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="statDari" class="text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                            <input type="date" name="dari" id="statDari" class="form-control"
                                value="{{ $f['dari'] }}" data-default-value="">
                        </div>

                        <div>
                            <label for="statSampai" class="text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                            <input type="date" name="sampai" id="statSampai" class="form-control"
                                value="{{ $f['sampai'] }}" data-default-value="">
                        </div>

                        <div>
                            <label for="statUnit" class="text-xs font-semibold text-slate-600 mb-1">Unit</label>
                            <select name="unit" id="statUnit" class="form-select" data-searchable-select data-placeholder="Semua Unit" data-default-value="">
                                <option value="">Semua Unit</option>
                                @foreach ($options['units'] as $unit)
                                    <option value="{{ $unit }}" @selected($f['unit'] === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="statKategori" class="text-xs font-semibold text-slate-600 mb-1">Kategori</label>
                            <select name="kategori_id" id="statKategori" class="form-select" data-searchable-select data-placeholder="Semua Kategori" data-default-value="">
                                <option value="">Semua Kategori</option>
                                @foreach ($options['kategoris'] as $kategori)
                                    <option value="{{ $kategori->id }}" @selected($f['kategori_id'] === $kategori->id)>
                                        {{ $kategori->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="statStatus" class="text-xs font-semibold text-slate-600 mb-1">Status Transaksi</label>
                            <select name="status" id="statStatus" class="form-select" data-searchable-select data-placeholder="Status Pesanan" data-default-value="Selesai">
                                <option value="Selesai" @selected($f['status'] === 'Selesai')>Selesai (Omzet Riil)</option>
                                <option value="all" @selected($f['status'] === 'all')>Semua Status</option>
                                @foreach ($options['statuses'] as $status)
                                    @continue($status === 'Selesai')
                                    <option value="{{ $status }}" @selected($f['status'] === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Baris KPI Utama -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-seragam.kpi-card
                label="Omzet Penjualan"
                valueId="kpiOmzet"
                sublabelId="kpiOmzetSub"
                :value="'Rp ' . number_format($kpi['total_omzet'], 0, ',', '.')"
                :sublabel="number_format($kpi['total_pesanan'], 0, ',', '.') . ' transaksi | Rata-rata Rp ' . number_format($kpi['rata_transaksi'], 0, ',', '.')"
                icon="fa-cash-register"
                color="orange"
            />

            <x-seragam.kpi-card
                label="Estimasi Laba Kotor"
                valueId="kpiLaba"
                sublabelId="kpiLabaSub"
                :value="'Rp ' . number_format($kpi['estimasi_laba'], 0, ',', '.')"
                :sublabel="'Margin ' . $kpi['margin_persen'] . '% | Diskon: Rp ' . number_format($kpi['total_diskon'], 0, ',', '.')"
                icon="fa-chart-line"
                color="emerald"
            />

            <x-seragam.kpi-card
                label="Item Terjual & Retur"
                valueId="kpiQty"
                sublabelId="kpiQtySub"
                :value="number_format($kpi['total_qty'], 0, ',', '.') . ' pcs'"
                :sublabel="'Pending: ' . $statusMap['Pending']['jumlah'] . ' | Retur: ' . $returStat['total_qty_retur'] . ' pcs (' . $returStat['rasio_retur'] . '%)'"
                icon="fa-shopping-bag"
                color="sky"
            />

            <x-seragam.kpi-card
                label="Nilai Aset & Stok Gudang"
                valueId="kpiAset"
                sublabelId="kpiAsetSub"
                :value="'Rp ' . number_format($stokStat['nilai_aset'], 0, ',', '.')"
                :sublabel="number_format($stokStat['total_stok'], 0, ',', '.') . ' pcs | Habis: ' . $stokStat['stok_habis'] . ' &bull; Menipis: ' . $stokStat['stok_menipis']"
                icon="fa-warehouse"
                color="amber"
            />
        </div>

        <!-- Baris Grafik Chart.js -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4">
            <div class="lg:col-span-8">
                <div class="main-card card h-100">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span><i class="fa fa-chart-bar text-primary mr-2"></i>Tren Omzet &amp; Estimasi Laba</span>
                            <div class="small text-muted font-weight-normal" id="statChartPeriodeLabel">
                                Periode: {{ $f['periode_label'] }}
                            </div>
                        </div>
                        <span class="badge badge-primary" id="statStatusSummaryBadge">
                            Selesai: {{ $statusMap['Selesai']['jumlah'] }} &bull; Pending: {{ $statusMap['Pending']['jumlah'] }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div style="height: 280px; position: relative;">
                            <canvas id="chartStatTren"></canvas>
                            <div id="chartStatTrenEmpty"
                                class="hidden absolute inset-0 bg-white/95 rounded z-10">
                                <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center p-3">
                                    <i class="fa fa-chart-bar text-slate-300 mb-2" style="font-size: 2rem;"></i>
                                    <div class="small font-weight-semibold text-slate-600">Belum ada transaksi pada rentang filter ini.</div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mt-2 stat-all-time-btn">
                                        Tampilkan Semua Waktu
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4">
                <div class="main-card card h-100">
                    <div class="card-header">
                        <span><i class="fa fa-chart-pie text-primary mr-2"></i>Komposisi Penjualan per Unit</span>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div style="height: 205px; position: relative;">
                            <canvas id="chartStatUnit"></canvas>
                            <div id="chartStatUnitEmpty"
                                class="hidden absolute inset-0 bg-white/95 rounded z-10">
                                <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center p-3">
                                    <i class="fa fa-chart-pie text-slate-300 mb-2" style="font-size: 1.75rem;"></i>
                                    <div class="small text-muted">Belum ada data penjualan per unit.</div>
                                </div>
                            </div>
                        </div>
                        @php $unitColors = ['PG' => '#10b981', 'TK' => '#f59e0b', 'SD' => '#0ea5e9']; @endphp
                        <div class="mt-3 pt-2 border-top small" id="statUnitSummaryList">
                            @foreach ($overview['chart_unit']['labels'] as $idx => $uLabel)
                                <div class="d-flex justify-content-between align-items-center py-1">
                                    <span class="d-inline-flex align-items-center gap-2 font-weight-semibold text-slate-700">
                                        <span class="rounded-circle" style="width: 8px; height: 8px; background: {{ $unitColors[$uLabel] ?? '#ea580c' }};"></span>
                                        Unit {{ $uLabel }}
                                    </span>
                                    <span class="text-slate-600">
                                        {{ number_format($overview['chart_unit']['qty'][$idx], 0, ',', '.') }} pcs
                                        &bull;
                                        <strong>Rp {{ number_format($overview['chart_unit']['omzet'][$idx], 0, ',', '.') }}</strong>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Baris Tabel Analitik DataTables Tanpa Reload -->
        <div class="main-card card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="seragam-tab-btn is-active" data-stat-tab="top-produk">
                        <i class="fa fa-fire"></i> Produk &amp; Ukuran Terlaris
                    </button>
                    <button type="button" class="seragam-tab-btn" data-stat-tab="stok-kritis">
                        <i class="fa fa-exclamation-triangle"></i> Stok Kritis &amp; Slow Moving
                    </button>
                    <button type="button" class="seragam-tab-btn" data-stat-tab="rekap">
                        <i class="fa fa-layer-group"></i> Rekap Kategori &amp; Supplier
                    </button>
                </div>
                <span class="small text-muted">Klik nomor halaman, urutkan kolom, atau cari tanpa reload halaman</span>
            </div>

            <div class="card-body">
                <!-- Tab 1: Top Produk & Ukuran Terlaris (AJAX DataTable) -->
                <div id="tabPanelTopProduk" data-stat-panel="top-produk">
                    <table class="mb-0 table table-hover table-striped" id="statTopProdukTable">
                        <thead>
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th>Kode SKU</th>
                                <th>Barang &amp; Kategori</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-center">Qty Terjual</th>
                                <th class="text-right">Omzet</th>
                                <th class="text-right">Est. Laba</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-center" style="width: 11%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                <!-- Tab 2: Stok Kritis & Slow Moving (AJAX DataTable) -->
                <div id="tabPanelStokKritis" data-stat-panel="stok-kritis" class="hidden">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary" data-stok-mode="kritis">
                                Stok Kritis (&le; 5)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-stok-mode="slow">
                                Slow Moving (0 Terjual)
                            </button>
                        </div>
                        <span class="small text-muted">Menampilkan prioritas SKU yang perlu restock atau evaluasi stok mengendap</span>
                    </div>

                    <table class="mb-0 table table-hover table-striped" id="statStokKritisTable">
                        <thead>
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th>Kode SKU</th>
                                <th>Barang &amp; Kategori</th>
                                <th class="text-center">Unit</th>
                                <th class="text-center">Ukuran</th>
                                <th class="text-center">Terjual (Periode)</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-right">Nilai Aset Modal</th>
                                <th class="text-center" style="width: 11%;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>

                <!-- Tab 3: Rekap Kategori & Supplier (DataTable Client-Side Synced AJAX) -->
                <div id="tabPanelRekap" data-stat-panel="rekap" class="hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <h6 class="font-weight-bold text-slate-800 mb-2">
                                <i class="fa fa-tags text-primary mr-1"></i> Rekap per Kategori
                            </h6>
                            <table class="mb-0 table table-hover table-striped" id="rekapKategoriTable">
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th class="text-center">Barang</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-center">Terjual</th>
                                        <th class="text-right">Omzet</th>
                                        <th class="text-right">Est. Laba</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>

                        <div>
                            <h6 class="font-weight-bold text-slate-800 mb-2">
                                <i class="fa fa-truck text-primary mr-1"></i> Rekap per Supplier
                            </h6>
                            <table class="mb-0 table table-hover table-striped" id="rekapSupplierTable">
                                <thead>
                                    <tr>
                                        <th>Supplier</th>
                                        <th class="text-center">Barang</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-center">Terjual</th>
                                        <th class="text-right">Omzet</th>
                                        <th class="text-right">Est. Laba</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const initialOverview = @js($overview);
            const initialRekap = @js($rekap);
            const filterForm = document.getElementById('statFilterForm');
            const presetEl = document.getElementById('statPreset');
            const dariEl = document.getElementById('statDari');
            const sampaiEl = document.getElementById('statSampai');
            const formatRupiah = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
            const formatNum = (val) => Number(val || 0).toLocaleString('id-ID');

            let stokMode = 'kritis';
            let chartTren = null;
            let chartUnit = null;

            const syncPresetDates = () => {
                const today = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const fmt = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                const p = presetEl.value;
                if (p === 'month') {
                    dariEl.value = fmt(new Date(today.getFullYear(), today.getMonth(), 1));
                    sampaiEl.value = fmt(today);
                } else if (p === '30days') {
                    const start = new Date(today);
                    start.setDate(today.getDate() - 29);
                    dariEl.value = fmt(start);
                    sampaiEl.value = fmt(today);
                } else if (p === 'year') {
                    dariEl.value = fmt(new Date(today.getFullYear(), 0, 1));
                    sampaiEl.value = fmt(today);
                } else if (p === 'all') {
                    dariEl.value = '';
                    sampaiEl.value = '';
                }
            };

            const buildFilterQuery = () => {
                const params = new URLSearchParams(new FormData(filterForm));
                return params.toString();
            };

            const renderCharts = (ov) => {
                const hasTrenData = Array.isArray(ov.chart_tren.labels) && ov.chart_tren.labels.length > 0;
                const trenEmptyEl = document.getElementById('chartStatTrenEmpty');
                if (trenEmptyEl) {
                    trenEmptyEl.classList.toggle('hidden', hasTrenData);
                }

                const unitTotalOmzet = (ov.chart_unit.omzet || []).reduce((acc, v) => acc + Number(v || 0), 0);
                const hasUnitData = unitTotalOmzet > 0;
                const unitEmptyEl = document.getElementById('chartStatUnitEmpty');
                if (unitEmptyEl) {
                    unitEmptyEl.classList.toggle('hidden', hasUnitData);
                }

                if (typeof window.Chart === 'undefined') {
                    return;
                }

                try {
                    const trenCtx = document.getElementById('chartStatTren');
                    if (trenCtx) {
                        const labels = hasTrenData ? ov.chart_tren.labels : ['Belum Ada Data'];
                        const omzetData = hasTrenData ? ov.chart_tren.omzet : [0];
                        const labaData = hasTrenData ? ov.chart_tren.laba : [0];

                        if (chartTren) {
                            chartTren.data.labels = labels;
                            chartTren.data.datasets[0].data = omzetData;
                            chartTren.data.datasets[1].data = labaData;
                            chartTren.update();
                        } else {
                            chartTren = new Chart(trenCtx.getContext('2d'), {
                                type: 'bar',
                                data: {
                                    labels,
                                    datasets: [
                                        {
                                            label: 'Omzet (Rp)',
                                            data: omzetData,
                                            backgroundColor: '#ea580c',
                                            borderRadius: 6,
                                            maxBarThickness: 42,
                                        },
                                        {
                                            label: 'Estimasi Laba (Rp)',
                                            data: labaData,
                                            backgroundColor: '#10b981',
                                            borderRadius: 6,
                                            maxBarThickness: 42,
                                        },
                                    ],
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: {
                                        x: {
                                            grid: { display: false },
                                            border: { display: false },
                                        },
                                        y: {
                                            beginAtZero: true,
                                            border: { display: false, dash: [4, 4] },
                                            grid: { color: '#f1f5f9' },
                                            ticks: {
                                                callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID'),
                                            },
                                        },
                                    },
                                    plugins: {
                                        legend: {
                                            position: 'top',
                                            labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10 },
                                        },
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) => ` ${ctx.dataset.label}: ${formatRupiah(ctx.raw)}`,
                                            },
                                        },
                                    },
                                },
                            });
                        }
                    }

                    const unitCtx = document.getElementById('chartStatUnit');
                    if (unitCtx) {
                        if (chartUnit) {
                            chartUnit.data.labels = ov.chart_unit.labels;
                            chartUnit.data.datasets[0].data = ov.chart_unit.omzet;
                            chartUnit.update();
                        } else {
                            chartUnit = new Chart(unitCtx.getContext('2d'), {
                                type: 'doughnut',
                                data: {
                                    labels: ov.chart_unit.labels,
                                    datasets: [{
                                        data: ov.chart_unit.omzet,
                                        backgroundColor: ['#10b981', '#f59e0b', '#0ea5e9'],
                                        borderWidth: 2,
                                        borderColor: '#ffffff',
                                    }],
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    cutout: '66%',
                                    plugins: {
                                        legend: { position: 'bottom' },
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) => ` Unit ${ctx.label}: ${formatRupiah(ctx.raw)}`,
                                            },
                                        },
                                    },
                                },
                            });
                        }
                    }
                } catch (err) {
                    // Jangan hentikan inisialisasi filter atau DataTables jika Chart gagal render.
                }
            };

            const updateOverviewDom = (ov) => {
                document.getElementById('kpiOmzet').textContent = formatRupiah(ov.kpi.total_omzet);
                document.getElementById('kpiOmzetSub').textContent = `${formatNum(ov.kpi.total_pesanan)} transaksi | Rata-rata ${formatRupiah(ov.kpi.rata_transaksi)}`;

                document.getElementById('kpiLaba').textContent = formatRupiah(ov.kpi.estimasi_laba);
                document.getElementById('kpiLabaSub').textContent = `Margin ${ov.kpi.margin_persen}% | Diskon: ${formatRupiah(ov.kpi.total_diskon)}`;

                document.getElementById('kpiQty').textContent = `${formatNum(ov.kpi.total_qty)} pcs`;
                document.getElementById('kpiQtySub').textContent = `Pending: ${ov.status_breakdown.Pending.jumlah} | Retur: ${ov.retur.total_qty_retur} pcs (${ov.retur.rasio_retur}%)`;

                document.getElementById('kpiAset').textContent = formatRupiah(ov.stok.nilai_aset);
                document.getElementById('kpiAsetSub').textContent = `${formatNum(ov.stok.total_stok)} pcs | Habis: ${ov.stok.stok_habis} • Menipis: ${ov.stok.stok_menipis}`;

                document.getElementById('statChartPeriodeLabel').textContent = `Periode: ${ov.filters.periode_label}`;
                document.getElementById('statStatusSummaryBadge').textContent = `Selesai: ${ov.status_breakdown.Selesai.jumlah} • Pending: ${ov.status_breakdown.Pending.jumlah}`;

                const unitColors = { PG: '#10b981', TK: '#f59e0b', SD: '#0ea5e9' };
                const unitListEl = document.getElementById('statUnitSummaryList');
                unitListEl.innerHTML = '';
                ov.chart_unit.labels.forEach((label, idx) => {
                    const dotColor = unitColors[label] || '#ea580c';
                    const rowDiv = document.createElement('div');
                    rowDiv.className = 'd-flex justify-content-between align-items-center py-1';
                    rowDiv.innerHTML = `
                        <span class="d-inline-flex align-items-center gap-2 font-weight-semibold text-slate-700">
                            <span class="rounded-circle" style="width: 8px; height: 8px; background: ${dotColor};"></span>
                            Unit ${label}
                        </span>
                        <span class="text-slate-600">${formatNum(ov.chart_unit.qty[idx])} pcs &bull; <strong>${formatRupiah(ov.chart_unit.omzet[idx])}</strong></span>
                    `;
                    unitListEl.appendChild(rowDiv);
                });

                renderCharts(ov);
            };

            const topProdukTable = window.initSeragamDataTable('#statTopProdukTable', {
                ajaxUrl: @js(route('admin.seragam.statistik.top-produk')),
                filterSelector: '#statFilterForm',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'sku_id', name: 'sku_id' },
                    { data: 'barang', name: 'barang' },
                    { data: 'unit', name: 'unit', className: 'text-center' },
                    { data: 'ukuran', name: 'ukuran', className: 'text-center' },
                    { data: 'qty_terjual', name: 'qty_terjual', className: 'text-center' },
                    { data: 'omzet', name: 'omzet', className: 'text-right' },
                    { data: 'estimasi_laba', name: 'estimasi_laba', className: 'text-right' },
                    { data: 'sisa_stok', name: 'sisa_stok', className: 'text-center' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            const stokKritisTable = window.initSeragamDataTable('#statStokKritisTable', {
                ajaxUrl: @js(route('admin.seragam.statistik.stok-kritis')),
                filterSelector: '#statFilterForm',
                extraParams: () => ({ stok_mode: stokMode }),
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'sku_id', name: 'sku_id' },
                    { data: 'barang', name: 'barang' },
                    { data: 'unit', name: 'unit', className: 'text-center' },
                    { data: 'ukuran', name: 'ukuran', className: 'text-center' },
                    { data: 'qty_terjual', name: 'qty_terjual', className: 'text-center' },
                    { data: 'sisa_stok', name: 'sisa_stok', className: 'text-center' },
                    { data: 'nilai_aset', name: 'nilai_aset', className: 'text-right' },
                    { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                ],
            });

            const baseDt = window.seragamDtBaseConfig || {};
            const buildRekapColumns = () => [
                {
                    data: 'nama',
                    render: (data, type, row) => type === 'display'
                        ? `<strong>${data}</strong><div class="small text-muted">${row.id}</div>`
                        : data,
                },
                { data: 'jumlah_barang', className: 'text-center', render: (d) => formatNum(d) },
                { data: 'sisa_stok', className: 'text-center', render: (d) => formatNum(d) },
                { data: 'qty_terjual', className: 'text-center', render: (d) => `${formatNum(d)} pcs` },
                {
                    data: 'omzet',
                    className: 'text-right',
                    render: (d, type) => type === 'display' ? `<strong>${formatRupiah(d)}</strong>` : d,
                },
                {
                    data: 'estimasi_laba',
                    className: 'text-right',
                    render: (d, type) => type === 'display'
                        ? `<span class="${Number(d) >= 0 ? 'text-emerald-700' : 'text-rose-600'} font-weight-semibold">${formatRupiah(d)}</span>`
                        : d,
                },
            ];

            const rekapKategoriTable = $('#rekapKategoriTable').DataTable($.extend(true, {}, baseDt, {
                processing: false,
                serverSide: false,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], ['10', '25', '50', 'Semua']],
                dom: 'lf<"table-responsive"t>ip',
                order: [],
                data: initialRekap.kategori,
                columns: buildRekapColumns(),
            }));

            const rekapSupplierTable = $('#rekapSupplierTable').DataTable($.extend(true, {}, baseDt, {
                processing: false,
                serverSide: false,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], ['10', '25', '50', 'Semua']],
                dom: 'lf<"table-responsive"t>ip',
                order: [],
                data: initialRekap.supplier,
                columns: buildRekapColumns(),
            }));

            const refreshOverviewAndRekap = async () => {
                const qs = buildFilterQuery();
                try {
                    const [ovRes, rekapRes] = await Promise.all([
                        fetch(`{{ route('admin.seragam.statistik.overview') }}?${qs}`),
                        fetch(`{{ route('admin.seragam.statistik.rekap') }}?${qs}`),
                    ]);
                    if (ovRes.ok) {
                        const ovJson = await ovRes.json();
                        updateOverviewDom(ovJson);
                    }
                    if (rekapRes.ok) {
                        const rekapJson = await rekapRes.json();
                        rekapKategoriTable.clear().rows.add(rekapJson.kategori || []).draw();
                        rekapSupplierTable.clear().rows.add(rekapJson.supplier || []).draw();
                    }
                } catch (err) {
                    if (window.toastr) {
                        toastr.error('Gagal memperbarui ringkasan statistik.');
                    }
                }
            };

            const refreshAll = () => {
                refreshOverviewAndRekap();
                topProdukTable?.ajax.reload();
                stokKritisTable?.ajax.reload();
            };

            presetEl.addEventListener('change', () => {
                syncPresetDates();
                refreshAll();
            });

            [dariEl, sampaiEl].forEach((input) => {
                input.addEventListener('change', () => {
                    presetEl.value = 'custom';
                    presetEl.dispatchEvent(new Event('searchable-select:refresh'));
                    refreshAll();
                });
            });

            filterForm.querySelectorAll('select:not(#statPreset)').forEach((sel) => {
                sel.addEventListener('change', refreshAll);
            });

            filterForm.addEventListener('submit', (event) => {
                event.preventDefault();
                refreshAll();
            });

            const resetToAllFilters = () => {
                presetEl.value = 'all';
                presetEl.dispatchEvent(new Event('searchable-select:refresh'));
                syncPresetDates();
                document.getElementById('statUnit').value = '';
                document.getElementById('statUnit').dispatchEvent(new Event('searchable-select:refresh'));
                document.getElementById('statKategori').value = '';
                document.getElementById('statKategori').dispatchEvent(new Event('searchable-select:refresh'));
                document.getElementById('statStatus').value = 'Selesai';
                document.getElementById('statStatus').dispatchEvent(new Event('searchable-select:refresh'));
                refreshAll();
            };

            document.getElementById('statResetBtn').addEventListener('click', resetToAllFilters);
            document.querySelectorAll('.stat-all-time-btn').forEach((btn) => {
                btn.addEventListener('click', resetToAllFilters);
            });

            document.getElementById('downloadPenjualanPdfBtn')?.addEventListener('click', () => {
                window.downloadSeragamFilteredPdf(@js(route('admin.seragam.statistik.penjualan-pdf')), '#statFilterForm');
            });

            document.getElementById('downloadStatStokPdfBtn')?.addEventListener('click', () => {
                const params = new URLSearchParams();
                const unit = document.getElementById('statUnit')?.value || '';
                const kategori = document.getElementById('statKategori')?.value || '';
                if (unit) params.set('unit', unit);
                if (kategori) params.set('kategori_id', kategori);
                const qs = params.toString();
                const base = @js(route('admin.seragam.barang-ukuran.pdf'));
                window.location.href = qs ? `${base}?${qs}` : base;
            });

            document.querySelectorAll('[data-stat-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.dataset.statTab;
                    document.querySelectorAll('[data-stat-tab]').forEach((b) => {
                        b.classList.toggle('is-active', b.dataset.statTab === target);
                    });
                    document.querySelectorAll('[data-stat-panel]').forEach((panel) => {
                        panel.classList.toggle('hidden', panel.dataset.statPanel !== target);
                    });

                    topProdukTable?.columns.adjust();
                    stokKritisTable?.columns.adjust();
                    rekapKategoriTable?.columns.adjust();
                    rekapSupplierTable?.columns.adjust();
                });
            });

            document.querySelectorAll('[data-stok-mode]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    stokMode = btn.dataset.stokMode;
                    document.querySelectorAll('[data-stok-mode]').forEach((b) => {
                        const active = b.dataset.stokMode === stokMode;
                        b.className = `btn btn-sm ${active ? 'btn-primary' : 'btn-outline-secondary'}`;
                    });
                    stokKritisTable?.ajax.reload();
                });
            });

            renderCharts(initialOverview);
        });
    </script>
@endsection

