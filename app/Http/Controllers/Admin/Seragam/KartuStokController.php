<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Models\Admin\Seragam\StokBarang;
use App\Policies\Admin\Seragam\BaseSeragamPolicy;
use App\Services\Admin\Seragam\KartuStokService;
use App\Support\SeragamPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class KartuStokController extends BaseSeragamController
{
    public function __construct(
        protected KartuStokService $service
    ) {
        $this->middleware('role:'.implode('|', BaseSeragamPolicy::ALLOWED_ROLES));
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StokBarang::class);

        $skuId = trim((string) $request->query('barang_ukuran_id', ''));
        $ledger = $skuId !== ''
            ? $this->service->ledgerForSku($skuId, $request->only(['dari', 'sampai', 'sumber']))
            : null;

        return view('admin.seragam.kartu-stok.index', array_merge(
            $this->service->formOptions(),
            [
                'ledger' => $ledger,
                'filters' => [
                    'barang_ukuran_id' => $skuId,
                    'dari' => (string) $request->query('dari', ''),
                    'sampai' => (string) $request->query('sampai', ''),
                    'sumber' => (string) $request->query('sumber', ''),
                ],
            ]
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StokBarang::class);

        return response()->json($this->service->summaryDataTable($request->all()));
    }

    public function exportPdf(Request $request): Response
    {
        $this->authorize('viewAny', StokBarang::class);

        $validated = $request->validate([
            'barang_ukuran_id' => ['required', 'string', 'exists:seragam_barang_ukuran,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'sumber' => ['nullable', 'string'],
        ]);

        $ledger = $this->service->ledgerForSku(
            (string) $validated['barang_ukuran_id'],
            $validated
        );

        return SeragamPdf::download(
            'admin.seragam.pdf.kartu-stok',
            $ledger,
            'kartu-stok-'.$validated['barang_ukuran_id'].'-'.now()->format('Ymd-Hi').'.pdf',
            'a4',
            'landscape'
        );
    }
}

