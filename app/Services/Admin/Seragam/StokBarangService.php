<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StokBarang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StokBarangService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));

        return StokBarang::query()
            ->with(['barangUkuran.barang'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('barang_ukuran_id', 'like', $keyword)
                        ->orWhereHas('barangUkuran', function (Builder $ukuranQuery) use ($keyword): void {
                            $ukuranQuery->where('ukuran', 'like', $keyword)
                                ->orWhereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('nama_barang', 'like', $keyword));
                        });
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), function (Builder $query) use ($unit): void {
                $query->whereHas('barangUkuran.barang', fn (Builder $barangQuery): Builder => $barangQuery->where('unit', $unit));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'barangUkurans' => BarangUkuran::query()
                ->with('barang')
                ->orderBy('barang_id')
                ->orderBy('ukuran')
                ->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): StokBarang
    {
        return DB::transaction(static function () use ($data): StokBarang {
            $ukuran = BarangUkuran::query()
                ->lockForUpdate()
                ->findOrFail($data['barang_ukuran_id']);

            $delta = (int) $data['stok'];
            $ukuran->stok = ($ukuran->stok ?? 0) + $delta;
            $ukuran->save();

            return StokBarang::query()->create([
                'barang_ukuran_id' => $ukuran->id,
                'stok' => $delta,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StokBarang $stokBarang, array $data): bool
    {
        return DB::transaction(static function () use ($stokBarang, $data): bool {
            $oldUkuranId = $stokBarang->barang_ukuran_id;
            $newUkuranId = (string) $data['barang_ukuran_id'];
            $oldDelta = (int) $stokBarang->stok;
            $newDelta = (int) $data['stok'];

            $ukurans = BarangUkuran::query()
                ->whereIn('id', array_values(array_unique([$oldUkuranId, $newUkuranId])))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldUkuran = $ukurans->get($oldUkuranId);
            if ($oldUkuran !== null) {
                $oldUkuran->stok = ($oldUkuran->stok ?? 0) - $oldDelta;
                $oldUkuran->save();
            }

            $newUkuran = $ukurans->get($newUkuranId);
            if ($newUkuran !== null) {
                $newUkuran->stok = ($newUkuran->stok ?? 0) + $newDelta;
                $newUkuran->save();
            }

            return $stokBarang->update([
                'barang_ukuran_id' => $newUkuranId,
                'stok' => $newDelta,
            ]);
        });
    }

    public function delete(StokBarang $stokBarang): bool
    {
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
