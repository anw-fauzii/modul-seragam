<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\SupplierRequest;
use App\Models\Admin\Seragam\Supplier;
use App\Services\Admin\Seragam\SupplierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends BaseSeragamController
{
    public function __construct(
        protected SupplierService $service
    ) {
        $this->configureSeragamAuthorization(Supplier::class, 'supplier');
    }

    public function index(): View
    {
        return view('admin.seragam.supplier.index');
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Supplier::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(): View
    {
        return view('admin.seragam.supplier.create');
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return $this->redirectSuccess('admin.seragam.supplier.index', 'Supplier seragam berhasil disimpan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.seragam.supplier.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->service->update($supplier, $request->validated());

        return $this->redirectSuccess('admin.seragam.supplier.index', 'Supplier seragam berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if (! $this->service->delete($supplier)) {
            return $this->redirectError(
                'admin.seragam.supplier.index',
                'Supplier tidak dapat dihapus karena masih digunakan oleh data barang.'
            );
        }

        return $this->redirectSuccess('admin.seragam.supplier.index', 'Supplier seragam berhasil dihapus.');
    }
}
