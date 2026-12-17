<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\DataMaster\Kelas;
use App\Models\Admin\DataMaster\Siswa;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\PesananDetail;
use App\Models\User;
use App\Support\SeragamCodeGenerator;
use App\Support\SeragamHtml;
use App\Support\SeragamSize;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildIndexQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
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
            static fn (): int => Pesanan::query()->count(),
            $params,
            [
                'id' => 'id',
                'nama_siswa' => static fn (Builder $q, string $dir): Builder => $q->orderByRaw(
                    'COALESCE((SELECT s.nama_lengkap FROM akademik_master_siswa AS s WHERE s.nis = seragam_pesanan.siswa_nis LIMIT 1), seragam_pesanan.nama_siswa) '.$dir
                ),
                'nama_pemesan' => 'nama_pemesan',
                'kelas' => static fn (Builder $q, string $dir): Builder => $q->orderByRaw(
                    'COALESCE((SELECT k.nama_kelas FROM akademik_master_siswa AS s JOIN akademik_master_kelas AS k ON k.id = s.akademik_master_kelas_id WHERE s.nis = seragam_pesanan.siswa_nis LIMIT 1), seragam_pesanan.kelas) '.$dir
                ),
                'details_count' => 'details_count',
                'total_harga' => 'total_harga',
                'status' => 'status',
            ],
            static fn (Builder $q): Builder => $q->orderByDesc('created_at')->orderByDesc('id'),
            static function (Pesanan $item): array {
                $showUrl = route('admin.seragam.pesanan.show', $item);
                $invoiceHtml = '<a href="'.e($showUrl).'" class="font-weight-bold text-slate-800 hover:text-orange-600">'.e($item->id).'</a>'
                    .'<div class="small text-muted">'.e($item->created_at?->format('d/m/Y H:i') ?? '-').'</div>';

                $extraLinks = [];
                if ($item->status === 'Pending' && auth()->user()?->can('update', $item)) {
                    $extraLinks[] = '<button type="button" '
                        .'class="js-pesanan-lunasi-btn w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition-colors border-0 bg-transparent text-left" '
                        .'style="cursor: pointer;" '
                        .'data-lunasi-url="'.e(route('admin.seragam.pesanan.lunasi', $item)).'" '
                        .'data-struk-url="'.e(route('admin.seragam.pesanan.struk-pdf', ['pesanan' => $item, 'print' => 1])).'" '
                        .'data-invoice="'.e($item->id).'" '
                        .'data-siswa="'.e($item->nama_siswa).'" '
                        .'data-total="'.e(SeragamHtml::rupiah($item->total_harga)).'">'
                        .'<i class="fa fa-check-circle text-emerald-600" style="width: 14px;"></i>'
                        .'<span>Tandai Lunas</span>'
                        .'</button>';
                }
                $extraLinks[] = SeragamHtml::actionLink(
                    route('admin.seragam.pesanan.struk-pdf', ['pesanan' => $item, 'print' => 1]),
                    'Cetak Struk 80mm',
                    'fa fa-print text-orange-500'
                );
                $extraLinks[] = SeragamHtml::actionLink(
                    route('admin.seragam.pesanan.struk-pdf', $item),
                    'Download Struk PDF',
                    'fa fa-receipt text-slate-600'
                );

                return [
                    'id' => $invoiceHtml,
                    'nama_siswa' => e($item->nama_siswa),
                    'nama_pemesan' => e($item->nama_pemesan),
                    'kelas' => e($item->kelas),
                    'details_count' => SeragamHtml::badge((string) ($item->details_count ?? 0).' item', 'secondary'),
                    'total_harga' => '<strong>'.e(SeragamHtml::rupiah($item->total_harga)).'</strong>',
                    'status' => SeragamHtml::statusBadge($item->status),
                    'petugas' => e($item->user?->name ?? '-'),
                    'aksi' => SeragamHtml::resourceActions(
                        $item,
                        showRoute: $showUrl,
                        editRoute: route('admin.seragam.pesanan.edit', $item),
                        destroyRoute: route('admin.seragam.pesanan.destroy', $item),
                        extraLinks: $extraLinks,
                    ),
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Pesanan>
     */
    private function buildIndexQuery(array $filters): Builder
    {
        $filters['search'] = $this->extractSearch($filters);

        return Pesanan::query()
            ->with(array_merge(
                ['user', 'details.barangUkuran.barang'],
                Pesanan::SISWA_EAGER_RELATIONS
            ))
            ->withCount(['details', 'returs'])
            ->filterCriteria($filters);
    }

    /**
     * Opsi filter untuk halaman index Pesanan & modal Tutup Kasir.
     *
     * @return array<string, mixed>
     */
    public function indexFilterOptions(): array
    {
        $kelasOptions = Kelas::query()
            ->select(['nama_kelas', 'jenjang_kelas', 'tingkatan_kelas'])
            ->orderBy('tingkatan_kelas')
            ->orderBy('nama_kelas')
            ->get()
            ->sort(static function (Kelas $a, Kelas $b): int {
                $jenjangCmp = Kelas::compareJenjangOrder((string) ($a->jenjang_kelas ?? ''), (string) ($b->jenjang_kelas ?? ''));
                if ($jenjangCmp !== 0) {
                    return $jenjangCmp;
                }

                return strnatcasecmp((string) $a->nama_kelas, (string) $b->nama_kelas);
            })
            ->pluck('nama_kelas')
            ->filter(static fn (mixed $val): bool => is_string($val) && trim($val) !== '')
            ->unique()
            ->values();

        $kasirIds = Pesanan::query()
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        $kasirUsers = $kasirIds->isNotEmpty()
            ? User::query()->whereIn('id', $kasirIds)->orderBy('name')->get(['id', 'name'])
            : collect();

        return [
            'statuses' => Pesanan::STATUSES,
            'units' => Barang::UNITS,
            'kelasOptions' => $kelasOptions,
            'kasirUsers' => $kasirUsers,
        ];
    }

    /**
     * Pelunasan 1-klik dari status Pending menjadi Selesai tanpa memotong stok ulang.
     */
    public function markCompleted(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan): bool {
            $locked = Pesanan::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return false;
            }

            if ($locked->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'status' => "Pesanan {$locked->id} berstatus {$locked->status}; hanya status Pending yang dapat dilunasi 1-klik.",
                ]);
            }

            $updated = $locked->update(['status' => 'Selesai']);
            $pesanan->setRawAttributes($locked->getAttributes(), true);

            return $updated;
        });
    }

    public function findByBarcodeCode(string $rawCode): ?Pesanan
    {
        $code = trim($rawCode);
        if ($code === '') {
            return null;
        }

        $upper = strtoupper($code);
        $pesanan = Pesanan::query()->where('id', $code)->first()
            ?? ($upper !== $code ? Pesanan::query()->where('id', $upper)->first() : null);

        if ($pesanan === null && mb_strlen($code) >= 5) {
            $pesanan = Pesanan::query()
                ->where('id', 'like', "%{$code}")
                ->orderByDesc('created_at')
                ->first();
        }

        return $pesanan !== null ? $this->loadDetail($pesanan) : null;
    }

    public function loadDetail(Pesanan $pesanan): Pesanan
    {
        return $pesanan->load(array_merge(
            [
                'user',
                'details.barangUkuran.barang',
                'returs.details.pesananDetail.barangUkuran.barang',
                'returs.details.barangUkuran.barang',
            ],
            Pesanan::SISWA_EAGER_RELATIONS
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(?Pesanan $editing = null): array
    {
        $siswas = Siswa::query()
            ->select(['nis', 'akademik_master_kelas_id', 'nama_lengkap'])
            ->active()
            ->with('kelas:id,nama_kelas,jenjang_kelas')
            ->orderBy('nama_lengkap')
            ->get();

        $editingSiswa = $editing?->relationLoaded('siswa') ? $editing->getRelation('siswa') : null;
        if ($editingSiswa instanceof Siswa && ! $siswas->contains('nis', $editingSiswa->nis)) {
            $siswas->prepend($editingSiswa);
        }

        $barangUkurans = SeragamSize::sortSkuList(
            BarangUkuran::query()
                ->with('barang')
                ->orderBy('barang_id')
                ->orderBy('ukuran')
                ->get()
        );

        return [
            'siswas' => $siswas,
            'barangUkurans' => $barangUkurans,
            'statuses' => Pesanan::STATUSES,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, int $userId): Pesanan
    {
        return DB::transaction(function () use ($data, $userId): Pesanan {
            $items = $data['items'];
            $ukuranIds = array_values(array_unique(array_column($items, 'barang_ukuran_id')));

            $ukurans = $this->lockUkurans($ukuranIds);
            [$totalHarga, $detailPayloads] = $this->buildDetailsAndDeductStock(
                $items,
                $ukurans,
                $data['status'] !== 'Gagal'
            );

            $this->persistDirtyStocks($ukurans);

            $pesanan = Pesanan::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_pesanan', 'INV-', 3),
                'siswa_nis' => $data['siswa_nis'],
                'nama_siswa' => null,
                'nama_pemesan' => $data['nama_pemesan'],
                'kelas' => null,
                'total_harga' => $totalHarga,
                'user_id' => $userId,
                'status' => $data['status'],
            ]);

            foreach ($detailPayloads as $payload) {
                $pesanan->details()->create($payload);
            }

            return $pesanan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Pesanan $pesanan, array $data): bool
    {
        return DB::transaction(function () use ($pesanan, $data): bool {
            if ($pesanan->returs()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang sudah memiliki data retur tidak dapat diubah itemnya.',
                ]);
            }

            $pesanan->load('details');
            $items = $data['items'];

            $allUkuranIds = array_values(array_unique(array_merge(
                $pesanan->details->pluck('barang_ukuran_id')->all(),
                array_column($items, 'barang_ukuran_id')
            )));

            $ukurans = $this->lockUkurans($allUkuranIds);

            if ($pesanan->status !== 'Gagal') {
                foreach ($pesanan->details as $oldDetail) {
                    $oldUkuran = $ukurans->get($oldDetail->barang_ukuran_id);
                    if ($oldUkuran !== null) {
                        $oldUkuran->stok = ($oldUkuran->stok ?? 0) + (int) $oldDetail->kuantitas;
                    }
                }
            }

            [$totalHarga, $detailPayloads] = $this->buildDetailsAndDeductStock(
                $items,
                $ukurans,
                $data['status'] !== 'Gagal'
            );

            $this->persistDirtyStocks($ukurans);

            PesananDetail::query()->where('pesanan_id', $pesanan->id)->delete();
            foreach ($detailPayloads as $payload) {
                $pesanan->details()->create($payload);
            }

            $payload = [
                'nama_pemesan' => $data['nama_pemesan'],
                'total_harga' => $totalHarga,
                'status' => $data['status'],
            ];

            $newSiswaNis = $data['siswa_nis'] ?? null;
            if (is_string($newSiswaNis) && $newSiswaNis !== '') {
                $payload['siswa_nis'] = $newSiswaNis;
                $payload['nama_siswa'] = null;
                $payload['kelas'] = null;
            }

            return $pesanan->update($payload);
        });
    }

    public function delete(Pesanan $pesanan): bool
    {
        if ($this->hasRelatedRecords($pesanan, 'returs', 'returs_count')) {
            return false;
        }

        return DB::transaction(function () use ($pesanan): bool {
            $pesanan->load('details');

            if ($pesanan->status !== 'Gagal' && $pesanan->details->isNotEmpty()) {
                $ukuranIds = $pesanan->details->pluck('barang_ukuran_id')->unique()->values()->all();
                $ukurans = $this->lockUkurans($ukuranIds);

                foreach ($pesanan->details as $detail) {
                    $ukuran = $ukurans->get($detail->barang_ukuran_id);
                    if ($ukuran !== null) {
                        $ukuran->stok = ($ukuran->stok ?? 0) + (int) $detail->kuantitas;
                    }
                }

                $this->persistDirtyStocks($ukurans);
            }

            PesananDetail::query()->where('pesanan_id', $pesanan->id)->delete();

            return (bool) $pesanan->delete();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<string, BarangUkuran>  $ukurans
     * @return array{0: int, 1: array<int, array<string, int|string>>}
     */
    private function buildDetailsAndDeductStock(array $items, Collection $ukurans, bool $shouldDeductStock): array
    {
        $totalHarga = 0;
        $detailPayloads = [];

        foreach ($items as $index => $item) {
            $ukuran = $ukurans->get($item['barang_ukuran_id']);
            $qty = (int) $item['kuantitas'];

            if ($ukuran === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.barang_ukuran_id" => 'Barang dan ukuran tidak ditemukan.',
                ]);
            }

            $availableStock = (int) ($ukuran->stok ?? 0);
            if ($shouldDeductStock && $availableStock < $qty) {
                $label = trim(($ukuran->barang?->nama_barang ?? '').' - '.$ukuran->ukuran);

                throw ValidationException::withMessages([
                    "items.{$index}.kuantitas" => "Stok {$label} tersisa {$availableStock}, tidak mencukupi untuk {$qty}.",
                ]);
            }

            $harga = (int) $ukuran->harga_jual;
            $diskon = (int) ($ukuran->diskon ?? 0);
            $subtotal = max(0, ($harga - $diskon) * $qty);
            $totalHarga += $subtotal;

            $detailPayloads[] = [
                'barang_ukuran_id' => $ukuran->id,
                'kuantitas' => $qty,
                'harga' => $harga,
                'diskon' => $diskon,
                'subtotal' => $subtotal,
            ];

            if ($shouldDeductStock) {
                $ukuran->stok = $availableStock - $qty;
            }
        }

        return [$totalHarga, $detailPayloads];
    }
}
