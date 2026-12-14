<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\PesananRequest;
use App\Models\Admin\Seragam\Pesanan;
use App\Services\Admin\Seragam\PesananService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananController extends BaseSeragamController
{
    public function __construct(
        protected PesananService $service
    ) {
        $this->configureSeragamAuthorization(Pesanan::class, 'pesanan');
    }

    public function index(): View
    {
        return view('admin.seragam.pesanan.index', [
            'statuses' => Pesanan::STATUSES,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(): View
    {
        return view('admin.seragam.pesanan.create', $this->service->formOptions());
    }

    public function store(PesananRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), (int) $request->user()->getKey());

        return $this->redirectSuccess('admin.seragam.pesanan.index', 'Pesanan seragam berhasil disimpan.');
    }

    public function show(Pesanan $pesanan): View
    {
        return view('admin.seragam.pesanan.show', [
            'pesanan' => $this->service->loadDetail($pesanan),
        ]);
    }

    public function edit(Pesanan $pesanan): View
    {
        return view('admin.seragam.pesanan.edit', array_merge(
            ['pesanan' => $this->service->loadDetail($pesanan)],
            $this->service->formOptions()
        ));
    }

    public function update(PesananRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $this->service->update($pesanan, $request->validated());

        return $this->redirectSuccess('admin.seragam.pesanan.index', 'Pesanan seragam berhasil diperbarui.');
    }

    public function destroy(Pesanan $pesanan): RedirectResponse
    {
        if (! $this->service->delete($pesanan)) {
            return $this->redirectError(
                'admin.seragam.pesanan.index',
                'Pesanan tidak dapat dihapus karena sudah memiliki data retur.'
            );
        }

        return $this->redirectSuccess('admin.seragam.pesanan.index', 'Pesanan seragam berhasil dihapus.');
    }
}
