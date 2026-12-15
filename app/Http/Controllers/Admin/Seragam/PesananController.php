<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\PesananRequest;
use App\Models\Admin\Seragam\Pesanan;
use App\Services\Admin\Seragam\PesananService;
use App\Services\Admin\Seragam\SeragamPdfReportService;
use App\Support\SeragamPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function exportPdf(Request $request, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('viewAny', Pesanan::class);

        $report = $reportService->pesananDaftarReport($request->only(['search', 'status']));

        return SeragamPdf::download(
            'admin.seragam.pdf.pesanan-daftar',
            $report,
            'daftar-pesanan-seragam-'.now()->format('Ymd-Hi').'.pdf',
            'a4',
            'landscape'
        );
    }

    public function exportNotaPdf(Pesanan $pesanan, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('view', $pesanan);

        $loaded = $reportService->loadPesananNota($pesanan);

        return SeragamPdf::download(
            'admin.seragam.pdf.pesanan-nota',
            ['pesanan' => $loaded],
            "nota-pesanan-{$loaded->id}.pdf",
            'a4',
            'portrait'
        );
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
        $loaded = $this->service->loadDetail($pesanan);

        return view('admin.seragam.pesanan.edit', array_merge(
            ['pesanan' => $loaded],
            $this->service->formOptions($loaded)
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
