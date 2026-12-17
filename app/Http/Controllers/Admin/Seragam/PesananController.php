<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Requests\Admin\Seragam\PesananRequest;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\Retur;
use App\Services\Admin\Seragam\PesananService;
use App\Services\Admin\Seragam\SeragamPdfReportService;
use App\Support\SeragamHtml;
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
        return view('admin.seragam.pesanan.index', $this->service->indexFilterOptions());
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        return response()->json($this->service->dataTable($request->all()));
    }

    public function lookup(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        $kode = trim((string) $request->query('kode', ''));
        if ($kode === '') {
            return response()->json([
                'message' => 'Masukkan atau scan kode barcode struk / invoice terlebih dahulu.',
            ], 422);
        }

        $pesanan = $this->service->findByBarcodeCode($kode);
        if ($pesanan === null) {
            return response()->json([
                'message' => "Struk / Invoice \"{$kode}\" tidak ditemukan.",
            ], 404);
        }

        $user = auth()->user();

        return response()->json([
            'pesanan' => [
                'id' => $pesanan->id,
                'nama_siswa' => $pesanan->nama_siswa,
                'nama_pemesan' => $pesanan->nama_pemesan,
                'kelas' => $pesanan->kelas,
                'status' => $pesanan->status,
                'total_harga' => (int) $pesanan->total_harga,
                'total_harga_formatted' => SeragamHtml::rupiah($pesanan->total_harga),
                'created_at_formatted' => $pesanan->created_at?->format('d/m/Y H:i') ?? '-',
                'petugas' => $pesanan->user?->name ?? '-',
                'returs_count' => $pesanan->returs->count(),
                'items' => $pesanan->details->map(static fn ($detail): array => [
                    'barang_ukuran_id' => $detail->barang_ukuran_id,
                    'nama_barang' => $detail->barangUkuran?->barang?->nama_barang ?? '-',
                    'unit' => $detail->barangUkuran?->barang?->unit ?? '-',
                    'ukuran' => $detail->barangUkuran?->ukuran ?? '-',
                    'kuantitas' => (int) $detail->kuantitas,
                    'subtotal_formatted' => SeragamHtml::rupiah($detail->subtotal),
                ])->values()->all(),
            ],
            'permissions' => [
                'can_lunasi' => $pesanan->status === 'Pending' && ($user?->can('update', $pesanan) ?? false),
                'can_retur' => $pesanan->status !== 'Gagal' && ($user?->can('create', Retur::class) ?? false),
                'can_edit' => $user?->can('update', $pesanan) ?? false,
            ],
            'urls' => [
                'show' => route('admin.seragam.pesanan.show', $pesanan),
                'edit' => route('admin.seragam.pesanan.edit', $pesanan),
                'lunasi' => route('admin.seragam.pesanan.lunasi', $pesanan),
                'struk_print' => route('admin.seragam.pesanan.struk-pdf', ['pesanan' => $pesanan, 'print' => 1]),
                'retur_create' => route('admin.seragam.retur.create', ['pesanan_id' => $pesanan->id]),
            ],
        ]);
    }

    public function tutupKasirSummary(Request $request, SeragamPdfReportService $reportService): JsonResponse
    {
        $this->authorize('viewAny', Pesanan::class);

        $report = $reportService->tutupKasirReport($request->only(['dari', 'sampai', 'user_id']));

        return response()->json([
            'dari' => $report['dari'],
            'sampai' => $report['sampai'],
            'periodeLabel' => $report['periodeLabel'],
            'petugasLabel' => $report['petugasLabel'],
            'summary' => $report['summary'],
            'statusStats' => $report['statusStats'],
            'kasirBreakdown' => $report['kasirBreakdown'],
        ]);
    }

    public function exportTutupKasirPdf(Request $request, SeragamPdfReportService $reportService): View|Response
    {
        $this->authorize('viewAny', Pesanan::class);

        $report = $reportService->tutupKasirReport($request->only(['dari', 'sampai', 'user_id', 'format']));
        $viewName = $report['format'] === 'a4'
            ? 'admin.seragam.pdf.tutup-kasir-a4'
            : 'admin.seragam.pdf.tutup-kasir-80mm';

        if ($report['format'] === '80mm' && $request->boolean('print')) {
            return view($viewName, array_merge($report, ['isBrowserPrint' => true]));
        }

        return SeragamPdf::download(
            $viewName,
            $report,
            'tutup-kasir-seragam-'.$report['format'].'-'.str_replace('-', '', (string) $report['dari']).'.pdf',
            $report['dompdfPaper'],
            $report['dompdfOrientation']
        );
    }

    public function exportStrukPdf(Pesanan $pesanan, Request $request, SeragamPdfReportService $reportService): Response
    {
        $this->authorize('view', $pesanan);

        $report = $reportService->pesananStrukReport($pesanan);

        if ($request->boolean('print', false)) {
            return response()->view('admin.seragam.pdf.pesanan-struk', array_merge($report, [
                'isBrowserPrint' => true,
                'printedAt' => now()->format('d/m/Y H:i'),
                'printedBy' => $request->user()?->name ?? 'Petugas',
            ]));
        }

        return SeragamPdf::download(
            'admin.seragam.pdf.pesanan-struk',
            $report,
            "struk-80mm-{$report['pesanan']->id}.pdf",
            $report['dompdfPaper'],
            $report['dompdfOrientation'],
            $request->boolean('preview', false)
        );
    }

    public function create(): View
    {
        return view('admin.seragam.pesanan.create', $this->service->formOptions());
    }

    public function store(PesananRequest $request): RedirectResponse
    {
        $pesanan = $this->service->store($request->validated(), (int) $request->user()->getKey());

        return redirect()
            ->route('admin.seragam.pesanan.show', $pesanan)
            ->with('success', 'Pesanan seragam berhasil disimpan. Dialog cetak struk 80mm dibuka otomatis.')
            ->with('auto_print_struk', true);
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

    public function markCompleted(Request $request, Pesanan $pesanan): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $pesanan);

        if (! $this->service->markCompleted($pesanan)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Hanya pesanan berstatus Pending yang dapat ditandai lunas.',
                ], 422);
            }

            return $this->redirectError(
                'admin.seragam.pesanan.show',
                'Hanya pesanan berstatus Pending yang dapat ditandai lunas.',
                ['pesanan' => $pesanan]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Pesanan {$pesanan->id} berhasil ditandai Selesai / Lunas.",
                'status' => 'Selesai',
                'struk_print_url' => route('admin.seragam.pesanan.struk-pdf', [
                    'pesanan' => $pesanan,
                    'print' => 1,
                ]),
            ]);
        }

        return redirect()
            ->route('admin.seragam.pesanan.show', $pesanan)
            ->with('success', "Pesanan {$pesanan->id} berhasil ditandai Selesai / Lunas.")
            ->with('auto_print_struk', $request->boolean('print_struk'));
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
