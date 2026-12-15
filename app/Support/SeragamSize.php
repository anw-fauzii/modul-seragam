<?php

namespace App\Support;

use App\Models\Admin\Seragam\BarangUkuran;
use Illuminate\Support\Collection;

class SeragamSize
{
    /** @var array<string, int> */
    private const LETTER_RANKS = [
        'xxs' => 10,
        'xs' => 20,
        's' => 30,
        'm' => 40,
        'l' => 50,
        'xl' => 60,
        'xxl' => 70,
        '2xl' => 70,
        '3xl' => 80,
        '4xl' => 90,
        '5xl' => 100,
    ];

    /** @var array<string, int> */
    private const DESCRIPTIVE_RANKS = [
        'kecil' => 10,
        'pendek' => 20,
        'sedang' => 30,
        'panjang' => 40,
        'besar' => 50,
        'allsize' => 60,
        'all size' => 60,
        'dewasa' => 70,
        'jumbo' => 80,
    ];

    /**
     * Menghitung ringkasan rentang harga bersih, margin, total stok, dan nilai aset varian barang.
     *
     * @param  Collection<int|string, BarangUkuran>  $ukurans
     * @return array{price_range: string, margin_range: string, total_stok: int, nilai_aset: int}|null
     */
    public static function priceAndMarginSummary(Collection $ukurans): ?array
    {
        if ($ukurans->isEmpty()) {
            return null;
        }

        $netPrices = $ukurans
            ->map(static fn (BarangUkuran $u): int => $u->hargaSetelahDiskon())
            ->filter(static fn (int $v): bool => $v >= 0);

        $margins = $ukurans->map(static fn (BarangUkuran $u): int => $u->hargaSetelahDiskon() - (int) $u->harga_dasar);

        $minPrice = (int) ($netPrices->min() ?? 0);
        $maxPrice = (int) ($netPrices->max() ?? 0);
        $minMargin = (int) ($margins->min() ?? 0);
        $maxMargin = (int) ($margins->max() ?? 0);

        $totalStok = 0;
        $nilaiAset = 0;
        foreach ($ukurans as $u) {
            $qty = (int) ($u->stok ?? 0);
            $totalStok += $qty;
            $nilaiAset += $qty * (int) $u->harga_dasar;
        }

        return [
            'price_range' => $minPrice === $maxPrice
                ? SeragamHtml::rupiah($minPrice)
                : SeragamHtml::rupiah($minPrice).' – '.SeragamHtml::rupiah($maxPrice),
            'margin_range' => $minMargin === $maxMargin
                ? SeragamHtml::rupiah($minMargin)
                : SeragamHtml::rupiah($minMargin).' – '.SeragamHtml::rupiah($maxMargin),
            'total_stok' => $totalStok,
            'nilai_aset' => $nilaiAset,
        ];
    }

    /**
     * Mengurutkan koleksi model BarangUkuran secara natural (angka, XS-5XL, Dewasa, dll.).
     *
     * @template TCollection of Collection<int|string, BarangUkuran>
     *
     * @param  TCollection  $ukurans
     * @return TCollection
     */
    public static function sortCollection(Collection $ukurans): Collection
    {
        return $ukurans->sort(static fn (BarangUkuran $a, BarangUkuran $b): int => self::compare((string) $a->ukuran, (string) $b->ukuran))->values();
    }

    /**
     * Mengurutkan daftar BarangUkuran berdasarkan unit, nama barang, dan urutan ukuran natural.
     *
     * @template TCollection of Collection<int|string, BarangUkuran>
     *
     * @param  TCollection  $ukurans
     * @return TCollection
     */
    public static function sortSkuList(Collection $ukurans): Collection
    {
        return $ukurans->sort(static function (BarangUkuran $a, BarangUkuran $b): int {
            $cmpBarang = strcmp(
                ($a->barang?->unit ?? '').'|'.($a->barang?->nama_barang ?? $a->barang_id),
                ($b->barang?->unit ?? '').'|'.($b->barang?->nama_barang ?? $b->barang_id)
            );

            return $cmpBarang !== 0
                ? $cmpBarang
                : self::compare((string) $a->ukuran, (string) $b->ukuran);
        })->values();
    }

    public static function compare(string $a, string $b): int
    {
        $ka = self::sortTuple($a);
        $kb = self::sortTuple($b);

        if ($ka[0] !== $kb[0]) {
            return $ka[0] <=> $kb[0];
        }
        if ($ka[1] !== $kb[1]) {
            return $ka[1] <=> $kb[1];
        }
        if ($ka[2] !== $kb[2]) {
            return $ka[2] <=> $kb[2];
        }

        return strnatcasecmp((string) $ka[3], (string) $kb[3]);
    }

    /**
     * @return array{0: int, 1: int, 2: float|int, 3: string}
     */
    private static function sortTuple(string $size): array
    {
        $trimmed = trim($size);
        $lower = strtolower($trimmed);

        if (preg_match('/^\d+(?:\.\d+)?$/', $trimmed) === 1) {
            return [0, 0, (float) $trimmed, $lower];
        }

        if (preg_match('/^(XXS|XS|S|M|L|XL|XXL|2XL|3XL|4XL|5XL)(?:\s+(.+))?$/i', $trimmed, $matches) === 1) {
            $token = strtolower($matches[1]);
            $suffix = trim(strtolower($matches[2] ?? ''));
            $suffixGroup = $suffix === '' ? 0 : 1;

            return [1, $suffixGroup, self::LETTER_RANKS[$token] ?? 999, $suffix];
        }

        if (isset(self::DESCRIPTIVE_RANKS[$lower])) {
            return [2, 0, self::DESCRIPTIVE_RANKS[$lower], $lower];
        }

        return [3, 0, 0, $lower];
    }
}
