<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;

abstract class BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    protected function extractSearch(array $filters): string
    {
        $search = $filters['search'] ?? '';
        if (is_array($search)) {
            $search = $search['value'] ?? '';
        }

        return trim((string) $search);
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
     * Menjalankan pagination server-side sesuai protokol jQuery DataTables (anti N+1).
     *
     * @param  Builder<covariant Model>|QueryBuilder  $filteredQuery
     * @param  int|Closure(): int  $recordsTotal
     * @param  array<string, mixed>  $params
     * @param  array<string, string|Closure(Builder<covariant Model>|QueryBuilder, string): void>  $sortableColumns
     * @param  Closure(Builder<covariant Model>|QueryBuilder): void  $defaultOrder
     * @param  Closure(mixed, int): array<string, mixed>  $rowMapper
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    protected function buildDataTableResponse(
        Builder|QueryBuilder $filteredQuery,
        int|Closure $recordsTotal,
        array $params,
        array $sortableColumns,
        Closure $defaultOrder,
        Closure $rowMapper
    ): array {
        $draw = max(1, (int) ($params['draw'] ?? 1));
        $start = max(0, (int) ($params['start'] ?? 0));
        $rawLength = (int) ($params['length'] ?? 15);

        $recordsFiltered = $this->countQueryRecords($filteredQuery);
        $totalCount = is_callable($recordsTotal) ? (int) $recordsTotal() : (int) $recordsTotal;

        $this->applyDataTableOrdering($filteredQuery, $params, $sortableColumns, $defaultOrder);

        if ($rawLength > 0) {
            $filteredQuery->skip($start)->take($rawLength);
        }

        $rows = $filteredQuery->get();
        $data = [];
        foreach ($rows as $offset => $row) {
            $mapped = $rowMapper($row, $start + $offset + 1);
            $mapped['DT_RowIndex'] = $start + $offset + 1;
            $data[] = $mapped;
        }

        return [
            'draw' => $draw,
            'recordsTotal' => max($totalCount, $recordsFiltered),
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ];
    }

    /**
     * Mengurutkan query berdasarkan kolom yang di-whitelist DataTables.
     *
     * @param  Builder<covariant Model>|QueryBuilder  $query
     * @param  array<string, mixed>  $params
     * @param  array<string, string|Closure(Builder<covariant Model>|QueryBuilder, string): void>  $sortableColumns
     * @param  Closure(Builder<covariant Model>|QueryBuilder): void  $defaultOrder
     */
    protected function applyDataTableOrdering(
        Builder|QueryBuilder $query,
        array $params,
        array $sortableColumns,
        Closure $defaultOrder
    ): void {
        $orderSpec = $params['order'][0] ?? null;
        if (is_array($orderSpec) && isset($orderSpec['column'])) {
            $colIdx = (int) $orderSpec['column'];
            $colKey = (string) ($params['columns'][$colIdx]['data'] ?? $params['columns'][$colIdx]['name'] ?? '');
            $dir = strtolower((string) ($orderSpec['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

            if ($colKey !== '' && isset($sortableColumns[$colKey])) {
                $target = $sortableColumns[$colKey];
                if ($target instanceof Closure) {
                    $target($query, $dir);
                } else {
                    $query->orderBy($target, $dir);
                }

                return;
            }
        }

        $defaultOrder($query);
    }

    /**
     * Menghitung jumlah baris untuk Eloquent Builder maupun Query Builder secara seragam.
     *
     * @param  Builder<covariant Model>|QueryBuilder  $query
     */
    protected function countQueryRecords(Builder|QueryBuilder $query): int
    {
        $base = $query instanceof QueryBuilder ? clone $query : (clone $query)->toBase();

        return (int) $base->getCountForPagination();
    }

    /**
     * Menerapkan filter kondisi status stok secara konsisten pada query varian ukuran.
     *
     * @param  Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>  $query
     * @return Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>
     */
    protected function applyStokStatusConstraint(Builder|Relation $query, string $stokStatus): Builder|Relation
    {
        return match ($stokStatus) {
            'habis' => $query->whereRaw('COALESCE(stok, 0) <= 0'),
            'menipis' => $query->whereRaw('COALESCE(stok, 0) BETWEEN 1 AND 5'),
            'aman' => $query->whereRaw('COALESCE(stok, 0) > 5'),
            default => $query,
        };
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
