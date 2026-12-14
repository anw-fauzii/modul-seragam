<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Support\SeragamCodeGenerator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BarangUkuranService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $barangId = trim((string) ($filters['barang_id'] ?? ''));

        return BarangUkuran::query()
            ->with(['barang.kategori', 'barang.supplier'])
            ->withCount(['stokBarangs', 'pesananDetails', 'returDetails'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('id', 'like', $keyword)
                        ->orWhere('ukuran', 'like', $keyword)
                        ->orWhereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('nama_barang', 'like', $keyword));
                });
            })
            ->when(in_array($unit, Barang::UNITS, true), function (Builder $query) use ($unit): void {
                $query->whereHas('barang', fn (Builder $barangQuery): Builder => $barangQuery->where('unit', $unit));
            })
            ->when($barangId !== '', fn (Builder $query): Builder => $query->where('barang_id', $barangId))
            ->orderBy('barang_id')
            ->orderBy('ukuran')
            ->paginate($perPage)
            ->withQueryString();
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
            || $this->hasRelatedRecords($barangUkuran, 'returDetails', 'retur_details_count');

        if ($hasDependencies) {
            return false;
        }

        return (bool) $barangUkuran->delete();
    }
}
