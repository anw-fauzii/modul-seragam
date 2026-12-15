<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StockOpname;
use App\Models\Admin\Seragam\StockOpnameDetail;
use App\Models\Admin\Seragam\StokBarang;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StockOpnameService extends BaseSeragamService
{
    /**
     * Ringkasan KPI seluruh berita acara Stock Opname dalam satu query agregat.
     *
     * @return array<string, int>
     */
    public function summaryStats(): array
    {
        $row = StockOpname::query()
            ->selectRaw('
                COUNT(*) as total_dokumen,
                COALESCE(SUM(total_sku), 0) as total_sku,
                COALESCE(SUM(total_selisih_plus), 0) as total_plus,
                COALESCE(SUM(total_selisih_minus), 0) as total_minus
            ')
            ->first();

        return [
            'total_dokumen' => (int) ($row?->getAttribute('total_dokumen') ?? 0),
            'total_sku' => (int) ($row?->getAttribute('total_sku') ?? 0),
            'total_plus' => (int) ($row?->getAttribute('total_plus') ?? 0),
            'total_minus' => (int) ($row?->getAttribute('total_minus') ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTable(array $params): array
    {
        return $this->buildDataTableResponse(
            $this->buildIndexQuery($params),
            static fn (): int => StockOpname::query()->count(),
            $params,
            [
                'id' => 'id',
                'tanggal_opname' => 'tanggal_opname',
                'unit' => 'unit',
                'total_sku' => 'total_sku',
            ],
            static fn (Builder $q): Builder => $q->orderByDesc('tanggal_opname')->orderByDesc('created_at')->orderByDesc('id'),
            static function (StockOpname $item): array {
                $showUrl = route('admin.seragam.stock-opname.show', $item);
                $pdfUrl = route('admin.seragam.stock-opname.pdf', $item);

                $kodeHtml = '<a href="'.e($showUrl).'" class="font-weight-bold text-slate-800 hover:text-orange-600">'.e($item->id).'</a>'
                    .'<div class="small text-muted">'.e($item->tanggal_opname?->format('d/m/Y') ?? '-').'</div>';

                $plus = (int) ($item->total_selisih_plus ?? 0);
                $minus = (int) ($item->total_selisih_minus ?? 0);
                if ($plus === 0 && $minus === 0) {
                    $selisihHtml = SeragamHtml::badge('Cocok (0)', 'success');
                } else {
                    $parts = [];
                    if ($plus > 0) {
                        $parts[] = SeragamHtml::badge('+'.$plus.' lebih', 'info');
                    }
                    if ($minus > 0) {
                        $parts[] = SeragamHtml::badge('-'.$minus.' kurang', 'danger');
                    }
                    $selisihHtml = '<div class="d-flex flex-wrap gap-1 justify-content-center">'.implode('', $parts).'</div>';
                }

                return [
                    'id' => $kodeHtml,
                    'unit' => $item->unit === 'Semua'
                        ? SeragamHtml::badge('Semua Unit', 'secondary')
                        : SeragamHtml::statusBadge($item->unit),
                    'total_sku' => SeragamHtml::badge((string) $item->total_sku.' SKU', 'secondary'),
                    'selisih' => $selisihHtml,
                    'catatan' => e($item->catatan ?? '-'),
                    'petugas' => e($item->user?->name ?? '-'),
                    'aksi' => SeragamHtml::resourceActions(
                        $item,
                        showRoute: $showUrl,
                        destroyRoute: route('admin.seragam.stock-opname.destroy', $item),
                        extraLinks: [
                            SeragamHtml::actionLink(
                                $pdfUrl,
                                'Cetak Berita Acara PDF',
                                'fa fa-file-pdf text-rose-500',
                                'hover:bg-rose-50 hover:text-rose-600'
                            ),
                        ],
                    ),
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<StockOpname>
     */
    private function buildIndexQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));

        $query = StockOpname::query()
            ->with('user:id,name');

        $this->applySearch($query, $search, ['id', 'catatan', 'unit']);

        return $query->when(
            in_array($unit, StockOpname::UNITS, true) && $unit !== 'Semua',
            static fn (Builder $q): Builder => $q->where('unit', $unit)
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        $ukurans = BarangUkuran::query()
            ->with(['barang.kategori'])
            ->orderBy('barang_id')
            ->orderBy('ukuran')
            ->get();

        return [
            'units' => StockOpname::UNITS,
            'barangUkurans' => SeragamSize::sortSkuList($ukurans),
        ];
    }

    public function loadDetail(StockOpname $stockOpname): StockOpname
    {
        $stockOpname->load([
            'user:id,name',
            'details.barangUkuran.barang.kategori',
        ]);

        $sortedDetails = $stockOpname->details->sort(static function (StockOpnameDetail $a, StockOpnameDetail $b): int {
            $cmpBarang = strcmp(
                ($a->barangUkuran?->barang?->unit ?? '').'|'.($a->barangUkuran?->barang?->nama_barang ?? ''),
                ($b->barangUkuran?->barang?->unit ?? '').'|'.($b->barangUkuran?->barang?->nama_barang ?? '')
            );

            return $cmpBarang !== 0
                ? $cmpBarang
                : SeragamSize::compare((string) ($a->barangUkuran?->ukuran ?? ''), (string) ($b->barangUkuran?->ukuran ?? ''));
        })->values();

        $stockOpname->setRelation('details', $sortedDetails);

        return $stockOpname;
    }

    /**
     * Menyimpan berita acara Stock Opname beserta penyesuaian stok & log mutasi secara atomik (anti N+1).
     *
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, int $userId): StockOpname
    {
        return DB::transaction(function () use ($data, $userId): StockOpname {
            $items = $data['items'];
            $ukuranIds = array_values(array_unique(array_column($items, 'barang_ukuran_id')));
            $ukurans = $this->lockUkurans($ukuranIds);

            $opnameId = SeragamCodeGenerator::nextForDate('seragam_stock_opname', 'OPN-', 3);

            $totalPlus = 0;
            $totalMinus = 0;
            $detailPayloads = [];
            $mutasiPayloads = [];

            foreach ($items as $item) {
                $ukuran = $ukurans->get($item['barang_ukuran_id']);
                if ($ukuran === null) {
                    continue;
                }

                $stokSistem = (int) ($ukuran->stok ?? 0);
                $stokFisik = (int) $item['stok_fisik'];
                $selisih = $stokFisik - $stokSistem;
                $rowNote = $item['catatan'] ?? null;

                if ($selisih > 0) {
                    $totalPlus += $selisih;
                } elseif ($selisih < 0) {
                    $totalMinus += abs($selisih);
                }

                $detailPayloads[] = [
                    'barang_ukuran_id' => $ukuran->id,
                    'stok_sistem' => $stokSistem,
                    'stok_fisik' => $stokFisik,
                    'selisih' => $selisih,
                    'catatan' => $rowNote,
                ];

                if ($selisih !== 0) {
                    $ukuran->stok = $stokFisik;

                    $noteParts = array_filter([
                        "Berita Acara {$opnameId}",
                        is_string($data['catatan'] ?? null) ? $data['catatan'] : null,
                        is_string($rowNote) ? $rowNote : null,
                    ]);

                    $mutasiPayloads[] = [
                        'barang_ukuran_id' => $ukuran->id,
                        'stok' => $selisih,
                        'jenis' => StokBarang::JENIS_OPNAME,
                        'keterangan' => mb_substr(implode(' — ', $noteParts), 0, 255),
                        'user_id' => $userId,
                        'opname_id' => $opnameId,
                    ];
                }
            }

            $opname = StockOpname::query()->create([
                'id' => $opnameId,
                'tanggal_opname' => $data['tanggal_opname'],
                'unit' => $data['unit'],
                'catatan' => $data['catatan'] ?? null,
                'total_sku' => count($detailPayloads),
                'total_selisih_plus' => $totalPlus,
                'total_selisih_minus' => $totalMinus,
                'user_id' => $userId,
            ]);

            foreach ($detailPayloads as $detail) {
                $opname->details()->create($detail);
            }

            $this->persistDirtyStocks($ukurans);

            foreach ($mutasiPayloads as $mutasi) {
                StokBarang::query()->create($mutasi);
            }

            return $opname;
        });
    }

    /**
     * Membatalkan berita acara Stock Opname dengan mengembalikan selisih stok terkait secara atomik.
     */
    public function delete(StockOpname $stockOpname): bool
    {
        return DB::transaction(function () use ($stockOpname): bool {
            $stockOpname->load('stokBarangs');
            $mutasis = $stockOpname->stokBarangs;

            if ($mutasis->isNotEmpty()) {
                $ukuranIds = $mutasis->pluck('barang_ukuran_id')->unique()->values()->all();
                $ukurans = $this->lockUkurans($ukuranIds);

                foreach ($mutasis as $mutasi) {
                    $ukuran = $ukurans->get($mutasi->barang_ukuran_id);
                    if ($ukuran !== null) {
                        $ukuran->stok = ($ukuran->stok ?? 0) - (int) $mutasi->stok;
                    }
                }

                $this->persistDirtyStocks($ukurans);

                StokBarang::query()
                    ->where('opname_id', $stockOpname->id)
                    ->delete();
            }

            StockOpnameDetail::query()
                ->where('stock_opname_id', $stockOpname->id)
                ->delete();

            return (bool) $stockOpname->delete();
        });
    }
}

