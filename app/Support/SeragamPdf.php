<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class SeragamPdf
{
    /**
     * Merender view Blade menjadi file PDF menggunakan Dompdf.
     *
     * @param  array<string, mixed>  $data
     * @param  string|array<int, float|int>  $paper
     */
    public static function renderBinary(
        string $view,
        array $data = [],
        string|array $paper = 'a4',
        string $orientation = 'landscape'
    ): string {
        $options = new Options;
        $options->setIsHtml5ParserEnabled(true);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot([base_path()]);

        $cacheDir = storage_path('framework/cache');
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $options->setTempDir($cacheDir);
        }

        $dompdf = new Dompdf($options);
        $html = view($view, array_merge([
            'logoDataUri' => self::logoDataUri(),
            'printedAt' => now()->format('d/m/Y H:i'),
            'printedBy' => auth()->user()?->name ?? 'System',
        ], $data))->render();

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Menghasilkan HTTP Response untuk download atau preview PDF.
     *
     * @param  array<string, mixed>  $data
     * @param  string|array<int, float|int>  $paper
     */
    public static function download(
        string $view,
        array $data,
        string $filename,
        string|array $paper = 'a4',
        string $orientation = 'landscape',
        bool $inline = false
    ): Response {
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'laporan-seragam.pdf';
        if (! str_ends_with(strtolower($safeName), '.pdf')) {
            $safeName .= '.pdf';
        }

        $disposition = $inline ? 'inline' : 'attachment';
        $binary = self::renderBinary($view, $data, $paper, $orientation);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Mengonversi ukuran kertas milimeter ke koordinat poin Dompdf [0, 0, w, h].
     *
     * @return array<int, float>
     */
    public static function mmPaper(float $widthMm, float $heightMm): array
    {
        $factor = 72 / 25.4;

        return [
            0.0,
            0.0,
            round($widthMm * $factor, 2),
            round($heightMm * $factor, 2),
        ];
    }

    public static function logoDataUri(): ?string
    {
        $candidates = [
            storage_path('app/public/logo/samping.png'),
            public_path('storage/logo/samping.png'),
            public_path('logo.png'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                $content = @file_get_contents($path);
                if ($content !== false) {
                    $mime = mime_content_type($path) ?: 'image/png';

                    return 'data:'.$mime.';base64,'.base64_encode($content);
                }
            }
        }

        return null;
    }
}
