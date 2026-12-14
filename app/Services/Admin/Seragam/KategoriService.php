<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Kategori;
use App\Support\SeragamCodeGenerator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class KategoriService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);

        $query = Kategori::query()->withCount('barangs');
        $this->applySearch($query, $search, ['id', 'nama_kategori']);

        return $query
            ->orderBy('nama_kategori')
            ->paginate($perPage)
            ->withQueryString();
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
