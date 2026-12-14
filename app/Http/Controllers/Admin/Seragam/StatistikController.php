<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Controllers\Controller;
use App\Models\Admin\Seragam\Pesanan;
use App\Policies\Admin\Seragam\BaseSeragamPolicy;
use App\Services\Admin\Seragam\SeragamPdfReportService;
use App\Services\Admin\Seragam\SeragamStatistikService;
use App\Support\SeragamPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StatistikController extends Controller
{
    public function __construct(
        protected SeragamStatistikService $service
    ) {
        $this->middleware('role:'.implode('|', BaseSeragamPolicy::ALLOWED_ROLES));
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pesanan::class);

        $filters = $request->only(['preset', 'dari', 'sampai', 'unit', 'kategori_id', 'status']);

        return view('admin.seragam.statistik.index', [
            'overview' => $this->service->overview($filters),
            'rekap' => $this->service->rekapKelompok($filters),
            'options' => $this->service->filterOptions(),
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->overview($request->all()));
    }

    public function topProdukData(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->topProdukDataTable($request->all()));
    }

    public function stokKritisData(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->stokKritisDataTable($request->all()));
    }

    public function rekapData(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->rekapKelompok($request->all()));
    }

    public function exportPenjualanPdf(Request $request, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('viewAny', Pesanan::class);

        $report = $reportService->penjualanStatistikReport($request->all());

        return SeragamPdf::download(
            'admin.seragam.pdf.laporan-penjualan',
            $report,
            'laporan-penjualan-seragam-'.now()->format('Ymd-Hi').'.pdf',
            'a4',
            'landscape'
        );
    }
}
