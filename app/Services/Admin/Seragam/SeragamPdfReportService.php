<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\User;
use App\Support\SeragamBarcode;
use App\Support\SeragamPdf;
use App\Support\SeragamSize;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

class SeragamPdfReportService extends BaseSeragamService
{
    public const string DEFAULT_BARCODE_PAPER = '33x15-2';

    /**
     * Preset ukuran label stiker polos (mendukung printer thermal Xprinter XP-410B & A4 polos).
     *
     * @var array<string, array{label: string, width_mm: float|null, height_mm: float|null, thermal: bool, cols: int}>
     */
    public const array BARCODE_PAPER_PRESETS = [
        '33x15-2' => ['label' => '33 × 15 mm (2 Kolom — XP-410B)', 'width_mm' => 70.0, 'height_mm' => 15.0, 'thermal' => true, 'cols' => 2],
        '33x15-3' => ['label' => '33 × 15 mm (3 Kolom — XP-410B)', 'width_mm' => 105.0, 'height_mm' => 15.0, 'thermal' => true, 'cols' => 3],
        '33x19-2' => ['label' => '33 × 19 mm (2 Kolom — XP-410B)', 'width_mm' => 70.0, 'height_mm' => 19.0, 'thermal' => true, 'cols' => 2],
        '50x30' => ['label' => '50 × 30 mm (1 Kolom — XP-410B)', 'width_mm' => 50.0, 'height_mm' => 30.0, 'thermal' => true, 'cols' => 1],
        '40x30' => ['label' => '40 × 30 mm (1 Kolom — XP-410B)', 'width_mm' => 40.0, 'height_mm' => 30.0, 'thermal' => true, 'cols' => 1],
        '58x40' => ['label' => '58 × 40 mm (1 Kolom — XP-410B)', 'width_mm' => 58.0, 'height_mm' => 40.0, 'thermal' => true, 'cols' => 1],
        '100x50' => ['label' => '100 × 50 mm (Rak/Dus)', 'width_mm' => 100.0, 'height_mm' => 50.0, 'thermal' => true, 'cols' => 1],
        'a4' => ['label' => 'A4 Polos (3 Kolom)', 'width_mm' => null, 'height_mm' => null, 'thermal' => false, 'cols' => 3],
    ];

    public function __construct(
        protected SeragamStatistikService $statistikService
    ) {}

