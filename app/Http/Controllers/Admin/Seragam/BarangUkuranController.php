<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\BarangUkuranRequest;
use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use App\Services\Admin\Seragam\BarangUkuranService;
use App\Services\Admin\Seragam\SeragamPdfReportService;
use App\Support\SeragamPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BarangUkuranController extends BaseSeragamController
{
    public function __construct(
        protected BarangUkuranService $service
    ) {
        $this->configureSeragamAuthorization(BarangUkuran::class, 'barang_ukuran');
    }

    public function index(Request $request): View
    {
        $viewMode = $request->query('view', 'matrix') === 'detail' ? 'detail' : 'matrix';

        return view('admin.seragam.barang-ukuran.index', [
            'viewMode' => $viewMode,
            'stats' => $this->service->summaryStats(),
            'units' => Barang::UNITS,
            'options' => $this->service->formOptions(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', BarangUkuran::class);

        $viewMode = $request->query('view', 'matrix') === 'detail' ? 'detail' : 'matrix';
        $payload = $viewMode === 'detail'
            ? $this->service->dataTableDetail($request->all())
            : $this->service->dataTableMatrix($request->all());

        return response()->json($payload);
    }

    public function exportPdf(Request $request, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('viewAny', BarangUkuran::class);

        $report = $reportService->stokBarangReport(
            $request->only(['search', 'unit', 'kategori_id', 'barang_id', 'stok_status'])
        );

        return SeragamPdf::download(
            'admin.seragam.pdf.stok-barang',
            $report,
            'data-stok-seragam-'.now()->format('Ymd-Hi').'.pdf',
            'a4',
            'landscape'
        );
    }

    public function exportBarcodePdf(Request $request, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('viewAny', BarangUkuran::class);

        $report = $reportService->barcodeLabelReport(
            $request->only(['search', 'unit', 'kategori_id', 'barang_id', 'barang_ukuran_id', 'stok_status', 'copies', 'paper'])
        );

        return SeragamPdf::download(
            'admin.seragam.pdf.barcode-label',
            $report,
            'label-barcode-seragam-'.now()->format('Ymd-Hi').'.pdf',
            $report['dompdfPaper'] ?? 'a4',
            $report['dompdfOrientation'] ?? 'portrait',
            $request->boolean('preview', false)
        );
    }

    public function create(Request $request): View
    {
        return view('admin.seragam.barang-ukuran.create', array_merge(
            $this->service->formOptions(),
            ['selectedBarangId' => $request->query('barang_id')]
        ));
    }

    public function store(BarangUkuranRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return $this->redirectSuccess('admin.seragam.barang-ukuran.index', 'Ukuran dan harga barang berhasil disimpan.');
    }

    public function edit(BarangUkuran $barangUkuran): View
    {
        $barangUkuran->loadMissing('barang');

        return view('admin.seragam.barang-ukuran.edit', array_merge(
            ['barangUkuran' => $barangUkuran],
            $this->service->formOptions()
        ));
    }

    public function update(BarangUkuranRequest $request, BarangUkuran $barangUkuran): RedirectResponse
    {
        $this->service->update($barangUkuran, $request->validated());

        return $this->redirectSuccess('admin.seragam.barang-ukuran.index', 'Ukuran dan harga barang berhasil diperbarui.');
    }

    public function destroy(BarangUkuran $barangUkuran): RedirectResponse
    {
        if (! $this->service->delete($barangUkuran)) {
            return $this->redirectError(
                'admin.seragam.barang-ukuran.index',
                'Ukuran barang tidak dapat dihapus karena sudah memiliki riwayat stok, pesanan, atau retur.'
            );
        }

        return $this->redirectSuccess('admin.seragam.barang-ukuran.index', 'Ukuran barang berhasil dihapus.');
    }
}
