<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\BatchStokBarangRequest;
use App\Http\Requests\Admin\Seragam\StokBarangRequest;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\StokBarang;
use App\Services\Admin\Seragam\StokBarangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokBarangController extends BaseSeragamController
{
    public function __construct(
        protected StokBarangService $service
    ) {
        $this->configureSeragamAuthorization(StokBarang::class, 'stok_barang');
    }

    public function index(): View
    {
        return view('admin.seragam.stok-barang.index', [
            'stats' => $this->service->summaryStats(),
            'units' => Barang::UNITS,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StokBarang::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(Request $request): View
    {
        return view('admin.seragam.stok-barang.create', array_merge(
            $this->service->formOptions(),
            [
                'selectedBarangId' => $request->query('barang_id'),
                'selectedBarangUkuranId' => $request->query('barang_ukuran_id'),
            ]
        ));
    }

    public function store(StokBarangRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), (int) $request->user()->getKey());

        return $this->redirectSuccess('admin.seragam.stok-barang.index', 'Mutasi stok barang berhasil dicatat.');
    }

    public function storeBatch(BatchStokBarangRequest $request): RedirectResponse
    {
        $this->authorize('create', StokBarang::class);

        $validated = $request->validated();
        $count = $this->service->storeBatch(
            $validated['items'],
            (string) ($validated['jenis'] ?? StokBarang::JENIS_RESTOCK),
            $validated['keterangan'] ?? null,
            (int) $request->user()->getKey()
        );

        return $this->redirectSuccess(
            'admin.seragam.stok-barang.index',
            "Mutasi stok untuk {$count} ukuran berhasil dicatat."
        );
    }

    public function edit(StokBarang $stokBarang): View
    {
        return view('admin.seragam.stok-barang.edit', array_merge(
            ['stokBarang' => $stokBarang],
            $this->service->formOptions()
        ));
    }

    public function update(StokBarangRequest $request, StokBarang $stokBarang): RedirectResponse
    {
        $this->service->update($stokBarang, $request->validated());

        return $this->redirectSuccess('admin.seragam.stok-barang.index', 'Mutasi stok barang berhasil diperbarui.');
    }

    public function destroy(StokBarang $stokBarang): RedirectResponse
    {
        $this->service->delete($stokBarang);

        return $this->redirectSuccess('admin.seragam.stok-barang.index', 'Mutasi stok barang berhasil dihapus dan stok dikembalikan.');
    }
}
