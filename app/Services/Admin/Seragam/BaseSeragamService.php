<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    protected function extractSearch(array $filters): string
    {
        return trim((string) ($filters['search'] ?? ''));
    }

    /**
     * Menerapkan filter pencarian LIKE ke daftar kolom tanpa mengulang query builder.
     *
     * @param  array<int, string>  $columns
     */
    protected function applySearch(Builder $query, string $search, array $columns): Builder
    {
        if ($search === '' || $columns === []) {
            return $query;
        }

        $keyword = "%{$search}%";

        return $query->where(function (Builder $nested) use ($columns, $keyword): void {
            foreach ($columns as $index => $column) {
                if ($index === 0) {
                    $nested->where($column, 'like', $keyword);
                } else {
                    $nested->orWhere($column, 'like', $keyword);
                }
            }
        });
    }

    /**
     * Mengecek relasi anak menggunakan hasil withCount bila sudah dimuat (anti N+1).
     */
    protected function hasRelatedRecords(Model $model, string $relation, string $countAttribute): bool
    {
        if (array_key_exists($countAttribute, $model->getAttributes())) {
            return (int) $model->getAttribute($countAttribute) > 0;
        }

        return $model->{$relation}()->exists();
    }

    /**
     * Mengunci kumpulan record BarangUkuran dalam satu query (anti N+1).
     *
     * @param  array<int, string>  $ukuranIds
     * @return Collection<string, BarangUkuran>
     */
    protected function lockUkurans(array $ukuranIds): Collection
    {
        return BarangUkuran::query()
            ->with('barang')
            ->whereIn('id', $ukuranIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Menyimpan hanya model BarangUkuran yang stoknya berubah.
     *
     * @param  Collection<string, BarangUkuran>  $ukurans
     */
    protected function persistDirtyStocks(Collection $ukurans): void
    {
        foreach ($ukurans as $ukuran) {
            if ($ukuran->isDirty('stok')) {
                $ukuran->save();
            }
        }
    }
}
