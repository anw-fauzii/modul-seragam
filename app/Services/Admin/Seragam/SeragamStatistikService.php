<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\StokBarang;
use App\Support\SeragamHtml;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class SeragamStatistikService extends BaseSeragamService
{
    /** @var array<string, string> */
    public const PRESET_LABELS = [
        'all' => 'Semua Waktu',
        'month' => 'Bulan Ini',
        '30days' => '30 Hari Terakhir',
        'year' => 'Tahun Ini',
        'custom' => 'Rentang Tanggal Custom',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{preset: string, dari: ?string, sampai: ?string, unit: string, kategori_id: string, status: string, periode_label: string}
     */
    public function resolveFilters(array $filters): array
    {
        $preset = (string) ($filters['preset'] ?? 'all');
        if (! array_key_exists($preset, self::PRESET_LABELS)) {
            $preset = 'all';
        }

        $today = Carbon::today();
        $dari = null;
        $sampai = null;

        if ($preset === 'month') {
            $dari = $today->copy()->startOfMonth()->toDateString();
            $sampai = $today->toDateString();
        } elseif ($preset === '30days') {
            $dari = $today->copy()->subDays(29)->toDateString();
            $sampai = $today->toDateString();
        } elseif ($preset === 'year') {
            $dari = $today->copy()->startOfYear()->toDateString();
            $sampai = $today->toDateString();
        } elseif ($preset === 'custom') {
            $dari = $this->parseDateOrNull($filters['dari'] ?? null);
            $sampai = $this->parseDateOrNull($filters['sampai'] ?? null);
            if ($dari !== null && $sampai !== null && $dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }
        }

        $unit = trim((string) ($filters['unit'] ?? ''));
        if (! in_array($unit, Barang::UNITS, true)) {
            $unit = '';
        }

        $kategoriId = trim((string) ($filters['kategori_id'] ?? ''));
        $rawStatus = trim((string) ($filters['status'] ?? 'Selesai'));
        $status = $rawStatus === 'all'
            ? 'all'
            : (in_array($rawStatus, Pesanan::STATUSES, true) ? $rawStatus : 'Selesai');

        $periodeLabel = $dari !== null || $sampai !== null
            ? ($dari ?? '...').' s/d '.($sampai ?? '...')
            : 'Semua Periode';

        return [
            'preset' => $preset,
            'dari' => $dari,
            'sampai' => $sampai,
            'unit' => $unit,
            'kategori_id' => $kategoriId,
            'status' => $status,
            'periode_label' => $periodeLabel,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        return [
            'presets' => self::PRESET_LABELS,
            'units' => Barang::UNITS,
            'kategoris' => Kategori::query()->orderBy('nama_kategori')->get(),
            'statuses' => Pesanan::STATUSES,
        ];
    }

    /**
     * Ringkasan analitik eksekutif untuk Dashboard utama (/home).
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(): array
    {
        $monthOverview = $this->overview(['preset' => 'month', 'status' => 'Selesai']);
        if (($monthOverview['kpi']['total_pesanan'] ?? 0) > 0) {
            $sixMonthOverview = $this->overview([
                'preset' => 'custom',
                'dari' => Carbon::today()->subMonths(5)->startOfMonth()->toDateString(),
                'sampai' => Carbon::today()->toDateString(),
                'status' => 'Selesai',
            ]);

            return [
                'period_label' => 'Bulan Ini',
                'tren_label' => '6 Bulan Terakhir',
                'kpi' => $monthOverview['kpi'],
                'status_breakdown' => $monthOverview['status_breakdown'],
                'retur' => $monthOverview['retur'],
                'stok' => $monthOverview['stok'],
                'chart_tren' => $sixMonthOverview['chart_tren'],
                'chart_unit' => $monthOverview['chart_unit'],
            ];
        }

        $allOverview = $this->overview(['preset' => 'all', 'status' => 'Selesai']);

        return [
            'period_label' => 'Keseluruhan',
            'tren_label' => 'Semua Periode',
            'kpi' => $allOverview['kpi'],
            'status_breakdown' => $allOverview['status_breakdown'],
            'retur' => $allOverview['retur'],
            'stok' => $allOverview['stok'],
            'chart_tren' => $allOverview['chart_tren'],
            'chart_unit' => $allOverview['chart_unit'],
        ];
    }

    /**
     * Mengambil ringkasan KPI, breakdown status, dan dataset grafik Chart.js (anti N+1).
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function overview(array $rawFilters = []): array
    {
        $filters = $this->resolveFilters($rawFilters);

        $salesRow = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->selectRaw('
                COUNT(DISTINCT p.id) as total_pesanan,
                COALESCE(SUM(pd.kuantitas), 0) as total_qty,
                COALESCE(SUM(pd.subtotal), 0) as total_omzet,
                COALESCE(SUM(pd.kuantitas * bu.harga_dasar), 0) as total_hpp,
                COALESCE(SUM(pd.kuantitas * pd.diskon), 0) as total_diskon
            ')
            ->first();

        $totalPesanan = (int) ($salesRow->total_pesanan ?? 0);
        $totalQty = (int) ($salesRow->total_qty ?? 0);
        $totalOmzet = (int) ($salesRow->total_omzet ?? 0);
        $totalHpp = (int) ($salesRow->total_hpp ?? 0);
        $totalDiskon = (int) ($salesRow->total_diskon ?? 0);
        $estimasiLaba = $totalOmzet - $totalHpp;
        $marginPersen = $totalOmzet > 0 ? round(($estimasiLaba / $totalOmzet) * 100, 1) : 0.0;
        $rataTransaksi = $totalPesanan > 0 ? (int) round($totalOmzet / $totalPesanan) : 0;

        $statusRows = DB::table('seragam_pesanan as p')
            ->when($filters['dari'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('p.created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('p.created_at', '<=', $filters['sampai']))
            ->when($filters['unit'] !== '' || $filters['kategori_id'] !== '', function (QueryBuilder $q) use ($filters): void {
                $q->whereExists(function (QueryBuilder $sub) use ($filters): void {
                    $sub->selectRaw('1')
                        ->from('seragam_pesanan_detail as spd')
                        ->join('seragam_barang_ukuran as sbu', 'sbu.id', '=', 'spd.barang_ukuran_id')
                        ->join('seragam_barang as sb', 'sb.id', '=', 'sbu.barang_id')
                        ->whereColumn('spd.pesanan_id', 'p.id')
                        ->when($filters['unit'] !== '', fn (QueryBuilder $sq): QueryBuilder => $sq->where('sb.unit', $filters['unit']))
                        ->when($filters['kategori_id'] !== '', fn (QueryBuilder $sq): QueryBuilder => $sq->where('sb.kategori_id', $filters['kategori_id']));
                });
            })
            ->selectRaw('p.status, COUNT(*) as jumlah, COALESCE(SUM(p.total_harga), 0) as nominal')
            ->groupBy('p.status')
            ->get()
            ->keyBy('status');

        $statusBreakdown = [];
        foreach (Pesanan::STATUSES as $statusName) {
            $item = $statusRows->get($statusName);
            $statusBreakdown[$statusName] = [
                'jumlah' => (int) ($item->jumlah ?? 0),
                'nominal' => (int) ($item->nominal ?? 0),
            ];
        }

        $returRow = DB::table('seragam_retur_detail as rd')
            ->join('seragam_retur as r', 'r.id', '=', 'rd.retur_id')
            ->join('seragam_pesanan_detail as pd', 'pd.id', '=', 'rd.pesanan_detail_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->when($filters['dari'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('r.created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('r.created_at', '<=', $filters['sampai']))
            ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']))
            ->selectRaw('
                COUNT(DISTINCT r.id) as total_retur,
                COALESCE(SUM(rd.kuantitas), 0) as total_qty_retur,
                COALESCE(SUM(CASE WHEN rd.barang_ukuran_id IS NOT NULL THEN rd.kuantitas ELSE 0 END), 0) as total_tukar
            ')
            ->first();

        $totalReturQty = (int) ($returRow->total_qty_retur ?? 0);
        $rasioRetur = $totalQty > 0 ? round(($totalReturQty / $totalQty) * 100, 1) : 0.0;

        $stokRow = DB::table('seragam_barang_ukuran as bu')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']))
            ->selectRaw('
                COUNT(*) as total_varian,
                SUM(CASE WHEN COALESCE(bu.stok, 0) <= 0 THEN 1 ELSE 0 END) as stok_habis,
                SUM(CASE WHEN COALESCE(bu.stok, 0) BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as stok_menipis,
                COALESCE(SUM(COALESCE(bu.stok, 0)), 0) as total_stok,
                COALESCE(SUM(COALESCE(bu.stok, 0) * bu.harga_dasar), 0) as nilai_aset,
                COALESCE(SUM(COALESCE(bu.stok, 0) * (CASE WHEN bu.harga_jual - COALESCE(bu.diskon, 0) > 0 THEN bu.harga_jual - COALESCE(bu.diskon, 0) ELSE 0 END)), 0) as potensi_omzet
            ')
            ->first();

        $useMonthlyBucket = $this->shouldGroupByMonth($filters);
        $bucketExpr = $this->dateBucketExpression('p.created_at', $useMonthlyBucket);

        $trenRows = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->selectRaw("
                {$bucketExpr} as bucket,
                COALESCE(SUM(pd.subtotal), 0) as omzet,
                COALESCE(SUM(pd.subtotal - (pd.kuantitas * bu.harga_dasar)), 0) as laba,
                COALESCE(SUM(pd.kuantitas), 0) as qty
            ")
            ->groupByRaw($bucketExpr)
            ->orderBy('bucket')
            ->get();

        $unitRows = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->selectRaw('
                b.unit as unit,
                COALESCE(SUM(pd.subtotal), 0) as omzet,
                COALESCE(SUM(pd.kuantitas), 0) as qty
            ')
            ->groupBy('b.unit')
            ->get()
            ->keyBy('unit');

        $unitLabels = [];
        $unitOmzet = [];
        $unitQty = [];
        foreach (Barang::UNITS as $unitCode) {
            $uRow = $unitRows->get($unitCode);
            $unitLabels[] = $unitCode;
            $unitOmzet[] = (int) ($uRow->omzet ?? 0);
            $unitQty[] = (int) ($uRow->qty ?? 0);
        }

        return [
            'filters' => $filters,
            'kpi' => [
                'total_pesanan' => $totalPesanan,
                'total_qty' => $totalQty,
                'total_omzet' => $totalOmzet,
                'total_hpp' => $totalHpp,
                'total_diskon' => $totalDiskon,
                'estimasi_laba' => $estimasiLaba,
                'margin_persen' => $marginPersen,
                'rata_transaksi' => $rataTransaksi,
            ],
            'status_breakdown' => $statusBreakdown,
            'retur' => [
                'total_retur' => (int) ($returRow->total_retur ?? 0),
                'total_qty_retur' => $totalReturQty,
                'total_tukar' => (int) ($returRow->total_tukar ?? 0),
                'rasio_retur' => $rasioRetur,
            ],
            'stok' => [
                'total_varian' => (int) ($stokRow->total_varian ?? 0),
                'stok_habis' => (int) ($stokRow->stok_habis ?? 0),
                'stok_menipis' => (int) ($stokRow->stok_menipis ?? 0),
                'total_stok' => (int) ($stokRow->total_stok ?? 0),
                'nilai_aset' => (int) ($stokRow->nilai_aset ?? 0),
                'potensi_omzet' => (int) ($stokRow->potensi_omzet ?? 0),
            ],
            'chart_tren' => [
                'granularity' => $useMonthlyBucket ? 'month' : 'day',
                'labels' => $trenRows->map(fn (object $r): string => $this->formatBucketLabel((string) $r->bucket, $useMonthlyBucket))->values()->all(),
                'omzet' => $trenRows->map(fn (object $r): int => (int) $r->omzet)->values()->all(),
                'laba' => $trenRows->map(fn (object $r): int => (int) $r->laba)->values()->all(),
                'qty' => $trenRows->map(fn (object $r): int => (int) $r->qty)->values()->all(),
            ],
            'chart_unit' => [
                'labels' => $unitLabels,
                'omzet' => $unitOmzet,
                'qty' => $unitQty,
            ],
        ];
    }

    /**
     * DataTable Server-Side AJAX: Top Produk & Ukuran Terlaris.
     *
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function topProdukDataTable(array $params): array
    {
        $filters = $this->resolveFilters($params);
        $search = $this->extractSearch($params);
        $canRestock = (bool) auth()->user()?->can('create', StokBarang::class);

        $baseQuery = fn (bool $withSearch): QueryBuilder => DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->leftJoin('seragam_kategori as k', 'k.id', '=', 'b.kategori_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->when($withSearch && $search !== '', function (QueryBuilder $q) use ($search): void {
                $kw = "%{$search}%";
                $q->where(function (QueryBuilder $nested) use ($kw): void {
                    $nested->where('bu.id', 'like', $kw)
                        ->orWhere('b.id', 'like', $kw)
                        ->orWhere('b.nama_barang', 'like', $kw)
                        ->orWhere('bu.ukuran', 'like', $kw)
                        ->orWhere('k.nama_kategori', 'like', $kw);
                });
            })
            ->selectRaw('
                bu.id as sku_id,
                bu.ukuran as ukuran,
                COALESCE(bu.stok, 0) as sisa_stok,
                b.id as barang_id,
                b.nama_barang as nama_barang,
                b.unit as unit,
                k.nama_kategori as nama_kategori,
                COALESCE(SUM(pd.kuantitas), 0) as qty_terjual,
                COALESCE(SUM(pd.subtotal), 0) as omzet,
                COALESCE(SUM(pd.subtotal - (pd.kuantitas * bu.harga_dasar)), 0) as estimasi_laba
            ')
            ->groupBy([
                'bu.id',
                'bu.ukuran',
                'bu.stok',
                'b.id',
                'b.nama_barang',
                'b.unit',
                'k.nama_kategori',
            ]);

        return $this->buildDataTableResponse(
            $baseQuery(true),
            fn (): int => $this->countQueryRecords($baseQuery(false)),
            $params,
            [
                'sku_id' => 'bu.id',
                'barang' => 'b.nama_barang',
                'unit' => 'b.unit',
                'ukuran' => 'bu.ukuran',
                'qty_terjual' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("qty_terjual {$dir}"),
                'omzet' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("omzet {$dir}"),
                'estimasi_laba' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("estimasi_laba {$dir}"),
                'sisa_stok' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("sisa_stok {$dir}"),
            ],
            static fn (QueryBuilder $q): QueryBuilder => $q->orderByRaw('qty_terjual DESC, omzet DESC'),
            static function (object $row) use ($canRestock): array {
                $showUrl = route('admin.seragam.barang.show', $row->barang_id);
                $barangHtml = '<a href="'.e($showUrl).'" class="font-weight-semibold text-slate-800 hover:text-orange-600">'.e($row->nama_barang).'</a>'
                    .'<div class="small text-muted">'.e($row->nama_kategori ?? '-').'</div>';
                $laba = (int) $row->estimasi_laba;

                $aksi = $canRestock
                    ? '<a href="'.e(route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $row->sku_id])).'" class="btn btn-sm btn-outline-primary"><i class="fa fa-plus mr-1"></i>Restock</a>'
                    : '<a href="'.e($showUrl).'" class="btn btn-sm btn-secondary">Detail</a>';

                return [
                    'sku_id' => '<strong>'.e($row->sku_id).'</strong>',
                    'barang' => $barangHtml,
                    'unit' => SeragamHtml::statusBadge((string) $row->unit),
                    'ukuran' => '<strong>'.e($row->ukuran).'</strong>',
                    'qty_terjual' => SeragamHtml::badge(number_format((int) $row->qty_terjual, 0, ',', '.').' pcs', 'info'),
                    'omzet' => '<strong>'.e(SeragamHtml::rupiah((int) $row->omzet)).'</strong>',
                    'estimasi_laba' => '<span class="'.($laba >= 0 ? 'text-emerald-700' : 'text-rose-600').' font-weight-semibold">'.e(SeragamHtml::rupiah($laba)).'</span>',
                    'sisa_stok' => SeragamHtml::stockPill((int) $row->sisa_stok),
                    'aksi' => $aksi,
                ];
            }
        );
    }

    /**
     * DataTable Server-Side AJAX: Stok Kritis & Slow Moving.
     *
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function stokKritisDataTable(array $params): array
    {
        $filters = $this->resolveFilters($params);
        $search = $this->extractSearch($params);
        $stokMode = ($params['stok_mode'] ?? 'kritis') === 'slow' ? 'slow' : 'kritis';
        $canRestock = (bool) auth()->user()?->can('create', StokBarang::class);

        $salesAgg = DB::table('seragam_pesanan_detail as spd')
            ->join('seragam_pesanan as sp', 'sp.id', '=', 'spd.pesanan_id')
            ->when($filters['dari'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('sp.created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('sp.created_at', '<=', $filters['sampai']))
            ->where('sp.status', 'Selesai')
            ->selectRaw('spd.barang_ukuran_id, COALESCE(SUM(spd.kuantitas), 0) as qty_terjual')
            ->groupBy('spd.barang_ukuran_id');

        $baseQuery = function (bool $withSearch) use ($filters, $search, $stokMode, $salesAgg): QueryBuilder {
            $query = DB::table('seragam_barang_ukuran as bu')
                ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
                ->leftJoin('seragam_kategori as k', 'k.id', '=', 'b.kategori_id')
                ->leftJoinSub($salesAgg, 'sales_agg', 'sales_agg.barang_ukuran_id', '=', 'bu.id')
                ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
                ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']));

            if ($stokMode === 'slow') {
                $query->whereRaw('COALESCE(bu.stok, 0) > 0')
                    ->whereRaw('COALESCE(sales_agg.qty_terjual, 0) = 0');
            } else {
                $query->whereRaw('COALESCE(bu.stok, 0) <= 5');
            }

            if ($withSearch && $search !== '') {
                $kw = "%{$search}%";
                $query->where(function (QueryBuilder $nested) use ($kw): void {
                    $nested->where('bu.id', 'like', $kw)
                        ->orWhere('b.id', 'like', $kw)
                        ->orWhere('b.nama_barang', 'like', $kw)
                        ->orWhere('bu.ukuran', 'like', $kw);
                });
            }

            return $query->selectRaw('
                bu.id as sku_id,
                bu.ukuran as ukuran,
                COALESCE(bu.stok, 0) as sisa_stok,
                bu.harga_dasar as harga_dasar,
                b.id as barang_id,
                b.nama_barang as nama_barang,
                b.unit as unit,
                k.nama_kategori as nama_kategori,
                COALESCE(sales_agg.qty_terjual, 0) as qty_terjual
            ');
        };

        return $this->buildDataTableResponse(
            $baseQuery(true),
            fn (): int => $this->countQueryRecords($baseQuery(false)),
            $params,
            [
                'sku_id' => 'bu.id',
                'barang' => 'b.nama_barang',
                'unit' => 'b.unit',
                'ukuran' => 'bu.ukuran',
                'qty_terjual' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("COALESCE(sales_agg.qty_terjual, 0) {$dir}"),
                'sisa_stok' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("COALESCE(bu.stok, 0) {$dir}"),
                'nilai_aset' => static fn (QueryBuilder $q, string $dir): QueryBuilder => $q->orderByRaw("(COALESCE(bu.stok, 0) * bu.harga_dasar) {$dir}"),
            ],
            static function (QueryBuilder $q) use ($stokMode): void {
                if ($stokMode === 'slow') {
                    $q->orderByRaw('(COALESCE(bu.stok, 0) * bu.harga_dasar) DESC, COALESCE(bu.stok, 0) DESC');
                } else {
                    $q->orderByRaw('COALESCE(bu.stok, 0) ASC, COALESCE(sales_agg.qty_terjual, 0) DESC');
                }
            },
            static function (object $row) use ($canRestock): array {
                $showUrl = route('admin.seragam.barang.show', $row->barang_id);
                $barangHtml = '<a href="'.e($showUrl).'" class="font-weight-semibold text-slate-800 hover:text-orange-600">'.e($row->nama_barang).'</a>'
                    .'<div class="small text-muted">'.e($row->nama_kategori ?? '-').'</div>';
                $nilaiAset = (int) $row->sisa_stok * (int) $row->harga_dasar;
                $aksi = $canRestock
                    ? '<a href="'.e(route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $row->sku_id])).'" class="btn btn-sm btn-primary"><i class="fa fa-plus mr-1"></i>Restock</a>'
                    : '<a href="'.e($showUrl).'" class="btn btn-sm btn-secondary">Detail</a>';

                return [
                    'sku_id' => '<strong>'.e($row->sku_id).'</strong>',
                    'barang' => $barangHtml,
                    'unit' => SeragamHtml::statusBadge((string) $row->unit),
                    'ukuran' => '<strong>'.e($row->ukuran).'</strong>',
                    'qty_terjual' => SeragamHtml::badge(number_format((int) $row->qty_terjual, 0, ',', '.').' pcs', 'secondary'),
                    'sisa_stok' => SeragamHtml::stockPill((int) $row->sisa_stok),
                    'nilai_aset' => e(SeragamHtml::rupiah($nilaiAset)),
                    'aksi' => $aksi,
                ];
            }
        );
    }

    /**
     * Rekap gabungan Kategori dan Supplier untuk tab Rekap Statistik.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array{kategori: array<int, array<string, mixed>>, supplier: array<int, array<string, mixed>>}
     */
    public function rekapKelompok(array $rawFilters = []): array
    {
        $filters = $this->resolveFilters($rawFilters);

        $salesByKategori = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->selectRaw('
                b.kategori_id,
                COALESCE(SUM(pd.kuantitas), 0) as qty_terjual,
                COALESCE(SUM(pd.subtotal), 0) as omzet,
                COALESCE(SUM(pd.subtotal - (pd.kuantitas * bu.harga_dasar)), 0) as estimasi_laba
            ')
            ->groupBy('b.kategori_id');

        $stockByKategori = DB::table('seragam_barang as b')
            ->leftJoin('seragam_barang_ukuran as bu', 'bu.barang_id', '=', 'b.id')
            ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']))
            ->selectRaw('
                b.kategori_id,
                COUNT(DISTINCT b.id) as jumlah_barang,
                COALESCE(SUM(COALESCE(bu.stok, 0)), 0) as sisa_stok
            ')
            ->groupBy('b.kategori_id');

        $kategoriRows = DB::table('seragam_kategori as k')
            ->leftJoinSub($stockByKategori, 'stk', 'stk.kategori_id', '=', 'k.id')
            ->leftJoinSub($salesByKategori, 'sls', 'sls.kategori_id', '=', 'k.id')
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('k.id', $filters['kategori_id']))
            ->selectRaw('
                k.id,
                k.nama_kategori,
                COALESCE(stk.jumlah_barang, 0) as jumlah_barang,
                COALESCE(stk.sisa_stok, 0) as sisa_stok,
                COALESCE(sls.qty_terjual, 0) as qty_terjual,
                COALESCE(sls.omzet, 0) as omzet,
                COALESCE(sls.estimasi_laba, 0) as estimasi_laba
            ')
            ->orderByRaw('COALESCE(sls.omzet, 0) DESC, k.nama_kategori ASC')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (string) $row->id,
                'nama' => (string) $row->nama_kategori,
                'jumlah_barang' => (int) $row->jumlah_barang,
                'sisa_stok' => (int) $row->sisa_stok,
                'qty_terjual' => (int) $row->qty_terjual,
                'omzet' => (int) $row->omzet,
                'estimasi_laba' => (int) $row->estimasi_laba,
            ])
            ->values()
            ->all();

        $salesBySupplier = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->tap(fn (QueryBuilder $q) => $this->applySalesFilters($q, $filters, includeStatus: true))
            ->selectRaw('
                b.supplier_id,
                COALESCE(SUM(pd.kuantitas), 0) as qty_terjual,
                COALESCE(SUM(pd.subtotal), 0) as omzet,
                COALESCE(SUM(pd.subtotal - (pd.kuantitas * bu.harga_dasar)), 0) as estimasi_laba
            ')
            ->groupBy('b.supplier_id');

        $stockBySupplier = DB::table('seragam_barang as b')
            ->leftJoin('seragam_barang_ukuran as bu', 'bu.barang_id', '=', 'b.id')
            ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']))
            ->selectRaw('
                b.supplier_id,
                COUNT(DISTINCT b.id) as jumlah_barang,
                COALESCE(SUM(COALESCE(bu.stok, 0)), 0) as sisa_stok
            ')
            ->groupBy('b.supplier_id');

        $supplierRows = DB::table('seragam_supplier as s')
            ->leftJoinSub($stockBySupplier, 'stk', 'stk.supplier_id', '=', 's.id')
            ->leftJoinSub($salesBySupplier, 'sls', 'sls.supplier_id', '=', 's.id')
            ->selectRaw('
                s.id,
                s.nama_supplier,
                COALESCE(stk.jumlah_barang, 0) as jumlah_barang,
                COALESCE(stk.sisa_stok, 0) as sisa_stok,
                COALESCE(sls.qty_terjual, 0) as qty_terjual,
                COALESCE(sls.omzet, 0) as omzet,
                COALESCE(sls.estimasi_laba, 0) as estimasi_laba
            ')
            ->orderByRaw('COALESCE(sls.omzet, 0) DESC, s.nama_supplier ASC')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (string) $row->id,
                'nama' => (string) $row->nama_supplier,
                'jumlah_barang' => (int) $row->jumlah_barang,
                'sisa_stok' => (int) $row->sisa_stok,
                'qty_terjual' => (int) $row->qty_terjual,
                'omzet' => (int) $row->omzet,
                'estimasi_laba' => (int) $row->estimasi_laba,
            ])
            ->values()
            ->all();

        return [
            'kategori' => $kategoriRows,
            'supplier' => $supplierRows,
        ];
    }

    /**
     * @param  array{dari: ?string, sampai: ?string, unit: string, kategori_id: string, status: string}  $filters
     */
    private function applySalesFilters(QueryBuilder $query, array $filters, bool $includeStatus): QueryBuilder
    {
        return $query
            ->when($filters['dari'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('p.created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn (QueryBuilder $q): QueryBuilder => $q->whereDate('p.created_at', '<=', $filters['sampai']))
            ->when($filters['unit'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn (QueryBuilder $q): QueryBuilder => $q->where('b.kategori_id', $filters['kategori_id']))
            ->when($includeStatus && $filters['status'] !== 'all', fn (QueryBuilder $q): QueryBuilder => $q->where('p.status', $filters['status']));
    }

    /**
     * @param  array{preset: string, dari: ?string, sampai: ?string}  $filters
     */
    private function shouldGroupByMonth(array $filters): bool
    {
        if ($filters['preset'] === 'year' || $filters['preset'] === 'all') {
            return true;
        }

        if ($filters['dari'] === null || $filters['sampai'] === null) {
            return true;
        }

        return Carbon::parse($filters['dari'])->diffInDays(Carbon::parse($filters['sampai'])) > 62;
    }

    private function dateBucketExpression(string $column, bool $byMonth): string
    {
        $driver = DB::connection()->getDriverName();

        if ($byMonth) {
            return $driver === 'sqlite'
                ? "strftime('%Y-%m', {$column})"
                : "DATE_FORMAT({$column}, '%Y-%m')";
        }

        return $driver === 'sqlite'
            ? "date({$column})"
            : "DATE({$column})";
    }

    private function formatBucketLabel(string $bucket, bool $byMonth): string
    {
        try {
            if ($byMonth) {
                return Carbon::createFromFormat('!Y-m', $bucket)->translatedFormat('M Y');
            }

            return Carbon::parse($bucket)->format('d/m');
        } catch (\Throwable) {
            return $bucket;
        }
    }

    private function parseDateOrNull(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