    /**
     * Daftar pilihan ukuran kertas barcode untuk dropdown UI.
     *
     * @return array<string, string>
     */
    public static function barcodePaperLabels(): array
    {
        return array_map(static fn (array $preset): string => $preset['label'], self::BARCODE_PAPER_PRESETS);
    }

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
     * Menyiapkan rekap tutup kasir harian (mendukung struk 80mm Iware C-80BT & arsip PDF A4).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function tutupKasirReport(array $filters = []): array
    {
        $today = Carbon::today()->toDateString();
        [$dari, $sampai] = $this->normalizeDateRange(
            $filters['dari'] ?? null,
            $filters['sampai'] ?? null
        );

        $dari ??= $sampai ?? $today;
        $sampai ??= $dari;

        $userId = (int) ($filters['user_id'] ?? 0);
        $format = trim((string) ($filters['format'] ?? '80mm')) === 'a4' ? 'a4' : '80mm';

        $pesanans = Pesanan::query()
            ->with(array_merge(
                ['user', 'details.barangUkuran.barang'],
                Pesanan::SISWA_EAGER_RELATIONS
            ))
            ->filterCriteria([
                'dari' => $dari,
                'sampai' => $sampai,
                'user_id' => $userId > 0 ? $userId : null,
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $statusStats = [];
        foreach (Pesanan::STATUSES as $status) {
            $statusStats[$status] = ['count' => 0, 'pcs' => 0, 'nominal' => 0];
        }

        $kasirMap = [];
        $itemMap = [];
        $totalPcsAktif = 0;
        $totalDiskonLunas = 0;

        foreach ($pesanans as $pesanan) {
            $status = (string) $pesanan->status;
            $nominal = (int) $pesanan->total_harga;
            $pcsPesanan = 0;
            $diskonPesanan = 0;

            foreach ($pesanan->details as $detail) {
                $qty = (int) $detail->kuantitas;
                $pcsPesanan += $qty;
                $diskonPesanan += max(0, (int) ($detail->diskon ?? 0) * $qty);

                if (in_array($status, ['Selesai', 'Pending'], true)) {
                    $ukuran = $detail->barangUkuran;
                    $barang = $ukuran?->barang;
                    $itemKey = (string) ($detail->barang_ukuran_id ?? $detail->id);

                    if (! isset($itemMap[$itemKey])) {
                        $itemMap[$itemKey] = [
                            'kode_sku' => (string) ($ukuran->kode_sku ?? '-'),
                            'nama_barang' => (string) ($barang->nama_barang ?? '-'),
                            'unit' => (string) ($barang->unit ?? '-'),
                            'ukuran' => (string) ($ukuran->ukuran ?? '-'),
                            'qty_lunas' => 0,
                            'qty_pending' => 0,
                            'nominal_lunas' => 0,
                        ];
                    }

                    if ($status === 'Selesai') {
                        $itemMap[$itemKey]['qty_lunas'] += $qty;
                        $itemMap[$itemKey]['nominal_lunas'] += (int) $detail->subtotal;
                    } else {
                        $itemMap[$itemKey]['qty_pending'] += $qty;
                    }
                }
            }

            if (! isset($statusStats[$status])) {
                $statusStats[$status] = ['count' => 0, 'pcs' => 0, 'nominal' => 0];
            }

            $statusStats[$status]['count']++;
            $statusStats[$status]['pcs'] += $pcsPesanan;
            $statusStats[$status]['nominal'] += $nominal;

            if ($status === 'Selesai') {
                $totalDiskonLunas += $diskonPesanan;
            }
            if ($status !== 'Gagal') {
                $totalPcsAktif += $pcsPesanan;
            }

            $petugasId = (int) ($pesanan->user_id ?? 0);
            $petugasNama = trim((string) ($pesanan->user?->name ?? ''));
            if ($petugasNama === '') {
                $petugasNama = 'Petugas #'.($petugasId > 0 ? $petugasId : '-');
            }

            if (! isset($kasirMap[$petugasId])) {
                $kasirMap[$petugasId] = [
                    'user_id' => $petugasId,
                    'nama' => $petugasNama,
                    'count_selesai' => 0,
                    'count_pending' => 0,
                    'count_total' => 0,
                    'pcs_aktif' => 0,
                    'omzet_lunas' => 0,
                    'nominal_pending' => 0,
                ];
            }

            $kasirMap[$petugasId]['count_total']++;
            if ($status !== 'Gagal') {
                $kasirMap[$petugasId]['pcs_aktif'] += $pcsPesanan;
            }
            if ($status === 'Selesai') {
                $kasirMap[$petugasId]['count_selesai']++;
                $kasirMap[$petugasId]['omzet_lunas'] += $nominal;
            } elseif ($status === 'Pending') {
                $kasirMap[$petugasId]['count_pending']++;
                $kasirMap[$petugasId]['nominal_pending'] += $nominal;
            }
        }

        $kasirBreakdown = collect($kasirMap)
            ->sortByDesc('omzet_lunas')
            ->values();

        $itemSummary = collect($itemMap)
            ->sortBy([
                ['qty_lunas', 'desc'],
                ['nama_barang', 'asc'],
            ])
            ->values();

        $dariCarbon = Carbon::parse($dari);
        $sampaiCarbon = Carbon::parse($sampai);
        $periodeLabel = $dari === $sampai
            ? $dariCarbon->translatedFormat('d M Y')
            : $dariCarbon->translatedFormat('d M Y').' s/d '.$sampaiCarbon->translatedFormat('d M Y');

        $petugasLabel = 'Semua Kasir';
        if ($userId > 0) {
            $selectedKasir = User::query()->select(['id', 'name'])->find($userId);
            $petugasLabel = $selectedKasir?->name
                ?? ($kasirBreakdown->first()['nama'] ?? 'Kasir #'.$userId);
        }

        $filterInfo = [
            'Periode' => $periodeLabel,
            'Kasir' => $petugasLabel,
        ];

        $omzetLunas = (int) ($statusStats['Selesai']['nominal'] ?? 0);
        $nominalPending = (int) ($statusStats['Pending']['nominal'] ?? 0);
        $nominalRetur = (int) ($statusStats['Retur']['nominal'] ?? 0);
        $nominalGagal = (int) ($statusStats['Gagal']['nominal'] ?? 0);

        $estimatedHeightMm = 158.0
            + (max(1, $kasirBreakdown->count()) * 11.5)
            + 26.0;
        $receiptHeightMm = max(175.0, min(900.0, round($estimatedHeightMm, 1)));

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'user_id' => $userId > 0 ? $userId : null,
            'periodeLabel' => $periodeLabel,
            'petugasLabel' => $petugasLabel,
            'pesanans' => $pesanans,
            'statusStats' => $statusStats,
            'kasirBreakdown' => $kasirBreakdown,
            'itemSummary' => $itemSummary,
            'summary' => [
                'total_transaksi' => $pesanans->count(),
                'transaksi_lunas' => (int) ($statusStats['Selesai']['count'] ?? 0),
                'transaksi_pending' => (int) ($statusStats['Pending']['count'] ?? 0),
                'transaksi_retur' => (int) ($statusStats['Retur']['count'] ?? 0),
                'transaksi_gagal' => (int) ($statusStats['Gagal']['count'] ?? 0),
                'total_pcs_aktif' => $totalPcsAktif,
                'total_diskon_lunas' => $totalDiskonLunas,
                'omzet_lunas' => $omzetLunas,
                'nominal_pending' => $nominalPending,
                'nominal_retur' => $nominalRetur,
                'nominal_gagal' => $nominalGagal,
                'proyeksi_total' => $omzetLunas + $nominalPending,
            ],
            'filterInfo' => $filterInfo,
            'format' => $format,
            'dompdfPaper' => $format === 'a4' ? 'a4' : SeragamPdf::mmPaper(80.0, $receiptHeightMm),
            'dompdfOrientation' => 'portrait',
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function normalizeDateRange(mixed $rawDari, mixed $rawSampai): array
    {
        $dari = $this->parseIsoDate($rawDari);
        $sampai = $this->parseIsoDate($rawSampai);

        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            return [$sampai, $dari];
        }

        return [$dari, $sampai];
    }

    private function parseIsoDate(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed)?->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function loadPesananStruk(Pesanan $pesanan): Pesanan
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

    /**
     * Menyiapkan data struk kasir thermal 80mm (Iware C-80BT) dengan tinggi halaman dinamis.
     *
     * @return array<string, mixed>
     */
    public function pesananStrukReport(Pesanan $pesanan): array
    {
        $loaded = $this->loadPesananStruk($pesanan);

        $totalDiskon = 0;
        $totalPcs = 0;
        $itemHeightMm = 0.0;

        foreach ($loaded->details as $detail) {
            $qty = max(1, (int) $detail->kuantitas);
            $diskon = (int) ($detail->diskon ?? 0);
            $totalPcs += $qty;
            $totalDiskon += max(0, $diskon * $qty);
            $itemHeightMm += $diskon > 0 ? 13.5 : 10.5;
        }

        $returHeightMm = 0.0;
        if ($loaded->returs->isNotEmpty()) {
            $returHeightMm += 9.0;
            foreach ($loaded->returs as $retur) {
                $returHeightMm += 5.5 + (max(1, $retur->details->count()) * 5.0);
            }
        }

        $estimatedHeightMm = 94.0
            + $itemHeightMm
            + ($totalDiskon > 0 ? 5.5 : 0.0)
            + $returHeightMm
            + 12.0;

        $receiptHeightMm = max(120.0, min(1200.0, round($estimatedHeightMm, 1)));

        return [
            'pesanan' => $loaded,
            'totalPcs' => $totalPcs,
            'totalDiskon' => $totalDiskon,
            'invoiceBarcodeUri' => SeragamBarcode::svgDataUri($loaded->id, 28),
            'dompdfPaper' => SeragamPdf::mmPaper(80.0, $receiptHeightMm),
            'dompdfOrientation' => 'portrait',
        ];
    }

    /**
     * Menyiapkan daftar label stiker barcode Code 128B per SKU untuk cetak Dompdf (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function barcodeLabelReport(array $filters = []): array
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $kategoriId = trim((string) ($filters['kategori_id'] ?? ''));
        $barangId = trim((string) ($filters['barang_id'] ?? ''));
        $barangUkuranId = trim((string) ($filters['barang_ukuran_id'] ?? ''));
        $stokStatus = trim((string) ($filters['stok_status'] ?? ''));
        $rawCopies = trim((string) ($filters['copies'] ?? '1'));
        $rawPaper = strtolower(trim((string) ($filters['paper'] ?? self::DEFAULT_BARCODE_PAPER)));
        $paperPreset = array_key_exists($rawPaper, self::BARCODE_PAPER_PRESETS)
            ? $rawPaper
            : self::DEFAULT_BARCODE_PAPER;
        $presetMeta = self::BARCODE_PAPER_PRESETS[$paperPreset];
        $isThermal = $presetMeta['thermal'];
        $dompdfPaper = $isThermal
            ? SeragamPdf::mmPaper((float) $presetMeta['width_mm'], (float) $presetMeta['height_mm'])
            : 'a4';

        $ukurans = BarangUkuran::query()
            ->with(['barang.kategori'])
            ->when($barangUkuranId !== '', fn (Builder $q): Builder => $q->where('id', $barangUkuranId))
            ->when($barangId !== '', fn (Builder $q): Builder => $q->where('barang_id', $barangId))
            ->when(
                in_array($unit, Barang::UNITS, true) || $kategoriId !== '',
                fn (Builder $q): Builder => $q->whereHas('barang', function (Builder $bq) use ($unit, $kategoriId): void {
                    $bq->when(in_array($unit, Barang::UNITS, true), fn (Builder $uq): Builder => $uq->where('unit', $unit))
                        ->when($kategoriId !== '', fn (Builder $kq): Builder => $kq->where('kategori_id', $kategoriId));
                })
            )
            ->when($search !== '', function (Builder $q) use ($search): void {
                $kw = "%{$search}%";
                $q->where(function (Builder $nested) use ($kw): void {
                    $nested->where('id', 'like', $kw)
                        ->orWhere('ukuran', 'like', $kw)
                        ->orWhereHas('barang', fn (Builder $bq): Builder => $bq->where('nama_barang', 'like', $kw)->orWhere('id', 'like', $kw));
                });
            })
            ->when($stokStatus !== '', fn (Builder $q): Builder|Relation => $this->applyStokStatusConstraint($q, $stokStatus))
            ->get();

        $sorted = SeragamSize::sortSkuList($ukurans);

        $isStockCopies = $rawCopies === 'stock';
        $maxTotalLabels = 450;
        $fixedCopies = $isStockCopies ? 1 : max(1, min($maxTotalLabels, (int) $rawCopies));

        $labels = [];
        $uniqueCount = 0;

        foreach ($sorted as $u) {
            $countForSku = $isStockCopies ? max(1, (int) ($u->stok ?? 0)) : $fixedCopies;
            $labelTemplate = [
                'sku' => $u->id,
                'nama_barang' => $u->barang?->nama_barang ?? '-',
                'unit' => $u->barang?->unit ?? '-',
                'kategori' => $u->barang?->kategori?->nama_kategori ?? '-',
                'ukuran' => $u->ukuran,
                'harga_bersih' => $u->hargaSetelahDiskon(),
                'stok' => (int) ($u->stok ?? 0),
                'barcode_uri' => SeragamBarcode::svgDataUri($u->id, 42),
            ];

            $uniqueCount++;
            for ($i = 0; $i < $countForSku; $i++) {
                if (count($labels) >= $maxTotalLabels) {
                    break 2;
                }
                $labels[] = $labelTemplate;
            }
        }

        $filterInfo = [
            'Mode Jumlah' => $isStockCopies ? 'Sesuai Stok Sistem (min. 1 per SKU)' : "{$fixedCopies} label per SKU",
            'Total Label' => number_format(count($labels), 0, ',', '.').' stiker ('.$uniqueCount.' varian SKU)',
        ];
        if (in_array($unit, Barang::UNITS, true)) {
            $filterInfo['Unit'] = $unit;
        }
        if ($barangId !== '') {
            $filterInfo['Barang'] = $sorted->first()?->barang?->nama_barang ?? $barangId;
        }

        return [
            'labels' => $labels,
            'filterInfo' => $filterInfo,
            'totalLabels' => count($labels),
            'uniqueSkus' => $uniqueCount,
            'truncated' => count($labels) >= $maxTotalLabels,
            'paperPreset' => $paperPreset,
            'paperLabel' => $presetMeta['label'],
            'paperCols' => $presetMeta['cols'],
            'isThermal' => $isThermal,
            'dompdfPaper' => $dompdfPaper,
            'dompdfOrientation' => 'portrait',
        ];
    }
}
