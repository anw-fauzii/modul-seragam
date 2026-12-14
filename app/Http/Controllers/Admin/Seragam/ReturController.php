<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\ReturRequest;
use App\Models\Admin\Seragam\Retur;
use App\Services\Admin\Seragam\ReturService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturController extends BaseSeragamController
{
    public function __construct(
        protected ReturService $service
    ) {
        $this->configureSeragamAuthorization(Retur::class, 'retur');
    }

    public function index(): View
    {
        return view('admin.seragam.retur.index');
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Retur::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(Request $request): View
    {
        return view('admin.seragam.retur.create', array_merge(
            $this->service->formOptions(),
            ['selectedPesananId' => $request->query('pesanan_id')]
        ));
    }

    public function store(ReturRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return $this->redirectSuccess('admin.seragam.retur.index', 'Retur seragam berhasil disimpan.');
    }

    public function show(Retur $retur): View
    {
        return view('admin.seragam.retur.show', [
            'retur' => $this->service->loadDetail($retur),
        ]);
    }

    public function edit(Retur $retur): View
    {
        return view('admin.seragam.retur.edit', array_merge(
            ['retur' => $this->service->loadDetail($retur)],
            $this->service->formOptions()
        ));
    }

    public function update(ReturRequest $request, Retur $retur): RedirectResponse
    {
        $this->service->update($retur, $request->validated());

        return $this->redirectSuccess('admin.seragam.retur.index', 'Retur seragam berhasil diperbarui.');
    }

    public function destroy(Retur $retur): RedirectResponse
    {
        $this->service->delete($retur);

        return $this->redirectSuccess('admin.seragam.retur.index', 'Retur seragam berhasil dihapus.');
    }
}
