@extends('layouts.appui')

@section('title')
    <title>Dashboard Seragam - PION Yayasan Prima Insani</title>
@endsection

@push('css')
<style>
    .dashboard-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #334155 100%);
        border-radius: 16px;
        padding: 26px 30px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.22);
    }
    .hero-decor-circle {
        position: absolute;
        right: -30px;
        top: -40px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(234, 88, 12, 0.28) 0%, rgba(234, 88, 12, 0) 70%);
        pointer-events: none;
    }
    .quick-jump-item {
        display: flex;
        align-items: center;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        text-decoration: none !important;
        color: #1e293b;
        transition: all 0.2s ease;
        height: 100%;
    }
    .quick-jump-item:hover {
        background: #ffffff;
        border-color: #ea580c;
        color: #ea580c;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(234, 88, 12, 0.12);
    }
    .quick-jump-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        margin-right: 12px;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
    @php
        $jam = (int) date('H');
        $salam = $jam < 11 ? 'Selamat Pagi' : ($jam < 15 ? 'Selamat Siang' : ($jam < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    @endphp

    <div class="app-main__inner">
        <!-- Hero Banner -->
        <div class="dashboard-hero mb-4">
            <div class="hero-decor-circle"></div>

            <div class="row align-items-center position-relative" style="z-index: 1;">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge text-white px-2.5 py-1 font-weight-bold"
                            style="background: rgba(234, 88, 12, 0.92); font-size: 11px; border-radius: 6px;">
                            <i class="pe-7s-box2 mr-1"></i> MANAJEMEN SERAGAM
                        </span>
                        <span class="text-white-50 small">
                            <i class="fa fa-calendar-alt mr-1"></i> {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                        </span>
                    </div>
                    <h3 class="font-weight-bold text-white mb-2">
                        {{ $salam }}, {{ Auth::user()->name }}!
                    </h3>
                    <p class="text-white-50 mb-0" style="max-width: 640px; font-size: 13.5px; line-height: 1.55;">
                        Pantau performa penjualan seragam, estimasi margin, pesanan berjalan, dan ketersediaan stok per ukuran Yayasan Prima Insani secara real-time.
                    </p>
                </div>

                @if ($canViewSeragam)
                    <div class="col-lg-4 text-lg-right">
                        <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                            @can('create', \App\Models\Admin\Seragam\Pesanan::class)
                                <a href="{{ route('admin.seragam.pesanan.create') }}"
                                    class="btn font-weight-bold text-white shadow"
                                    style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 10px;">
                                    <i class="fa fa-cart-plus mr-1"></i> Buat Pesanan
                                </a>
                            @endcan
                            @can('create', \App\Models\Admin\Seragam\StokBarang::class)
                                <a href="{{ route('admin.seragam.stok-barang.create') }}"
                                    class="btn font-weight-bold text-white shadow"
                                    style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important; border-radius: 10px;">
                                    <i class="fa fa-cubes mr-1"></i> Restock Massal
                                </a>
                            @endcan
                            <a href="{{ route('admin.seragam.statistik.index') }}"
                                class="btn btn-outline-secondary text-white font-weight-bold"
                                style="border-color: rgba(255, 255, 255, 0.3); border-radius: 10px;">
                                <i class="fa fa-chart-bar mr-1"></i> Statistik Lengkap
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if (! $canViewSeragam)
            <div class="main-card card">
                <div class="card-body text-center py-5">
                    <div class="text-orange-500 mb-3" style="font-size: 2.5rem;">
                        <i class="fa fa-user-shield"></i>
                    </div>
                    <h5 class="font-weight-bold text-slate-800">Akses Modul Seragam Terbatas</h5>
                    <p class="text-muted small mb-0">
                        Akun Anda saat ini belum memiliki role <strong>bagian seragam</strong> atau <strong>super admin</strong>. Silakan hubungi administrator untuk mendapatkan akses manajemen seragam.
                    </p>
                </div>
            </div>
        @else
            @php
                $periodLabel = $dashboard['period_label'] ?? 'Bulan Ini';
                $trenLabel = $dashboard['tren_label'] ?? '6 Bulan Terakhir';
                $kpi = $dashboard['kpi'];
                $statusMap = $dashboard['status_breakdown'];
                $retur = $dashboard['retur'];
                $stok = $dashboard['stok'];
            @endphp

            <!-- Row 1: KPI Ringkasan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                <x-seragam.kpi-card
                    :label="'Omzet ' . $periodLabel"
                    :value="'Rp ' . number_format($kpi['total_omzet'], 0, ',', '.')"
                    :sublabel="number_format($kpi['total_pesanan'], 0, ',', '.') . ' transaksi selesai (' . number_format($kpi['total_qty'], 0, ',', '.') . ' pcs)'"
                    icon="fa-cash-register"
                    color="orange"
                    :href="route('admin.seragam.statistik.index')"
                />
                <x-seragam.kpi-card
                    :label="'Estimasi Laba ' . $periodLabel"
                    :value="'Rp ' . number_format($kpi['estimasi_laba'], 0, ',', '.')"
                    :sublabel="'Margin kotor ' . $kpi['margin_persen'] . '% | Rata-rata Rp ' . number_format($kpi['rata_transaksi'], 0, ',', '.')"
                    icon="fa-chart-line"
                    color="emerald"
                    :href="route('admin.seragam.statistik.index')"
                />
                <x-seragam.kpi-card
                    label="Antrean Pending & Retur"
                    :value="number_format($statusMap['Pending']['jumlah'], 0, ',', '.') . ' Pending'"
                    :sublabel="'Nominal Rp ' . number_format($statusMap['Pending']['nominal'], 0, ',', '.') . ' | Retur: ' . $retur['total_qty_retur'] . ' pcs'"
                    icon="fa-clock"
                    color="sky"
                    :href="route('admin.seragam.pesanan.index')"
                />
                <x-seragam.kpi-card
                    label="Stok Perlu Perhatian"
                    :value="number_format($stok['stok_habis'] + $stok['stok_menipis'], 0, ',', '.') . ' SKU'"
                    :sublabel="'Habis: ' . $stok['stok_habis'] . ' | Menipis: ' . $stok['stok_menipis'] . ' | Aset: Rp ' . number_format($stok['nilai_aset'], 0, ',', '.')"
                    icon="fa-exclamation-triangle"
                    color="rose"
                    :href="route('admin.seragam.barang-ukuran.index')"
                />
            </div>

            <!-- Row 2: Grafik Chart.js -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4">
                <div class="lg:col-span-8">
                    <div class="main-card card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-chart-area text-primary mr-2"></i>Tren Omzet &amp; Laba ({{ $trenLabel }})</span>
                            <a href="{{ route('admin.seragam.statistik.index') }}" class="btn btn-sm btn-outline-primary">
                                Buka Statistik <i class="fa fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <div style="height: 265px; position: relative;">
                                <canvas id="homeChartTren"></canvas>
                                @if (empty($dashboard['chart_tren']['labels']))
                                    <div class="absolute inset-0 bg-white/95 rounded z-10">
                                        <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center p-3">
                                            <i class="fa fa-chart-area text-slate-300 mb-2" style="font-size: 2rem;"></i>
                                            <div class="small text-muted">Belum ada data transaksi selesai untuk grafik tren.</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="main-card card h-100">
                        <div class="card-header">
                            <span><i class="fa fa-chart-pie text-primary mr-2"></i>Omzet {{ $periodLabel }} per Unit</span>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div style="height: 195px; position: relative;">
                                <canvas id="homeChartUnit"></canvas>
                                @if (array_sum($dashboard['chart_unit']['omzet']) <= 0)
                                    <div class="absolute inset-0 bg-white/95 rounded z-10">
                                        <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center p-3">
                                            <i class="fa fa-chart-pie text-slate-300 mb-2" style="font-size: 1.75rem;"></i>
                                            <div class="small text-muted">Belum ada data omzet per unit.</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            @php $unitColors = ['PG' => '#10b981', 'TK' => '#f59e0b', 'SD' => '#0ea5e9']; @endphp
                            <div class="mt-3 pt-2 border-top small">
                                @foreach ($dashboard['chart_unit']['labels'] as $idx => $uLabel)
                                    <div class="d-flex justify-content-between align-items-center py-1">
                                        <span class="d-inline-flex align-items-center gap-2 font-weight-semibold text-slate-700">
                                            <span class="rounded-circle" style="width: 8px; height: 8px; background: {{ $unitColors[$uLabel] ?? '#ea580c' }};"></span>
                                            Unit {{ $uLabel }}
                                        </span>
                                        <span class="text-slate-600">
                                            {{ number_format($dashboard['chart_unit']['qty'][$idx], 0, ',', '.') }} pcs
                                            &bull;
                                            <strong>Rp {{ number_format($dashboard['chart_unit']['omzet'][$idx], 0, ',', '.') }}</strong>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: DataTables Operasional Tanpa Reload -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
                <div>
                    <div class="main-card card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-receipt text-primary mr-2"></i>Pesanan Terbaru</span>
                            <a href="{{ route('admin.seragam.pesanan.index') }}" class="small font-weight-semibold text-orange-600">
                                Kelola Semua &rarr;
                            </a>
                        </div>
                        <div class="card-body">
                            <table class="mb-0 table table-hover table-striped" id="homePesananTable">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Siswa</th>
                                        <th class="text-right">Total</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="main-card card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-exclamation-circle text-danger mr-2"></i>Stok Kritis (&le; 5)</span>
                            <a href="{{ route('admin.seragam.barang-ukuran.index', ['stok_status' => 'menipis']) }}" class="small font-weight-semibold text-orange-600">
                                Kelola Stok &rarr;
                            </a>
                        </div>
                        <div class="card-body">
                            <table class="mb-0 table table-hover table-striped" id="homeStokKritisTable">
                                <thead>
                                    <tr>
                                        <th>Barang</th>
                                        <th class="text-center">Unit</th>
                                        <th class="text-center">Ukuran</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 4: Pintasan Cepat Modul Seragam -->
            <div class="main-card card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="pe-7s-keypad text-primary mr-2"></i>Pintasan Cepat Modul Seragam</span>
                    <span class="small text-muted">Status {{ $periodLabel }}: Selesai {{ $statusMap['Selesai']['jumlah'] }} &bull; Pending {{ $statusMap['Pending']['jumlah'] }} &bull; Retur {{ $statusMap['Retur']['jumlah'] }} &bull; Gagal {{ $statusMap['Gagal']['jumlah'] }}</span>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
                        <a href="{{ route('admin.seragam.pesanan.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-orange-50 text-orange-600">
                                <i class="fa fa-shopping-cart"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Pesanan</div>
                                <div class="text-xs text-muted">Transaksi siswa</div>
                            </div>
                        </a>
                        <a href="{{ route('admin.seragam.stok-barang.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-emerald-50 text-emerald-600">
                                <i class="fa fa-cubes"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Mutasi Stok</div>
                                <div class="text-xs text-muted">Masuk &amp; opname</div>
                            </div>
                        </a>
                        <a href="{{ route('admin.seragam.barang-ukuran.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-sky-50 text-sky-600">
                                <i class="fa fa-tags"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Ukuran &amp; Harga</div>
                                <div class="text-xs text-muted">Matriks &amp; margin</div>
                            </div>
                        </a>
                        <a href="{{ route('admin.seragam.barang.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-amber-50 text-amber-600">
                                <i class="fa fa-tshirt"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Data Barang</div>
                                <div class="text-xs text-muted">Master produk</div>
                            </div>
                        </a>
                        <a href="{{ route('admin.seragam.retur.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-rose-50 text-rose-600">
                                <i class="fa fa-exchange-alt"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Retur</div>
                                <div class="text-xs text-muted">Tukar ukuran</div>
                            </div>
                        </a>
                        <a href="{{ route('admin.seragam.statistik.index') }}" class="quick-jump-item">
                            <div class="quick-jump-icon bg-slate-100 text-slate-700">
                                <i class="fa fa-chart-bar"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold small">Statistik</div>
                                <div class="text-xs text-muted">Laporan detail</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@if ($canViewSeragam)
    @section('js')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dash = @js($dashboard);
                const formatRupiah = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

                if (typeof window.Chart !== 'undefined') {
                    try {
                        const trenCtx = document.getElementById('homeChartTren');
                        if (trenCtx) {
                            const labels = dash.chart_tren.labels.length ? dash.chart_tren.labels : ['Belum Ada Data'];
                            new Chart(trenCtx.getContext('2d'), {
                                type: 'bar',
                                data: {
                                    labels,
                                    datasets: [
                                        {
                                            label: 'Omzet (Rp)',
                                            data: dash.chart_tren.labels.length ? dash.chart_tren.omzet : [0],
                                            backgroundColor: '#ea580c',
                                            borderRadius: 6,
                                            maxBarThickness: 42,
                                        },
                                        {
                                            label: 'Estimasi Laba (Rp)',
                                            data: dash.chart_tren.labels.length ? dash.chart_tren.laba : [0],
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
                                            ticks: { callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID') },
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

                        const unitCtx = document.getElementById('homeChartUnit');
                        if (unitCtx) {
                            new Chart(unitCtx.getContext('2d'), {
                                type: 'doughnut',
                                data: {
                                    labels: dash.chart_unit.labels,
                                    datasets: [{
                                        data: dash.chart_unit.omzet,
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
                    } catch (err) {
                        // DataTables tetap berjalan walau grafik gagal dimuat.
                    }
                }

                window.initSeragamDataTable('#homePesananTable', {
                    ajaxUrl: @js(route('admin.seragam.pesanan.data')),
                    pageLength: 5,
                    dom: '<"table-responsive"rt>ip',
                    columns: [
                        { data: 'id', name: 'id' },
                        { data: 'nama_siswa', name: 'nama_siswa' },
                        { data: 'total_harga', name: 'total_harga', className: 'text-right' },
                        { data: 'status', name: 'status', className: 'text-center' },
                    ],
                });

                window.initSeragamDataTable('#homeStokKritisTable', {
                    ajaxUrl: @js(route('admin.seragam.statistik.stok-kritis')),
                    pageLength: 5,
                    dom: '<"table-responsive"rt>ip',
                    extraParams: () => ({ stok_mode: 'kritis', preset: 'all' }),
                    columns: [
                        { data: 'barang', name: 'barang' },
                        { data: 'unit', name: 'unit', className: 'text-center' },
                        { data: 'ukuran', name: 'ukuran', className: 'text-center' },
                        { data: 'sisa_stok', name: 'sisa_stok', className: 'text-center' },
                        { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                    ],
                });
            });
        </script>
    @endsection
@endif
