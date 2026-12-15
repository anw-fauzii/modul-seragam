<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Support\SeragamSize;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

class SeragamPdfReportService extends BaseSeragamService
{
    public function __construct(
        protected SeragamStatistikService $statistikService
    ) {}

    /**
     * Menyiapkan data lengkap untuk PDF Matriks Data Stok & Valuasi Seragam (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function stokBarangReport(array $filters = []): array
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $kategoriId = trim((string) ($filters['kategori_id'] ?? ''));
        $barangId = trim((string) ($filters['barang_id'] ?? ''));
        $stokStatus = trim((string) ($filters['stok_status'] ?? ''));

        $barangs = Barang::query()
            ->with([
                'kategori',
                'supplier',
                'ukurans' => function (Relation $query) use ($stokStatus): void {
                    if ($stokStatus !== '') {
                        $this->applyStokStatusConstraint($query, $stokStatus);
                    }
                    $query->orderBy('ukuran');
                },
            ])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $kw = "%{$search}%";
                $q->where(function (Builder $nested) use ($kw): void {
                    $nested->where('id', 'like', $kw)
                        ->orWhere('nama_barang', 'like', $kw)
                        ->orWhereHas('ukurans', function (Builder $ukuranQuery) use ($kw): void {
                            $ukuranQuery->where('id', 'like', $kw)
                                ->orWhere('ukuran', 'like', $kw);
                        });
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), fn (Builder $q): Builder => $q->where('unit', $unit))
            ->when($kategoriId !== '', fn (Builder $q): Builder => $q->where('kategori_id', $kategoriId))
            ->when($barangId !== '', fn (Builder $q): Builder => $q->where('id', $barangId))
            ->when($stokStatus !== '', function (Builder $q) use ($stokStatus): void {
                $q->whereHas('ukurans', fn (Builder $ukuranQuery): Builder|Relation => $this->applyStokStatusConstraint($ukuranQuery, $stokStatus));
            })
            ->orderBy('unit')
            ->orderBy('nama_barang')
            ->get();

        $totalVarian = 0;
        $totalStok = 0;
        $stokHabis = 0;
        $stokMenipis = 0;
        $nilaiAset = 0;
        $potensiOmzet = 0;

        foreach ($barangs as $barang) {
            $sortedUkurans = SeragamSize::sortCollection($barang->ukurans);
            $barang->setRelation('ukurans', $sortedUkurans);

            foreach ($sortedUkurans as $ukuran) {
                $qty = (int) ($ukuran->stok ?? 0);
                $hargaBersih = $ukuran->hargaSetelahDiskon();
                $totalVarian++;
                $totalStok += $qty;
                if ($qty <= 0) {
                    $stokHabis++;
                } elseif ($qty <= 5) {
                    $stokMenipis++;
                }
                $nilaiAset += $qty * (int) $ukuran->harga_dasar;
                $potensiOmzet += $qty * $hargaBersih;
            }
        }

        $filterInfo = [];
        if (in_array($unit, Barang::UNITS, true)) {
            $filterInfo['Unit'] = $unit;
        }
        if ($kategoriId !== '') {
            $kategori = Kategori::query()->find($kategoriId);
            $filterInfo['Kategori'] = $kategori?->nama_kategori ?? $kategoriId;
        }
        if ($barangId !== '') {
            $barang = Barang::query()->find($barangId);
            $filterInfo['Barang'] = $barang?->nama_barang ?? $barangId;
        }
        if ($stokStatus !== '') {
            $filterInfo['Kondisi Stok'] = match ($stokStatus) {
                'habis' => 'Stok Habis (0)',
                'menipis' => 'Stok Menipis (1-5)',
                'aman' => 'Stok Aman (>5)',
                default => $stokStatus,
            };
        }
        if ($search !== '') {
            $filterInfo['Pencarian'] = $search;
        }

        return [
            'barangs' => $barangs,
            'summary' => [
                'total_barang' => $barangs->count(),
                'total_varian' => $totalVarian,
                'total_stok' => $totalStok,
                'stok_habis' => $stokHabis,
                'stok_menipis' => $stokMenipis,
                'nilai_aset' => $nilaiAset,
                'potensi_omzet' => $potensiOmzet,
                'potensi_laba' => $potensiOmzet - $nilaiAset,
            ],
            'filterInfo' => $filterInfo,
        ];
    }

    /**
     * Menyiapkan data laporan eksekutif penjualan & laba dari halaman Statistik (anti N+1).
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function penjualanStatistikReport(array $rawFilters = []): array
    {
        $overview = $this->statistikService->overview($rawFilters);
        $rekap = $this->statistikService->rekapKelompok($rawFilters);
        $filters = $overview['filters'];

        $topProduks = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->join('seragam_barang_ukuran as bu', 'bu.id', '=', 'pd.barang_ukuran_id')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->leftJoin('seragam_kategori as k', 'k.id', '=', 'b.kategori_id')
            ->when($filters['dari'] !== null, fn ($q) => $q->whereDate('p.created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn ($q) => $q->whereDate('p.created_at', '<=', $filters['sampai']))
            ->when($filters['unit'] !== '', fn ($q) => $q->where('b.unit', $filters['unit']))
            ->when($filters['kategori_id'] !== '', fn ($q) => $q->where('b.kategori_id', $filters['kategori_id']))
            ->when($filters['status'] !== 'all', fn ($q) => $q->where('p.status', $filters['status']))
            ->selectRaw('
                bu.id as sku_id,
                bu.ukuran as ukuran,
                COALESCE(bu.stok, 0) as sisa_stok,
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
                'b.nama_barang',
                'b.unit',
                'k.nama_kategori',
            ])
            ->orderByRaw('qty_terjual DESC, omzet DESC')
            ->limit(30)
            ->get();

        $pesanans = Pesanan::query()
            ->with(array_merge(
                ['user', 'details.barangUkuran.barang'],
                Pesanan::SISWA_EAGER_RELATIONS
            ))
            ->when($filters['dari'] !== null, fn (Builder $q): Builder => $q->whereDate('created_at', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn (Builder $q): Builder => $q->whereDate('created_at', '<=', $filters['sampai']))
            ->when($filters['status'] !== 'all', fn (Builder $q): Builder => $q->where('status', $filters['status']))
            ->when($filters['unit'] !== '' || $filters['kategori_id'] !== '', function (Builder $q) use ($filters): void {
                $q->whereHas('details.barangUkuran.barang', function (Builder $bq) use ($filters): void {
                    $bq->when($filters['unit'] !== '', fn (Builder $nq): Builder => $nq->where('unit', $filters['unit']))
                        ->when($filters['kategori_id'] !== '', fn (Builder $nq): Builder => $nq->where('kategori_id', $filters['kategori_id']));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $filterInfo = [
            'Periode' => $filters['periode_label'],
            'Status' => $filters['status'] === 'all' ? 'Semua Status' : $filters['status'],
        ];
        if ($filters['unit'] !== '') {
            $filterInfo['Unit'] = $filters['unit'];
        }
        if ($filters['kategori_id'] !== '') {
            $kategori = Kategori::query()->find($filters['kategori_id']);
            $filterInfo['Kategori'] = $kategori?->nama_kategori ?? $filters['kategori_id'];
        }

        return [
            'overview' => $overview,
            'rekap' => $rekap,
            'topProduks' => $topProduks,
            'pesanans' => $pesanans,
            'filterInfo' => $filterInfo,
        ];
    }

    /**
     * Menyiapkan data PDF daftar pesanan / penjualan dari halaman Pesanan (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function pesananDaftarReport(array $filters = []): array
    {
        $search = $this->extractSearch($filters);
        $status = trim((string) ($filters['status'] ?? ''));

        $query = Pesanan::query()
            ->with(array_merge(
                ['user', 'details.barangUkuran.barang'],
                Pesanan::SISWA_EAGER_RELATIONS
            ))
            ->withCount('details')
            ->filterSearch($search);

        $pesanans = $query
            ->when(in_array($status, Pesanan::STATUSES, true), fn (Builder $q): Builder => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $totalQty = 0;
        $totalOmzet = 0;
        $statusCounts = array_fill_keys(Pesanan::STATUSES, 0);

        foreach ($pesanans as $pesanan) {
            $totalOmzet += (int) $pesanan->total_harga;
            $statusCounts[$pesanan->status] = ($statusCounts[$pesanan->status] ?? 0) + 1;
            foreach ($pesanan->details as $detail) {
                $totalQty += (int) $detail->kuantitas;
            }
        }

        $filterInfo = [];
        if (in_array($status, Pesanan::STATUSES, true)) {
            $filterInfo['Status'] = $status;
        }
        if ($search !== '') {
            $filterInfo['Pencarian'] = $search;
        }

        return [
            'pesanans' => $pesanans,
            'summary' => [
                'total_transaksi' => $pesanans->count(),
                'total_qty' => $totalQty,
                'total_omzet' => $totalOmzet,
                'status_counts' => $statusCounts,
            ],
            'filterInfo' => $filterInfo,
        ];
    }

    public function loadPesananNota(Pesanan $pesanan): Pesanan
    {
        return $pesanan->load(array_merge(
            [
                'user',
                'details.barangUkuran.barang',
                'returs.details.pesananDetail.barangUkuran.barang',
                'returs.details.barangUkuran.barang',
            ],
            Pesanan::SISWA_EAGER_RELATIONS
        ));
    }
}
