<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StockOpname;
use App\Models\Admin\Seragam\StokBarang;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Throwable;

class KartuStokService extends BaseSeragamService
{
    /** @var array<string, string> */
    public const array SUMBER_LABELS = [
        'stok_masuk' => 'Restock / Masuk',
        'stok_keluar' => 'Koreksi Keluar',
        'opname' => 'Stock Opname',
        'penjualan' => 'Penjualan',
        'retur' => 'Retur / Tukar',
    ];

    /**
     * Opsi dropdown pilihan SKU untuk halaman Kartu Stok.
     *
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        $ukurans = BarangUkuran::query()
            ->with('barang.kategori')
            ->orderBy('barang_id')
            ->orderBy('ukuran')
            ->get();

        return [
            'barangUkurans' => SeragamSize::sortSkuList($ukurans),
            'units' => Barang::UNITS,
            'sumberOptions' => self::SUMBER_LABELS,
        ];
    }

    /**
     * DataTables ringkasan pergerakan stok seluruh SKU dalam 1 query agregat (anti N+1).
     *
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function summaryDataTable(array $params): array
    {
        $search = $this->extractSearch($params);
        $unit = trim((string) ($params['unit'] ?? ''));

        $mutasiSub = DB::table('seragam_stok_barang')
            ->selectRaw('
                barang_ukuran_id,
                COALESCE(SUM(CASE WHEN stok > 0 THEN stok ELSE 0 END), 0) as qty_mutasi_masuk,
                COALESCE(SUM(CASE WHEN stok < 0 THEN ABS(stok) ELSE 0 END), 0) as qty_mutasi_keluar
            ')
            ->groupBy('barang_ukuran_id');

        $penjualanSub = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->where('p.status', '!=', 'Gagal')
            ->selectRaw('pd.barang_ukuran_id, COALESCE(SUM(pd.kuantitas), 0) as qty_terjual')
            ->groupBy('pd.barang_ukuran_id');

        $returMasukSub = DB::table('seragam_retur_detail as rd')
            ->join('seragam_pesanan_detail as pd', 'pd.id', '=', 'rd.pesanan_detail_id')
            ->selectRaw('pd.barang_ukuran_id, COALESCE(SUM(rd.kuantitas), 0) as qty_retur_masuk')
            ->groupBy('pd.barang_ukuran_id');

        $returKeluarSub = DB::table('seragam_retur_detail')
            ->whereNotNull('barang_ukuran_id')
            ->selectRaw('barang_ukuran_id, COALESCE(SUM(kuantitas), 0) as qty_retur_keluar')
            ->groupBy('barang_ukuran_id');

        $filteredQuery = DB::table('seragam_barang_ukuran as bu')
            ->join('seragam_barang as b', 'b.id', '=', 'bu.barang_id')
            ->leftJoin('seragam_kategori as k', 'k.id', '=', 'b.kategori_id')
            ->leftJoinSub($mutasiSub, 'ms', static fn ($join) => $join->on('ms.barang_ukuran_id', '=', 'bu.id'))
            ->leftJoinSub($penjualanSub, 'pj', static fn ($join) => $join->on('pj.barang_ukuran_id', '=', 'bu.id'))
            ->leftJoinSub($returMasukSub, 'rm', static fn ($join) => $join->on('rm.barang_ukuran_id', '=', 'bu.id'))
            ->leftJoinSub($returKeluarSub, 'rk', static fn ($join) => $join->on('rk.barang_ukuran_id', '=', 'bu.id'))
            ->when(in_array($unit, Barang::UNITS, true), static fn (QueryBuilder $q): QueryBuilder => $q->where('b.unit', $unit))
            ->when($search !== '', static function (QueryBuilder $q) use ($search): void {
                $kw = "%{$search}%";
                $q->where(static function (QueryBuilder $nested) use ($kw): void {
                    $nested->where('bu.id', 'like', $kw)
                        ->orWhere('bu.ukuran', 'like', $kw)
                        ->orWhere('b.nama_barang', 'like', $kw);
                });
            })
            ->selectRaw('
                bu.id as id,
                bu.ukuran as ukuran,
                COALESCE(bu.stok, 0) as stok_aktual,
                b.id as barang_id,
                b.nama_barang as nama_barang,
                b.unit as unit,
                k.nama_kategori as nama_kategori,
                (COALESCE(ms.qty_mutasi_masuk, 0) + COALESCE(rm.qty_retur_masuk, 0)) as total_masuk,
                (COALESCE(ms.qty_mutasi_keluar, 0) + COALESCE(pj.qty_terjual, 0) + COALESCE(rk.qty_retur_keluar, 0)) as total_keluar
            ');

        return $this->buildDataTableResponse(
            $filteredQuery,
            static fn (): int => BarangUkuran::query()->count(),
            $params,
            [
                'id' => 'bu.id',
                'barang' => 'b.nama_barang',
                'unit' => 'b.unit',
                'ukuran' => 'bu.ukuran',
                'total_masuk' => 'total_masuk',
                'total_keluar' => 'total_keluar',
                'stok_aktual' => 'bu.stok',
            ],
            static fn (QueryBuilder $q): QueryBuilder => $q->orderBy('b.unit')->orderBy('b.nama_barang')->orderBy('bu.ukuran'),
            static function (object $row): array {
                $kartuUrl = route('admin.seragam.kartu-stok.index', ['barang_ukuran_id' => $row->id]);
                $barangHtml = '<a href="'.e($kartuUrl).'" class="font-weight-bold text-slate-800 hover:text-orange-600">'.e((string) $row->nama_barang).'</a>'
                    .'<div class="small text-muted">'.e((string) ($row->nama_kategori ?? '-')).'</div>';

                return [
                    'id' => '<a href="'.e($kartuUrl).'" class="font-weight-bold text-orange-600">'.e((string) $row->id).'</a>',
                    'barang' => $barangHtml,
                    'unit' => SeragamHtml::statusBadge((string) $row->unit),
                    'ukuran' => SeragamHtml::badge((string) $row->ukuran, 'secondary'),
                    'total_masuk' => '<span class="text-emerald-700 font-weight-semibold">+'.number_format((int) $row->total_masuk, 0, ',', '.').'</span>',
                    'total_keluar' => '<span class="text-rose-600 font-weight-semibold">-'.number_format((int) $row->total_keluar, 0, ',', '.').'</span>',
                    'stok_aktual' => SeragamHtml::stockPill((int) $row->stok_aktual),
                    'aksi' => '<a href="'.e($kartuUrl).'" class="btn btn-sm btn-outline-primary px-2 py-1" style="white-space: nowrap;">'
                        .'<i class="fa fa-clipboard-list mr-1"></i> Kartu Stok'
                        .'</a>',
                ];
            }
        );
    }

    /**
     * Menyusun buku besar (Stock Card) kronologis dan akurat secara matematis untuk satu SKU.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function ledgerForSku(string $barangUkuranId, array $rawFilters = []): array
    {
        $ukuran = BarangUkuran::query()
            ->with(['barang.kategori', 'barang.supplier'])
            ->findOrFail($barangUkuranId);

        $dari = $this->parseDateOrNull($rawFilters['dari'] ?? null);
        $sampai = $this->parseDateOrNull($rawFilters['sampai'] ?? null);
        if ($dari !== null && $sampai !== null && $dari->greaterThan($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $sumberFilter = trim((string) ($rawFilters['sumber'] ?? ''));
        if (! array_key_exists($sumberFilter, self::SUMBER_LABELS)) {
            $sumberFilter = '';
        }

        $entries = $this->collectChronologicalMovements($barangUkuranId);
        $currentSystemStok = (int) ($ukuran->stok ?? 0);
        $allTimeNetDelta = array_sum(array_column($entries, 'qty'));
        $unrecordedOpening = $currentSystemStok - $allTimeNetDelta;

        $dariBoundary = $dari?->startOfDay()->format('Y-m-d H:i:s');
        $sampaiBoundary = $sampai?->endOfDay()->format('Y-m-d H:i:s');

        $saldoAwalPeriode = $unrecordedOpening;
        $runningSaldo = $unrecordedOpening;
        $periodEntries = [];

        foreach ($entries as $entry) {
            $trxAt = $entry['trx_at'];
            if ($dariBoundary !== null && $trxAt < $dariBoundary) {
                $saldoAwalPeriode += $entry['qty'];
                $runningSaldo += $entry['qty'];

                continue;
            }

            if ($sampaiBoundary !== null && $trxAt > $sampaiBoundary) {
                continue;
            }

            $runningSaldo += $entry['qty'];
            $entry['masuk'] = $entry['qty'] > 0 ? $entry['qty'] : 0;
            $entry['keluar'] = $entry['qty'] < 0 ? abs($entry['qty']) : 0;
            $entry['saldo_setelah'] = $runningSaldo;
            $periodEntries[] = $entry;
        }

        $saldoAkhirPeriode = $runningSaldo;
        $visibleEntries = $sumberFilter === ''
            ? $periodEntries
            : array_values(array_filter($periodEntries, static fn (array $e): bool => $e['sumber_key'] === $sumberFilter));

        $totalMasuk = array_sum(array_column($visibleEntries, 'masuk'));
        $totalKeluar = array_sum(array_column($visibleEntries, 'keluar'));

        $filterInfo = [
            'Kode SKU' => $ukuran->id,
            'Produk' => trim(($ukuran->barang?->nama_barang ?? '-').' ('.$ukuran->ukuran.')'),
        ];
        if ($dari !== null || $sampai !== null) {
            $filterInfo['Periode'] = ($dari?->format('d/m/Y') ?? 'Awal').' s/d '.($sampai?->format('d/m/Y') ?? 'Sekarang');
        }
        if ($sumberFilter !== '') {
            $filterInfo['Sumber'] = self::SUMBER_LABELS[$sumberFilter];
        }

        return [
            'ukuran' => $ukuran,
            'entries' => $visibleEntries,
            'summary' => [
                'unrecorded_opening' => $unrecordedOpening,
                'saldo_awal' => $saldoAwalPeriode,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo_akhir' => $saldoAkhirPeriode,
                'stok_aktual' => $currentSystemStok,
                'jumlah_transaksi' => count($visibleEntries),
            ],
            'filters' => [
                'barang_ukuran_id' => $ukuran->id,
                'dari' => $dari?->toDateString() ?? '',
                'sampai' => $sampai?->toDateString() ?? '',
                'sumber' => $sumberFilter,
            ],
            'filterInfo' => $filterInfo,
        ];
    }

    /**
     * Mengambil dan menggabungkan 4 sumber pergerakan stok SKU secara kronologis (4 query terindeks, anti N+1).
     *
     * @return list<array{
     *     trx_at: string,
     *     sort_group: int,
     *     sort_id: int|string,
     *     sumber_key: string,
     *     sumber_label: string,
     *     badge_color: string,
     *     ref_code: string,
     *     ref_url: string|null,
     *     keterangan: string,
     *     petugas: string,
     *     qty: int
     * }>
     */
    private function collectChronologicalMovements(string $barangUkuranId): array
    {
        $movements = [];

        $mutasiRows = DB::table('seragam_stok_barang as sb')
            ->leftJoin('users as u', 'u.id', '=', 'sb.user_id')
            ->where('sb.barang_ukuran_id', $barangUkuranId)
            ->select([
                'sb.id',
                'sb.stok',
                'sb.jenis',
                'sb.keterangan',
                'sb.opname_id',
                'sb.created_at',
                'u.name as petugas',
            ])
            ->get();

        foreach ($mutasiRows as $row) {
            $qty = (int) $row->stok;
            $jenis = (string) ($row->jenis ?? StokBarang::JENIS_MUTASI);
            $isOpname = $row->opname_id !== null || $jenis === StokBarang::JENIS_OPNAME;
            $sumberKey = $isOpname ? 'opname' : ($qty >= 0 ? 'stok_masuk' : 'stok_keluar');
            $refCode = $isOpname && $row->opname_id !== null ? (string) $row->opname_id : 'MTS-'.$row->id;
            $refUrl = $isOpname && $row->opname_id !== null
                ? route('admin.seragam.stock-opname.show', $row->opname_id)
                : null;

            $defaultNote = StokBarang::JENIS_LABELS[$jenis] ?? ($qty >= 0 ? 'Mutasi Stok Masuk' : 'Koreksi Stok Keluar');
            $note = trim((string) ($row->keterangan ?? ''));

            $movements[] = [
                'trx_at' => $this->normalizeTimestamp($row->created_at),
                'sort_group' => 1,
                'sort_id' => (int) $row->id,
                'sumber_key' => $sumberKey,
                'sumber_label' => $isOpname ? 'Stock Opname' : (StokBarang::JENIS_LABELS[$jenis] ?? 'Mutasi Stok'),
                'badge_color' => $isOpname ? 'info' : ($qty >= 0 ? 'success' : 'warning'),
                'ref_code' => $refCode,
                'ref_url' => $refUrl,
                'keterangan' => $note !== '' ? $note : $defaultNote,
                'petugas' => (string) ($row->petugas ?? '-'),
                'qty' => $qty,
            ];
        }

        $penjualanRows = DB::table('seragam_pesanan_detail as pd')
            ->join('seragam_pesanan as p', 'p.id', '=', 'pd.pesanan_id')
            ->leftJoin('akademik_master_siswa as s', 's.nis', '=', 'p.siswa_nis')
            ->leftJoin('akademik_master_kelas as k', 'k.id', '=', 's.akademik_master_kelas_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->where('pd.barang_ukuran_id', $barangUkuranId)
            ->where('p.status', '!=', 'Gagal')
            ->selectRaw('
                pd.id,
                pd.kuantitas,
                p.id as pesanan_id,
                p.status as pesanan_status,
                p.nama_siswa,
                p.kelas,
                s.nama_lengkap as master_nama_siswa,
                k.nama_kelas as master_nama_kelas,
                COALESCE(p.created_at, pd.created_at) as trx_at,
                u.name as petugas
            ')
            ->get();

        foreach ($penjualanRows as $row) {
            $namaSiswa = trim((string) ($row->master_nama_siswa ?: ($row->nama_siswa ?? '')));
            $namaKelas = trim((string) ($row->master_nama_kelas ?: ($row->kelas ?? '')));
            $labelSiswa = $namaSiswa !== '' ? $namaSiswa.($namaKelas !== '' ? " ({$namaKelas})" : '') : 'Siswa';

            $movements[] = [
                'trx_at' => $this->normalizeTimestamp($row->trx_at),
                'sort_group' => 2,
                'sort_id' => (int) $row->id,
                'sumber_key' => 'penjualan',
                'sumber_label' => 'Penjualan ('.$row->pesanan_status.')',
                'badge_color' => 'danger',
                'ref_code' => (string) $row->pesanan_id,
                'ref_url' => route('admin.seragam.pesanan.show', $row->pesanan_id),
                'keterangan' => 'Pesanan '.$labelSiswa,
                'petugas' => (string) ($row->petugas ?? '-'),
                'qty' => -1 * (int) $row->kuantitas,
            ];
        }

        $returInRows = DB::table('seragam_retur_detail as rd')
            ->join('seragam_retur as r', 'r.id', '=', 'rd.retur_id')
            ->join('seragam_pesanan_detail as pd', 'pd.id', '=', 'rd.pesanan_detail_id')
            ->join('seragam_pesanan as p', 'p.id', '=', 'r.pesanan_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->where('pd.barang_ukuran_id', $barangUkuranId)
            ->selectRaw('
                rd.id,
                rd.kuantitas,
                r.id as retur_id,
                r.pesanan_id,
                COALESCE(r.created_at, rd.created_at) as trx_at,
                u.name as petugas
            ')
            ->get();

        foreach ($returInRows as $row) {
            $movements[] = [
                'trx_at' => $this->normalizeTimestamp($row->trx_at),
                'sort_group' => 3,
                'sort_id' => (int) $row->id,
                'sumber_key' => 'retur',
                'sumber_label' => 'Retur Masuk',
                'badge_color' => 'info',
                'ref_code' => (string) $row->retur_id,
                'ref_url' => route('admin.seragam.retur.show', $row->retur_id),
                'keterangan' => 'Barang dikembalikan dari invoice '.$row->pesanan_id,
                'petugas' => (string) ($row->petugas ?? '-'),
                'qty' => (int) $row->kuantitas,
            ];
        }

        $returOutRows = DB::table('seragam_retur_detail as rd')
            ->join('seragam_retur as r', 'r.id', '=', 'rd.retur_id')
            ->join('seragam_pesanan as p', 'p.id', '=', 'r.pesanan_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->where('rd.barang_ukuran_id', $barangUkuranId)
            ->selectRaw('
                rd.id,
                rd.kuantitas,
                r.id as retur_id,
                r.pesanan_id,
                COALESCE(r.created_at, rd.created_at) as trx_at,
                u.name as petugas
            ')
            ->get();

        foreach ($returOutRows as $row) {
            $movements[] = [
                'trx_at' => $this->normalizeTimestamp($row->trx_at),
                'sort_group' => 4,
                'sort_id' => (int) $row->id,
                'sumber_key' => 'retur',
                'sumber_label' => 'Tukar Retur Keluar',
                'badge_color' => 'warning',
                'ref_code' => (string) $row->retur_id,
                'ref_url' => route('admin.seragam.retur.show', $row->retur_id),
                'keterangan' => 'Barang pengganti untuk invoice '.$row->pesanan_id,
                'petugas' => (string) ($row->petugas ?? '-'),
                'qty' => -1 * (int) $row->kuantitas,
            ];
        }

        usort($movements, static function (array $a, array $b): int {
            $cmpDate = strcmp($a['trx_at'], $b['trx_at']);
            if ($cmpDate !== 0) {
                return $cmpDate;
            }

            $cmpGroup = $a['sort_group'] <=> $b['sort_group'];
            if ($cmpGroup !== 0) {
                return $cmpGroup;
            }

            return $a['sort_id'] <=> $b['sort_id'];
        });

        return $movements;
    }

    /**
     * Mengekspor helper label unit cakupan untuk StockOpname agar tidak duplikat.
     *
     * @return list<string>
     */
    public static function availableOpnameUnits(): array
    {
        return StockOpname::UNITS;
    }

    private function parseDateOrNull(mixed $raw): ?CarbonImmutable
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($raw));
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeTimestamp(mixed $raw): string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return '1970-01-01 00:00:00';
        }

        try {
            return CarbonImmutable::parse($raw)->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return (string) $raw;
        }
    }
}

