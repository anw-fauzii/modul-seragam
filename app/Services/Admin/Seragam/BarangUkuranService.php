<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\StokBarang;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BarangUkuranService extends BaseSeragamService
{
    /**
     * Ringkasan KPI stok dan nilai persediaan dalam satu query agregat.
     *
     * @return array<string, int>
     */
    public function summaryStats(): array
    {
        $row = BarangUkuran::query()
            ->selectRaw('
                COUNT(*) as total_varian,
                SUM(CASE WHEN COALESCE(stok, 0) <= 0 THEN 1 ELSE 0 END) as stok_habis,
                SUM(CASE WHEN COALESCE(stok, 0) BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as stok_menipis,
                COALESCE(SUM(COALESCE(stok, 0)), 0) as total_stok,
                COALESCE(SUM(COALESCE(stok, 0) * harga_dasar), 0) as nilai_aset,
                COALESCE(SUM(COALESCE(stok, 0) * (CASE WHEN harga_jual - COALESCE(diskon, 0) > 0 THEN harga_jual - COALESCE(diskon, 0) ELSE 0 END)), 0) as potensi_omzet
            ')
            ->first();

        return [
            'total_varian' => (int) ($row?->getAttribute('total_varian') ?? 0),
            'stok_habis' => (int) ($row?->getAttribute('stok_habis') ?? 0),
            'stok_menipis' => (int) ($row?->getAttribute('stok_menipis') ?? 0),
            'total_stok' => (int) ($row?->getAttribute('total_stok') ?? 0),
            'nilai_aset' => (int) ($row?->getAttribute('nilai_aset') ?? 0),
            'potensi_omzet' => (int) ($row?->getAttribute('potensi_omzet') ?? 0),
        ];
    }

    /**
     * Tampilan matriks stok dan harga dikelompokkan per barang (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateMatrix(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildMatrixQuery($filters)
            ->orderBy('unit')
            ->orderBy('nama_barang')
            ->paginate($perPage)
            ->withQueryString()
            ->through(static function (Barang $barang): Barang {
                $barang->setRelation('ukurans', SeragamSize::sortCollection($barang->ukurans));

                return $barang;
            });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTableMatrix(array $params): array
    {
        $user = auth()->user();
        $canRestock = (bool) $user?->can('create', StokBarang::class);

        return $this->buildDataTableResponse(
            $this->buildMatrixQuery($params),
            static fn (): int => Barang::query()->count(),
            $params,
            [
                'barang' => 'nama_barang',
                'unit' => 'unit',
                'total_stok' => 'ukurans_sum_stok',
            ],
            static fn (Builder $q): Builder => $q->orderBy('unit')->orderBy('nama_barang'),
            static function (Barang $barang) use ($user, $canRestock): array {
                $showUrl = route('admin.seragam.barang.show', $barang);
                $barangHtml = '<a href="'.e($showUrl).'" class="font-weight-bold text-slate-900 hover:text-orange-600">'.e($barang->nama_barang).'</a>'
                    .'<div class="small text-muted">'.e($barang->id).' &bull; '.e($barang->kategori?->nama_kategori ?? '-').'</div>';

                $sortedUkurans = SeragamSize::sortCollection($barang->ukurans);
                $priceSummary = SeragamSize::priceAndMarginSummary($sortedUkurans);

                if ($priceSummary !== null) {
                    $hargaMarginHtml = '<div class="font-weight-semibold text-slate-800">'.e($priceSummary['price_range']).'</div>'
                        .'<div class="small text-emerald-700">Margin: '.e($priceSummary['margin_range']).'</div>';

                    $chips = $sortedUkurans->map(static function (BarangUkuran $u): string {
                        $qty = (int) ($u->stok ?? 0);
                        $chipClass = $qty <= 0
                            ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                            : ($qty <= 5
                                ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100');
                        $title = 'Kode '.$u->id.' | Modal '.SeragamHtml::rupiah($u->harga_dasar).' | Jual '.SeragamHtml::rupiah($u->hargaSetelahDiskon());

                        return '<a href="'.e(route('admin.seragam.barang-ukuran.edit', $u)).'" '
                            .'class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs font-semibold text-decoration-none transition-colors '.$chipClass.'" '
                            .'title="'.e($title).'">'
                            .'<span>'.e($u->ukuran).'</span><span class="opacity-75">:</span><strong>'.$qty.'</strong>'
                            .'</a>';
                    })->implode('');

                    $matriksHtml = '<div class="d-flex flex-wrap gap-1">'.$chips.'</div>';
                } else {
                    $hargaMarginHtml = '<span class="text-muted small">Belum ada harga</span>';
                    $matriksHtml = '<span class="small text-muted italic">Belum ada varian ukuran</span>';
                }

                $actions = [];
                if ($user?->can('view', $barang)) {
                    $actions[] = SeragamHtml::actionLink($showUrl, 'Kelola Ukuran & Harga', 'fa fa-sliders-h text-orange-500');
                }
                if ($user?->can('viewAny', BarangUkuran::class)) {
                    $actions[] = SeragamHtml::barcodeActionButton(
                        route('admin.seragam.barang-ukuran.barcode-pdf'),
                        "[{$barang->unit}] {$barang->nama_barang} (Semua Ukuran)",
                        barangId: $barang->id,
                        stok: (int) ($barang->ukurans_sum_stok ?? 0),
                    );
                }
                if ($canRestock) {
                    $actions[] = SeragamHtml::actionLink(
                        route('admin.seragam.stok-barang.create', ['barang_id' => $barang->id]),
                        'Restock Massal',
                        'fa fa-cubes text-emerald-500',
                        'hover:bg-emerald-50 hover:text-emerald-600'
                    );
                }

                return [
                    'barang' => $barangHtml,
                    'unit' => SeragamHtml::statusBadge($barang->unit),
                    'harga_margin' => $hargaMarginHtml,
                    'matriks_ukuran' => $matriksHtml,
                    'total_stok' => '<strong>'.(int) ($barang->ukurans_sum_stok ?? 0).'</strong>',
                    'aksi' => SeragamHtml::actionDropdown($actions),
                ];
            }
        );
    }

    /**
     * Tampilan detail datar per varian ukuran (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildDetailQuery($filters)
            ->orderBy('barang_id')
            ->orderBy('ukuran')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTableDetail(array $params): array
    {
        $canRestock = (bool) auth()->user()?->can('create', StokBarang::class);

        return $this->buildDataTableResponse(
            $this->buildDetailQuery($params),
            static fn (): int => BarangUkuran::query()->count(),
            $params,
            [
                'id' => 'id',
                'ukuran' => 'ukuran',
                'harga_dasar' => 'harga_dasar',
                'harga_jual' => 'harga_jual',
                'diskon' => 'diskon',
                'stok' => 'stok',
            ],
            static fn (Builder $q): Builder => $q->orderBy('barang_id')->orderBy('ukuran'),
            static function (BarangUkuran $item) use ($canRestock): array {
                $hargaBersih = $item->hargaSetelahDiskon();
                $margin = $hargaBersih - (int) $item->harga_dasar;
                $barangHtml = $item->barang
                    ? '<a href="'.e(route('admin.seragam.barang.show', $item->barang)).'" class="font-weight-semibold text-slate-800 hover:text-orange-600">'.e($item->barang->nama_barang).'</a>'
                    : '-';
                $barangHtml .= '<div class="small text-muted">'.e($item->barang?->kategori?->nama_kategori ?? '-').'</div>';

                $extraLinks = [
                    SeragamHtml::barcodeActionButton(
                        route('admin.seragam.barang-ukuran.barcode-pdf'),
                        '['.($item->barang?->unit ?? '-').'] '.($item->barang?->nama_barang ?? '-')." — Uk. {$item->ukuran} ({$item->id})",
                        skuId: $item->id,
                        stok: (int) ($item->stok ?? 0),
                    ),
                    SeragamHtml::actionLink(
                        route('admin.seragam.kartu-stok.index', ['barang_ukuran_id' => $item->id]),
                        'Kartu Stok',
                        'fa fa-clipboard-list text-orange-500'
                    ),
                ];
                if ($canRestock) {
                    $extraLinks[] = SeragamHtml::actionLink(
                        route('admin.seragam.stok-barang.create', ['barang_ukuran_id' => $item->id]),
                        'Mutasi Stok',
                        'fa fa-cubes text-emerald-500',
                        'hover:bg-emerald-50 hover:text-emerald-600'
                    );
                }

                return [
                    'id' => '<strong>'.e($item->id).'</strong>',
                    'barang' => $barangHtml,
                    'unit' => $item->barang ? SeragamHtml::statusBadge($item->barang->unit) : '-',
                    'ukuran' => '<strong>'.e($item->ukuran).'</strong>',
                    'harga_dasar' => e(SeragamHtml::rupiah($item->harga_dasar)),
                    'harga_jual' => e(SeragamHtml::rupiah($item->harga_jual)),
                    'diskon' => e(SeragamHtml::rupiah($item->diskon ?? 0)),
                    'harga_bersih' => '<span class="font-weight-bold text-slate-900">'.e(SeragamHtml::rupiah($hargaBersih)).'</span>',
                    'margin' => '<span class="'.($margin >= 0 ? 'text-emerald-700' : 'text-rose-600').' font-weight-semibold">'.e(SeragamHtml::rupiah($margin)).'</span>',
                    'stok' => SeragamHtml::stockPill($item->stok ?? 0),
                    'aksi' => SeragamHtml::resourceActions(
                        $item,
                        editRoute: route('admin.seragam.barang-ukuran.edit', $item),
                        destroyRoute: route('admin.seragam.barang-ukuran.destroy', $item),
                        extraLinks: $extraLinks
                    ),
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Barang>
     */
    private function buildMatrixQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $kategoriId = trim((string) ($filters['kategori_id'] ?? ''));
        $stokStatus = trim((string) ($filters['stok_status'] ?? ''));

        return Barang::query()
            ->with([
                'kategori',
                'supplier',
                'ukurans' => static function ($query): void {
                    $query->orderBy('ukuran');
                },
            ])
            ->withCount('ukurans')
            ->withSum('ukurans', 'stok')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('id', 'like', $keyword)
                        ->orWhere('nama_barang', 'like', $keyword)
                        ->orWhereHas('ukurans', fn (Builder $ukuranQuery): Builder => $ukuranQuery->where('ukuran', 'like', $keyword));
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), fn (Builder $query): Builder => $query->where('unit', $unit))
            ->when($kategoriId !== '', fn (Builder $query): Builder => $query->where('kategori_id', $kategoriId))
            ->when($stokStatus !== '', function (Builder $query) use ($stokStatus): void {
                $query->whereHas('ukurans', fn (Builder $ukuranQuery): Builder => $this->applyStokStatusConstraint($ukuranQuery, $stokStatus));
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BarangUkuran>
     */
    private function buildDetailQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $barangId = trim((string) ($filters['barang_id'] ?? ''));
        $stokStatus = trim((string) ($filters['stok_status'] ?? ''));

        $query = BarangUkuran::query()
            ->with(['barang.kategori', 'barang.supplier'])
            ->withCount(['stokBarangs', 'pesananDetails', 'returDetails', 'stockOpnameDetails'])
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $keyword = "%{$search}%";
                $builder->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('id', 'like', $keyword)
                        ->orWhere('ukuran', 'like', $keyword)
                        ->orWhereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('nama_barang', 'like', $keyword));
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), function (Builder $builder) use ($unit): void {
                $builder->whereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('unit', $unit));
            })
            ->when($barangId !== '', fn (Builder $builder): Builder => $builder->where('barang_id', $barangId));

        if ($stokStatus !== '') {
            $this->applyStokStatusConstraint($query, $stokStatus);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'barangs' => Barang::query()
                ->with('kategori')
                ->orderBy('unit')
                ->orderBy('nama_barang')
                ->get(),
            'kategoris' => Kategori::query()
                ->orderBy('nama_kategori')
                ->get(),
            'units' => Barang::UNITS,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): BarangUkuran
    {
        return DB::transaction(static function () use ($data): BarangUkuran {
            $barang = Barang::query()->findOrFail($data['barang_id']);

            return BarangUkuran::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_barang_ukuran', $barang->unit, 3),
                'barang_id' => $barang->id,
                'ukuran' => $data['ukuran'],
                'harga_dasar' => (int) $data['harga_dasar'],
                'harga_jual' => (int) $data['harga_jual'],
                'stok' => (int) ($data['stok'] ?? 0),
                'diskon' => (int) ($data['diskon'] ?? 0),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BarangUkuran $barangUkuran, array $data): bool
    {
        return $barangUkuran->update([
            'barang_id' => $data['barang_id'],
            'ukuran' => $data['ukuran'],
            'harga_dasar' => (int) $data['harga_dasar'],
            'harga_jual' => (int) $data['harga_jual'],
            'stok' => (int) ($data['stok'] ?? 0),
            'diskon' => (int) ($data['diskon'] ?? 0),
        ]);
    }

    public function delete(BarangUkuran $barangUkuran): bool
    {
        $hasDependencies = $this->hasRelatedRecords($barangUkuran, 'stokBarangs', 'stok_barangs_count')
            || $this->hasRelatedRecords($barangUkuran, 'pesananDetails', 'pesanan_details_count')
            || $this->hasRelatedRecords($barangUkuran, 'returDetails', 'retur_details_count')
            || $this->hasRelatedRecords($barangUkuran, 'stockOpnameDetails', 'stock_opname_details_count');

        if ($hasDependencies) {
            return false;
        }

        return (bool) $barangUkuran->delete();
    }
}
