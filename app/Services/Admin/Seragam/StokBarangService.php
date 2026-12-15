<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StokBarang;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokBarangService extends BaseSeragamService
{
    /**
     * Ringkasan KPI log mutasi stok dalam satu query agregat.
     *
     * @return array<string, int>
     */
    public function summaryStats(): array
    {
        $row = StokBarang::query()
            ->selectRaw('
                COUNT(*) as total_mutasi,
                COALESCE(SUM(CASE WHEN stok > 0 THEN stok ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN stok < 0 THEN ABS(stok) ELSE 0 END), 0) as total_keluar
            ')
            ->first();

        return [
            'total_mutasi' => (int) ($row?->getAttribute('total_mutasi') ?? 0),
            'total_masuk' => (int) ($row?->getAttribute('total_masuk') ?? 0),
            'total_keluar' => (int) ($row?->getAttribute('total_keluar') ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildIndexQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTable(array $params): array
    {
        return $this->buildDataTableResponse(
            $this->buildIndexQuery($params),
            static fn (): int => StokBarang::query()->count(),
            $params,
            [
                'created_at' => 'created_at',
                'barang_ukuran_id' => 'barang_ukuran_id',
                'perubahan' => 'stok',
            ],
            static fn (Builder $q): Builder => $q->orderByDesc('created_at')->orderByDesc('id'),
            static function (StokBarang $item): array {
                $barang = $item->barangUkuran?->barang;
                $barangHtml = $barang
                    ? '<a href="'.e(route('admin.seragam.barang.show', $barang)).'" class="font-weight-semibold text-slate-800 hover:text-orange-600">'.e($barang->nama_barang).'</a>'
                    : '-';
                $barangHtml .= ' '.SeragamHtml::badge($item->barangUkuran?->ukuran ?? '-', 'secondary');

                if ($item->keterangan !== null && $item->keterangan !== '') {
                    $barangHtml .= '<div class="small text-muted">'.e($item->keterangan).'</div>';
                }

                $kartuLink = SeragamHtml::actionLink(
                    route('admin.seragam.kartu-stok.index', ['barang_ukuran_id' => $item->barang_ukuran_id]),
                    'Kartu Stok SKU',
                    'fa fa-clipboard-list text-orange-500'
                );

                if ($item->opname_id !== null) {
                    $aksiHtml = SeragamHtml::actionDropdown([
                        SeragamHtml::actionLink(
                            route('admin.seragam.stock-opname.show', $item->opname_id),
                            'Lihat Berita Acara Opname',
                            'fa fa-file-alt text-sky-500',
                            'hover:bg-sky-50 hover:text-sky-600'
                        ),
                        $kartuLink,
                    ]);
                } else {
                    $aksiHtml = SeragamHtml::resourceActions(
                        $item,
                        editRoute: route('admin.seragam.stok-barang.edit', $item),
                        destroyRoute: route('admin.seragam.stok-barang.destroy', $item),
                        extraLinks: [$kartuLink],
                    );
                }

                return [
                    'created_at' => e($item->created_at?->format('d/m/Y H:i') ?? '-'),
                    'barang_ukuran_id' => '<a href="'.e(route('admin.seragam.kartu-stok.index', ['barang_ukuran_id' => $item->barang_ukuran_id])).'" class="font-weight-bold text-slate-800 hover:text-orange-600">'.e($item->barang_ukuran_id).'</a>',
                    'barang_ukuran' => $barangHtml,
                    'unit' => $barang ? SeragamHtml::statusBadge($barang->unit) : '-',
                    'jenis' => SeragamHtml::badge($item->jenisLabel(), $item->jenisBadgeColor()),
                    'perubahan' => SeragamHtml::badge(
                        $item->stok >= 0 ? '+'.$item->stok : (string) $item->stok,
                        $item->stok >= 0 ? 'success' : 'danger'
                    ),
                    'stok_aktual' => SeragamHtml::stockPill($item->barangUkuran?->stok ?? 0),
                    'petugas' => e($item->user?->name ?? '-'),
                    'aksi' => $aksiHtml,
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<StokBarang>
     */
    private function buildIndexQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $jenis = trim((string) ($filters['jenis'] ?? ''));

        return StokBarang::query()
            ->with(['barangUkuran.barang', 'user:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('barang_ukuran_id', 'like', $keyword)
                        ->orWhere('keterangan', 'like', $keyword)
                        ->orWhereHas('barangUkuran', function (Builder $ukuranQuery) use ($keyword): void {
                            $ukuranQuery->where('ukuran', 'like', $keyword)
                                ->orWhereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('nama_barang', 'like', $keyword));
                        });
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), function (Builder $query) use ($unit): void {
                $query->whereHas('barangUkuran.barang', fn (Builder $barangQuery): Builder => $barangQuery->where('unit', $unit));
            })
            ->when($jenis === 'masuk', fn (Builder $query): Builder => $query->where('stok', '>', 0))
            ->when($jenis === 'keluar', fn (Builder $query): Builder => $query->where('stok', '<', 0))
            ->when(array_key_exists($jenis, StokBarang::JENIS_LABELS), fn (Builder $query): Builder => $query->where('jenis', $jenis));
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'barangs' => Barang::query()
                ->with([
                    'kategori',
                    'ukurans' => static function ($query): void {
                        $query->orderBy('ukuran');
                    },
                ])
                ->orderBy('unit')
                ->orderBy('nama_barang')
                ->get()
                ->each(static function (Barang $barang): void {
                    $barang->setRelation('ukurans', SeragamSize::sortCollection($barang->ukurans));
                }),
            'barangUkurans' => SeragamSize::sortSkuList(
                BarangUkuran::query()
                    ->with('barang')
                    ->orderBy('barang_id')
                    ->orderBy('ukuran')
                    ->get()
            ),
            'manualJenisOptions' => array_intersect_key(
                StokBarang::JENIS_LABELS,
                array_flip(StokBarang::MANUAL_JENIS)
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, ?int $userId = null): StokBarang
    {
        return DB::transaction(static function () use ($data, $userId): StokBarang {
            $ukuran = BarangUkuran::query()
                ->lockForUpdate()
                ->findOrFail($data['barang_ukuran_id']);

            $delta = (int) $data['stok'];
            $ukuran->stok = ($ukuran->stok ?? 0) + $delta;
            $ukuran->save();

            return StokBarang::query()->create([
                'barang_ukuran_id' => $ukuran->id,
                'stok' => $delta,
                'jenis' => (string) ($data['jenis'] ?? StokBarang::JENIS_MUTASI),
                'keterangan' => $data['keterangan'] ?? null,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Mencatat mutasi stok banyak ukuran dalam satu transaksi atomik (anti N+1).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function storeBatch(
        array $items,
        string $jenis = StokBarang::JENIS_RESTOCK,
        ?string $keterangan = null,
        ?int $userId = null
    ): int {
        return DB::transaction(function () use ($items, $jenis, $keterangan, $userId): int {
            $ukuranIds = array_values(array_unique(array_column($items, 'barang_ukuran_id')));
            $ukurans = $this->lockUkurans($ukuranIds);

            $count = 0;
            foreach ($items as $item) {
                $ukuran = $ukurans->get($item['barang_ukuran_id']);
                $delta = (int) $item['stok'];

                if ($ukuran === null || $delta === 0) {
                    continue;
                }

                $ukuran->stok = ($ukuran->stok ?? 0) + $delta;

                StokBarang::query()->create([
                    'barang_ukuran_id' => $ukuran->id,
                    'stok' => $delta,
                    'jenis' => $jenis,
                    'keterangan' => $keterangan,
                    'user_id' => $userId,
                ]);
                $count++;
            }

            $this->persistDirtyStocks($ukurans);

            return $count;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StokBarang $stokBarang, array $data): bool
    {
        if ($stokBarang->opname_id !== null) {
            throw ValidationException::withMessages([
                'stok' => 'Mutasi stok hasil Stock Opname tidak dapat diubah secara manual.',
            ]);
        }

        return DB::transaction(function () use ($stokBarang, $data): bool {
            $oldUkuranId = $stokBarang->barang_ukuran_id;
            $newUkuranId = (string) $data['barang_ukuran_id'];
            $oldDelta = (int) $stokBarang->stok;
            $newDelta = (int) $data['stok'];

            $ukurans = $this->lockUkurans(array_values(array_unique([$oldUkuranId, $newUkuranId])));

            $oldUkuran = $ukurans->get($oldUkuranId);
            if ($oldUkuran !== null) {
                $oldUkuran->stok = ($oldUkuran->stok ?? 0) - $oldDelta;
            }

            $newUkuran = $ukurans->get($newUkuranId);
            if ($newUkuran !== null) {
                $newUkuran->stok = ($newUkuran->stok ?? 0) + $newDelta;
            }

            $this->persistDirtyStocks($ukurans);

            return $stokBarang->update([
                'barang_ukuran_id' => $newUkuranId,
                'stok' => $newDelta,
                'jenis' => (string) ($data['jenis'] ?? $stokBarang->jenis ?? StokBarang::JENIS_MUTASI),
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });
    }

    public function delete(StokBarang $stokBarang): bool
    {
        if ($stokBarang->opname_id !== null) {
            throw ValidationException::withMessages([
                'stok' => 'Mutasi stok hasil Stock Opname harus dibatalkan melalui penghapusan dokumen Opname.',
            ]);
        }

        return DB::transaction(static function () use ($stokBarang): bool {
            $ukuran = BarangUkuran::query()
                ->lockForUpdate()
                ->find($stokBarang->barang_ukuran_id);

            if ($ukuran !== null) {
                $ukuran->stok = ($ukuran->stok ?? 0) - (int) $stokBarang->stok;
                $ukuran->save();
            }

            return (bool) $stokBarang->delete();
        });
    }
}
