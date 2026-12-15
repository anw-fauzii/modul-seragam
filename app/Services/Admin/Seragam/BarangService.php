<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\StokBarang;
use App\Models\Admin\Seragam\Supplier;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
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
        return $this->buildIndexQuery($filters)
            ->orderBy('unit')
            ->orderBy('nama_barang')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTable(array $params): array
    {
        $canRestock = (bool) auth()->user()?->can('create', StokBarang::class);

        return $this->buildDataTableResponse(
            $this->buildIndexQuery($params),
            static fn (): int => Barang::query()->count(),
            $params,
            [
                'id' => 'id',
                'barang' => 'nama_barang',
                'unit' => 'unit',
                'ukurans_count' => 'ukurans_count',
                'total_stok' => 'ukurans_sum_stok',
            ],
            static fn (Builder $q): Builder => $q->orderBy('unit')->orderBy('nama_barang'),
            static function (Barang $item) use ($canRestock): array {
                $showUrl = route('admin.seragam.barang.show', $item);
                $fotoHtml = $item->foto
                    ? '<img src="'.e(asset('storage/'.$item->foto)).'" alt="'.e($item->nama_barang).'" class="rounded" style="width: 36px; height: 36px; object-fit: cover;">'
                    : '';
                $barangHtml = '<div class="d-flex align-items-center gap-2">'
                    .$fotoHtml
                    .'<a href="'.e($showUrl).'" class="font-weight-semibold text-slate-800 hover:text-orange-600">'.e($item->nama_barang).'</a>'
                    .'</div>';

                $extraLinks = $canRestock
                    ? [
                        SeragamHtml::actionLink(
                            route('admin.seragam.stok-barang.create', ['barang_id' => $item->id]),
                            'Restock Massal',
                            'fa fa-cubes text-emerald-500',
                            'hover:bg-emerald-50 hover:text-emerald-600'
                        ),
                    ]
                    : [];

                return [
                    'id' => '<strong>'.e($item->id).'</strong>',
                    'barang' => $barangHtml,
                    'kategori' => e($item->kategori?->nama_kategori ?? '-'),
                    'supplier' => e($item->supplier?->nama_supplier ?? '-'),
                    'unit' => SeragamHtml::statusBadge($item->unit),
                    'ukurans_count' => '<a href="'.e($showUrl).'" class="badge badge-info text-decoration-none">'.e((string) ($item->ukurans_count ?? 0)).' ukuran</a>',
                    'total_stok' => SeragamHtml::stockPill($item->ukurans_sum_stok ?? 0),
                    'aksi' => SeragamHtml::resourceActions(
                        $item,
                        showRoute: $showUrl,
                        editRoute: route('admin.seragam.barang.edit', $item),
                        destroyRoute: route('admin.seragam.barang.destroy', $item),
                        extraLinks: $extraLinks
                    ),
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Barang>
     */
    private function buildIndexQuery(array $filters): Builder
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
            ->when($kategoriId !== '', fn (Builder $q): Builder => $q->where('kategori_id', $kategoriId));
    }

    public function loadDetail(Barang $barang): Barang
    {
        $barang->load([
            'kategori',
            'supplier',
            'ukurans' => static function ($query): void {
                $query->withCount(['stokBarangs', 'pesananDetails', 'returDetails', 'stockOpnameDetails'])
                    ->orderBy('ukuran');
            },
        ]);

        $barang->setRelation('ukurans', SeragamSize::sortCollection($barang->ukurans));

        return $barang;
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

    /**
     * Sinkronisasi tambah dan ubah banyak varian ukuran sekaligus dalam satu transaksi.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function syncUkurans(Barang $barang, array $rows): void
    {
        DB::transaction(static function () use ($barang, $rows): void {
            $existing = BarangUkuran::query()
                ->where('barang_id', $barang->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($rows as $row) {
                $id = $row['id'] ?? null;

                if ($id !== null && $existing->has($id)) {
                    $existing->get($id)->update([
                        'ukuran' => $row['ukuran'],
                        'harga_dasar' => (int) $row['harga_dasar'],
                        'harga_jual' => (int) $row['harga_jual'],
                        'diskon' => (int) ($row['diskon'] ?? 0),
                    ]);

                    continue;
                }

                BarangUkuran::query()->create([
                    'id' => SeragamCodeGenerator::nextForDate('seragam_barang_ukuran', $barang->unit, 3),
                    'barang_id' => $barang->getKey(),
                    'ukuran' => $row['ukuran'],
                    'harga_dasar' => (int) $row['harga_dasar'],
                    'harga_jual' => (int) $row['harga_jual'],
                    'stok' => (int) ($row['stok'] ?? 0),
                    'diskon' => (int) ($row['diskon'] ?? 0),
                ]);
            }
        });
    }
}
