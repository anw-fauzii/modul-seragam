<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\BarangRequest;
use App\Http\Requests\Admin\Seragam\BatchBarangUkuranRequest;
use App\Models\Admin\Seragam\Barang;
use App\Services\Admin\Seragam\BarangService;
use Illuminate\Http\JsonResponse;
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

    public function index(): View
    {
        return view('admin.seragam.barang.index', [
            'options' => $this->service->formOptions(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Barang::class);

        return response()->json($this->service->dataTable($request->all()));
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

    public function syncUkurans(BatchBarangUkuranRequest $request, Barang $barang): RedirectResponse
    {
        $this->authorize('update', $barang);

        $this->service->syncUkurans($barang, $request->validated('rows'));

        return redirect()
            ->route('admin.seragam.barang.show', $barang)
            ->with('success', 'Daftar ukuran dan harga barang berhasil disimpan.');
    }
}
