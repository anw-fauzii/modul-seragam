<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\KategoriRequest;
use App\Models\Admin\Seragam\Kategori;
use App\Services\Admin\Seragam\KategoriService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends BaseSeragamController
{
    public function __construct(
        protected KategoriService $service
    ) {
        $this->configureSeragamAuthorization(Kategori::class, 'kategori');
    }

    public function index(): View
    {
        return view('admin.seragam.kategori.index');
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Kategori::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(): View
    {
        return view('admin.seragam.kategori.create');
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return $this->redirectSuccess('admin.seragam.kategori.index', 'Kategori seragam berhasil disimpan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.seragam.kategori.edit', compact('kategori'));
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $this->service->update($kategori, $request->validated());

        return $this->redirectSuccess('admin.seragam.kategori.index', 'Kategori seragam berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if (! $this->service->delete($kategori)) {
            return $this->redirectError(
                'admin.seragam.kategori.index',
                'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.'
            );
        }

        return $this->redirectSuccess('admin.seragam.kategori.index', 'Kategori seragam berhasil dihapus.');
    }
}
