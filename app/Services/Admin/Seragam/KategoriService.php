<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Kategori;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class KategoriService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildIndexQuery($filters)
            ->orderBy('nama_kategori')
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
            static fn (): int => Kategori::query()->count(),
            $params,
            [
                'id' => 'id',
                'nama_kategori' => 'nama_kategori',
                'barangs_count' => 'barangs_count',
            ],
            static fn (Builder $q): Builder => $q->orderBy('nama_kategori'),
            static fn (Kategori $item): array => [
                'id' => '<strong>'.e($item->id).'</strong>',
                'nama_kategori' => e($item->nama_kategori),
                'barangs_count' => SeragamHtml::badge((string) ($item->barangs_count ?? 0), 'info'),
                'aksi' => SeragamHtml::resourceActions(
                    $item,
                    editRoute: route('admin.seragam.kategori.edit', $item),
                    destroyRoute: route('admin.seragam.kategori.destroy', $item),
                ),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Kategori>
     */
    private function buildIndexQuery(array $filters): Builder
    {
        $search = $this->extractSearch($filters);
        $query = Kategori::query()->withCount('barangs');
        $this->applySearch($query, $search, ['id', 'nama_kategori']);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Kategori
    {
        return DB::transaction(static function () use ($data): Kategori {
            return Kategori::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_kategori', 'KTG-', 3),
                'nama_kategori' => $data['nama_kategori'],
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Kategori $kategori, array $data): bool
    {
        return $kategori->update([
            'nama_kategori' => $data['nama_kategori'],
        ]);
    }

    public function delete(Kategori $kategori): bool
    {
        if ($this->hasRelatedRecords($kategori, 'barangs', 'barangs_count')) {
            return false;
        }

        return (bool) $kategori->delete();
    }
}
