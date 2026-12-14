<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Supplier;
use App\Support\SeragamCodeGenerator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SupplierService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);

        $query = Supplier::query()->withCount('barangs');
        $this->applySearch($query, $search, ['id', 'nama_supplier', 'penanggung_jawab', 'telepon', 'alamat']);

        return $query
            ->orderBy('nama_supplier')
            ->paginate($perPage)
            ->withQueryString();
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
