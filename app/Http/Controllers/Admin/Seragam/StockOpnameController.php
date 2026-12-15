<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\StockOpnameRequest;
use App\Models\Admin\Seragam\StockOpname;
use App\Services\Admin\Seragam\StockOpnameService;
use App\Support\SeragamPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StockOpnameController extends BaseSeragamController
{
    public function __construct(
        protected StockOpnameService $service
    ) {
        $this->configureSeragamAuthorization(StockOpname::class, 'stock_opname');
    }

    public function index(): View
    {
        return view('admin.seragam.stock-opname.index', [
            'stats' => $this->service->summaryStats(),
            'units' => StockOpname::UNITS,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockOpname::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function create(): View
    {
        return view('admin.seragam.stock-opname.create', $this->service->formOptions());
    }

    public function store(StockOpnameRequest $request): RedirectResponse
    {
        $opname = $this->service->store($request->validated(), (int) $request->user()->getKey());

        return redirect()
            ->route('admin.seragam.stock-opname.show', $opname)
            ->with('success', "Stock Opname {$opname->id} berhasil disimpan dan stok sistem telah disesuaikan.");
    }

    public function show(StockOpname $stockOpname): View
    {
        return view('admin.seragam.stock-opname.show', [
            'opname' => $this->service->loadDetail($stockOpname),
        ]);
    }

    public function exportPdf(StockOpname $stockOpname): Response
    {
        $this->authorize('view', $stockOpname);

        $loaded = $this->service->loadDetail($stockOpname);

        return SeragamPdf::download(
            'admin.seragam.pdf.stock-opname',
            ['opname' => $loaded],
            "berita-acara-opname-{$loaded->id}.pdf",
            'a4',
            'landscape'
        );
    }

    public function destroy(StockOpname $stockOpname): RedirectResponse
    {
        $this->service->delete($stockOpname);

        return $this->redirectSuccess('admin.seragam.stock-opname.index', 'Berita acara Stock Opname dibatalkan dan stok dikembalikan.');
    }
}

