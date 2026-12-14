<?php

namespace App\Services\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\PesananDetail;
use App\Models\Admin\Seragam\Retur;
use App\Models\Admin\Seragam\ReturDetail;
use App\Support\SeragamCodeGenerator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturService extends BaseSeragamService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = $this->extractSearch($filters);

        return Retur::query()
            ->with([
                'pesanan.user',
                'details.pesananDetail.barangUkuran.barang',
                'details.barangUkuran.barang',
            ])
            ->withCount('details')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('id', 'like', $keyword)
                        ->orWhere('pesanan_id', 'like', $keyword)
                        ->orWhereHas('pesanan', function (Builder $pesananQuery) use ($keyword): void {
                            $pesananQuery->where('nama_siswa', 'like', $keyword)
                                ->orWhere('nama_pemesan', 'like', $keyword);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadDetail(Retur $retur): Retur
    {
        return $retur->load([
            'pesanan.user',
            'details.pesananDetail.barangUkuran.barang',
            'details.barangUkuran.barang',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'pesanans' => Pesanan::query()
                ->with(['details.barangUkuran.barang'])
                ->where('status', '!=', 'Gagal')
                ->orderByDesc('created_at')
                ->get(),
            'barangUkurans' => BarangUkuran::query()
                ->with('barang')
                ->orderBy('barang_id')
                ->orderBy('ukuran')
                ->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Retur
    {
        return DB::transaction(function () use ($data): Retur {
            $items = $data['items'];
            $pesananDetails = PesananDetail::query()
                ->whereIn('id', array_column($items, 'pesanan_detail_id'))
                ->get()
                ->keyBy('id');

            $ukuranIds = $pesananDetails->pluck('barang_ukuran_id')
                ->merge(array_filter(array_column($items, 'barang_ukuran_id')))
                ->unique()
                ->values()
                ->all();

            $ukurans = $this->lockUkurans($ukuranIds);
            $this->applyReturStockDeltas($items, $pesananDetails, $ukurans);
            $this->persistDirtyStocks($ukurans);

            $retur = Retur::query()->create([
                'id' => SeragamCodeGenerator::nextForDate('seragam_retur', 'RTR-', 3),
                'pesanan_id' => $data['pesanan_id'],
            ]);

            $this->insertReturDetails($retur, $items);

            Pesanan::query()
                ->where('id', $data['pesanan_id'])
                ->update(['status' => 'Retur']);

            return $retur;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Retur $retur, array $data): bool
    {
        return DB::transaction(function () use ($retur, $data): bool {
            $retur->load('details.pesananDetail');
            $oldPesananId = $retur->pesanan_id;
            $items = $data['items'];

            $newPesananDetails = PesananDetail::query()
                ->whereIn('id', array_column($items, 'pesanan_detail_id'))
                ->get()
                ->keyBy('id');

            $ukuranIds = $retur->details
                ->map(static fn (ReturDetail $detail): ?string => $detail->pesananDetail?->barang_ukuran_id)
                ->merge($retur->details->pluck('barang_ukuran_id'))
                ->merge($newPesananDetails->pluck('barang_ukuran_id'))
                ->merge(array_column($items, 'barang_ukuran_id'))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $ukurans = $this->lockUkurans($ukuranIds);
            $this->reverseReturStockDeltas($retur->details, $ukurans);
            $this->applyReturStockDeltas($items, $newPesananDetails, $ukurans);
            $this->persistDirtyStocks($ukurans);

            ReturDetail::query()->where('retur_id', $retur->id)->delete();
            $this->insertReturDetails($retur, $items);

            $updated = $retur->update([
                'pesanan_id' => $data['pesanan_id'],
            ]);

            if ($oldPesananId !== $data['pesanan_id'] && ! Retur::query()->where('pesanan_id', $oldPesananId)->exists()) {
                Pesanan::query()->where('id', $oldPesananId)->update(['status' => 'Selesai']);
            }

            Pesanan::query()->where('id', $data['pesanan_id'])->update(['status' => 'Retur']);

            return $updated;
        });
    }

    public function delete(Retur $retur): bool
    {
        return DB::transaction(function () use ($retur): bool {
            $retur->load('details.pesananDetail');
            $pesananId = $retur->pesanan_id;

            $ukuranIds = $retur->details
                ->map(static fn (ReturDetail $detail): ?string => $detail->pesananDetail?->barang_ukuran_id)
                ->merge($retur->details->pluck('barang_ukuran_id'))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($ukuranIds !== []) {
                $ukurans = $this->lockUkurans($ukuranIds);
                $this->reverseReturStockDeltas($retur->details, $ukurans);
                $this->persistDirtyStocks($ukurans);
            }

            ReturDetail::query()->where('retur_id', $retur->id)->delete();
            $deleted = (bool) $retur->delete();

            if ($deleted && ! Retur::query()->where('pesanan_id', $pesananId)->exists()) {
                Pesanan::query()
                    ->where('id', $pesananId)
                    ->where('status', 'Retur')
                    ->update(['status' => 'Selesai']);
            }

            return $deleted;
        });
    }

    /**
     * @param  Collection<int, ReturDetail>  $details
     * @param  Collection<string, BarangUkuran>  $ukurans
     */
    private function reverseReturStockDeltas(Collection $details, Collection $ukurans): void
    {
        foreach ($details as $detail) {
            $qty = (int) $detail->kuantitas;
            $originalId = $detail->pesananDetail?->barang_ukuran_id;

            if ($originalId !== null && ($originalUkuran = $ukurans->get($originalId)) !== null) {
                $originalUkuran->stok = ($originalUkuran->stok ?? 0) - $qty;
            }

            if ($detail->barang_ukuran_id !== null && ($replacementUkuran = $ukurans->get($detail->barang_ukuran_id)) !== null) {
                $replacementUkuran->stok = ($replacementUkuran->stok ?? 0) + $qty;
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<int, PesananDetail>  $pesananDetails
     * @param  Collection<string, BarangUkuran>  $ukurans
     */
    private function applyReturStockDeltas(array $items, Collection $pesananDetails, Collection $ukurans): void
    {
        foreach ($items as $index => $item) {
            $detail = $pesananDetails->get((int) $item['pesanan_detail_id']);
            $qty = (int) $item['kuantitas'];

            if ($detail !== null && ($originalUkuran = $ukurans->get($detail->barang_ukuran_id)) !== null) {
                $originalUkuran->stok = ($originalUkuran->stok ?? 0) + $qty;
            }

            $replacementId = $item['barang_ukuran_id'] ?? null;
            if ($replacementId === null) {
                continue;
            }

            $replacementUkuran = $ukurans->get($replacementId);
            if ($replacementUkuran === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.barang_ukuran_id" => 'Barang pengganti tidak ditemukan.',
                ]);
            }

            $availableStock = (int) ($replacementUkuran->stok ?? 0);
            if ($availableStock < $qty) {
                $label = trim(($replacementUkuran->barang?->nama_barang ?? '').' - '.$replacementUkuran->ukuran);

                throw ValidationException::withMessages([
                    "items.{$index}.barang_ukuran_id" => "Stok pengganti {$label} tersisa {$availableStock}, tidak mencukupi untuk {$qty}.",
                ]);
            }

            $replacementUkuran->stok = $availableStock - $qty;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function insertReturDetails(Retur $retur, array $items): void
    {
        foreach ($items as $item) {
            $retur->details()->create([
                'pesanan_detail_id' => (int) $item['pesanan_detail_id'],
                'kuantitas' => (int) $item['kuantitas'],
                'barang_ukuran_id' => $item['barang_ukuran_id'] ?? null,
            ]);
        }
    }
}
