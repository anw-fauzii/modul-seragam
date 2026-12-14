<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\StokBarangRequest;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\StokBarang;
use App\Services\Admin\Seragam\StokBarangService;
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

    public function index(Request $request): View
    {
        return view('admin.seragam.stok-barang.index', [
            'stokLogs' => $this->service->paginate($request->only(['search', 'unit'])),
            'units' => Barang::UNITS,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.seragam.stok-barang.create', array_merge(
            $this->service->formOptions(),
            ['selectedBarangUkuranId' => $request->query('barang_ukuran_id')]
        ));
    }

    public function store(StokBarangRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return $this->redirectSuccess('admin.seragam.stok-barang.index', 'Mutasi stok barang berhasil dicatat.');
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
