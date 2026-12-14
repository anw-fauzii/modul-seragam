<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Supplier;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SupplierService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildIndexQuery($filters)
            ->orderBy('nama_supplier')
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
            static fn (): int => Supplier::query()->count(),
            $params,
            [
                'id' => 'id',
                'nama_supplier' => 'nama_supplier',
                'penanggung_jawab' => 'penanggung_jawab',
                'telepon' => 'telepon',
                'alamat' => 'alamat',
                'barangs_count' => 'barangs_count',
            ],
            static fn (Builder $q): Builder => $q->orderBy('nama_supplier'),
            static fn (Supplier $item): array => [
                'id' => '<strong>'.e($item->id).'</strong>',
                'nama_supplier' => e($item->nama_supplier),
                'penanggung_jawab' => e($item->penanggung_jawab ?: '-'),
                'telepon' => e($item->telepon ?: '-'),
                'alamat' => e($item->alamat),
                'barangs_count' => SeragamHtml::badge((string) ($item->barangs_count ?? 0), 'info'),
                'aksi' => SeragamHtml::resourceActions(
                    $item,
                    editRoute: route('admin.seragam.supplier.edit', $item),
                    destroyRoute: route('admin.seragam.supplier.destroy', $item),
                ),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Supplier>
     */
    private function buildIndexQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $query = Supplier::query()->withCount('barangs');
        $this->applySearch($query, $search, ['id', 'nama_supplier', 'penanggung_jawab', 'telepon', 'alamat']);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Supplier
    {
        return DB::transaction(static function () use ($data): Supplier {
            return Supplier::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_supplier', 'SPLR-', 3),
                'nama_supplier' => $data['nama_supplier'],
                'penanggung_jawab' => $data['penanggung_jawab'] ?? null,
                'telepon' => $data['telepon'] ?? null,
                'alamat' => $data['alamat'],
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Supplier $supplier, array $data): bool
    {
        return $supplier->update([
            'nama_supplier' => $data['nama_supplier'],
            'penanggung_jawab' => $data['penanggung_jawab'] ?? null,
            'telepon' => $data['telepon'] ?? null,
            'alamat' => $data['alamat'],
        ]);
    }

    public function delete(Supplier $supplier): bool
    {
        if ($this->hasRelatedRecords($supplier, 'barangs', 'barangs_count')) {
            return false;
        }

        return (bool) $supplier->delete();
    }
}
