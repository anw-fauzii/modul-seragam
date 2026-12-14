<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\BarangRequest;
use App\Models\Admin\Seragam\Barang;
use App\Services\Admin\Seragam\BarangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends BaseSeragamController
{
    public function __construct(
        protected BarangService $service
    ) {
        $this->configureSeragamAuthorization(Barang::class, 'barang');
    }

    public function index(Request $request): View
    {
        return view('admin.seragam.barang.index', [
            'barangs' => $this->service->paginate($request->only(['search', 'unit', 'kategori_id'])),
            'options' => $this->service->formOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.seragam.barang.create', $this->service->formOptions());
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), $request->file('foto'));

        return $this->redirectSuccess('admin.seragam.barang.index', 'Barang seragam berhasil disimpan.');
    }

    public function show(Barang $barang): View
    {
        return view('admin.seragam.barang.show', [
            'barang' => $this->service->loadDetail($barang),
        ]);
    }

    public function edit(Barang $barang): View
    {
        return view('admin.seragam.barang.edit', array_merge(
            ['barang' => $barang],
            $this->service->formOptions()
        ));
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
    {
        $this->service->update($barang, $request->validated(), $request->file('foto'));

        return $this->redirectSuccess('admin.seragam.barang.index', 'Barang seragam berhasil diperbarui.');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        if (! $this->service->delete($barang)) {
            return $this->redirectError(
                'admin.seragam.barang.index',
                'Barang tidak dapat dihapus karena ukuran barang sudah memiliki riwayat stok atau transaksi.'
            );
        }

        return $this->redirectSuccess('admin.seragam.barang.index', 'Barang seragam berhasil dihapus.');
    }
}
