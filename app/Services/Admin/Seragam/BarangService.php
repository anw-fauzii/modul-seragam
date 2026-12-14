<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Supplier;
use App\Support\SeragamCodeGenerator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BarangService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);
        $unit = trim((string) ($filters['unit'] ?? ''));
        $kategoriId = trim((string) ($filters['kategori_id'] ?? ''));

        $query = Barang::query()
            ->with(['kategori', 'supplier'])
            ->withCount('ukurans')
            ->withSum('ukurans', 'stok');

        $this->applySearch($query, $search, ['id', 'nama_barang']);

        return $query
            ->when(in_array($unit, Barang::UNITS, true), fn (Builder $q): Builder => $q->where('unit', $unit))
            ->when($kategoriId !== '', fn (Builder $q): Builder => $q->where('kategori_id', $kategoriId))
            ->orderBy('unit')
            ->orderBy('nama_barang')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadDetail(Barang $barang): Barang
    {
        return $barang->load([
            'kategori',
            'supplier',
            'ukurans' => static function ($query): void {
                $query->withCount(['stokBarangs', 'pesananDetails', 'returDetails'])
                    ->orderBy('ukuran');
            },
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'kategoris' => Kategori::query()->orderBy('nama_kategori')->get(),
            'suppliers' => Supplier::query()->orderBy('nama_supplier')->get(),
            'units' => Barang::UNITS,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, ?UploadedFile $foto = null): Barang
    {
        $fotoPath = $foto ? $foto->store('seragam/barang', 'public') : null;

        return DB::transaction(static function () use ($data, $fotoPath): Barang {
            return Barang::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_barang', $data['unit'].'-', 2),
                'kategori_id' => $data['kategori_id'],
                'supplier_id' => $data['supplier_id'],
                'nama_barang' => $data['nama_barang'],
                'unit' => $data['unit'],
                'foto' => $fotoPath,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Barang $barang, array $data, ?UploadedFile $foto = null): bool
    {
        $fotoPath = $barang->foto;

        if ($foto !== null) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $foto->store('seragam/barang', 'public');
        } elseif (! empty($data['hapus_foto']) && $fotoPath) {
            Storage::disk('public')->delete($fotoPath);
            $fotoPath = null;
        }

        return $barang->update([
            'kategori_id' => $data['kategori_id'],
            'supplier_id' => $data['supplier_id'],
            'nama_barang' => $data['nama_barang'],
            'unit' => $data['unit'],
            'foto' => $fotoPath,
        ]);
    }

    public function delete(Barang $barang): bool
    {
        $hasDependentTransactions = BarangUkuran::query()
            ->where('barang_id', $barang->getKey())
            ->where(static function (Builder $query): void {
                $query->has('stokBarangs')
                    ->orHas('pesananDetails')
                    ->orHas('returDetails');
            })
            ->exists();

        if ($hasDependentTransactions) {
            return false;
        }

        if ($barang->foto) {
            Storage::disk('public')->delete($barang->foto);
        }

        return (bool) $barang->delete();
    }
}
