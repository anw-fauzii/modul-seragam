<?php

namespace App\Support;

use InvalidArgumentException;

class SeragamBarcode
{
    /**
     * Tabel pola lebar bar & space standar ISO/IEC 15417 Code 128 (indeks 0-106).
     *
     * @var list<string>
     */
    private const array PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    private const int START_B = 104;

    private const int STOP = 106;

    /**
     * Menghasilkan daftar segmen batang hitam Code 128B dalam satuan modul (untuk SVG/HTML).
     *
     * @return array{total_modules: int, bars: list<array{x: int, width: int}>}
     */
    public static function encodeCode128B(string $text, int $quietZoneModules = 10): array
    {
        $normalized = trim($text);
        if ($normalized === '') {
            throw new InvalidArgumentException('Teks barcode tidak boleh kosong.');
        }

        $symbols = [self::START_B];
        $checksum = self::START_B;
        $length = strlen($normalized);

        for ($i = 0; $i < $length; $i++) {
            $ascii = ord($normalized[$i]);
            if ($ascii < 32 || $ascii > 126) {
                throw new InvalidArgumentException("Karakter tidak didukung pada Code 128B: {$normalized[$i]}");
            }

            $value = $ascii - 32;
            $symbols[] = $value;
            $checksum += ($i + 1) * $value;
        }

        $symbols[] = $checksum % 103;
        $symbols[] = self::STOP;

        $cursor = $quietZoneModules;
        $bars = [];

        foreach ($symbols as $symbolIndex) {
            $pattern = self::PATTERNS[$symbolIndex];
            $pLen = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pattern[$j];
                if ($j % 2 === 0) {
                    $bars[] = ['x' => $cursor, 'width' => $w];
                }
                $cursor += $w;
            }
        }

        return [
            'total_modules' => $cursor + $quietZoneModules,
            'bars' => $bars,
        ];
    }

    /**
     * Menghasilkan SVG Code 128B untuk preview web maupun data URI Dompdf.
     */
    public static function svg(string $text, int $heightPx = 46): string
    {
        $encoded = self::encodeCode128B($text);
        $rects = '';
        foreach ($encoded['bars'] as $bar) {
            $rects .= '<rect x="'.$bar['x'].'" y="0" width="'.$bar['width'].'" height="'.$heightPx.'" fill="#000000"/>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$encoded['total_modules'].' '.$heightPx.'" shape-rendering="crispEdges" preserveAspectRatio="none">'
            .'<rect x="0" y="0" width="'.$encoded['total_modules'].'" height="'.$heightPx.'" fill="#ffffff"/>'
            .$rects
            .'</svg>';
    }

    /**
     * Menghasilkan data URI base64 SVG agar 100% kompatibel dengan Dompdf offline.
     */
    public static function svgDataUri(string $text, int $heightPx = 46): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($text, $heightPx));
    }

    /**
     * Mengekspos tabel pola hanya untuk pengujian integritas spesifikasi ISO 15417.
     *
     * @return list<string>
     */
    public static function specificationPatterns(): array
    {
        return self::PATTERNS;
    }
}
