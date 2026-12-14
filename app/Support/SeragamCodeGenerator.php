<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SeragamCodeGenerator
{
    /**
     * Menghasilkan kode unik harian berdasarkan prefix dan panjang digit urut.
     */
    public static function nextForDate(
        string $table,
        string $prefix,
        int $digits = 3,
        ?CarbonInterface $date = null
    ): string {
        $dateSegment = ($date ?? now())->format('ymd');
        $fullPrefix = $prefix.$dateSegment;

        $lastId = DB::table($table)
            ->where('id', 'like', $fullPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('id');

        return self::formatFromLastId(
            is_string($lastId) ? $lastId : null,
            $fullPrefix,
            $digits
        );
    }

    /**
     * Membentuk kode berikutnya dari kode terakhir dengan prefix yang sama.
     */
    public static function formatFromLastId(?string $lastId, string $fullPrefix, int $digits = 3): string
    {
        $sequence = 1;

        if ($lastId !== null && str_starts_with($lastId, $fullPrefix)) {
            $suffix = substr($lastId, strlen($fullPrefix));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $sequence = ((int) $suffix) + 1;
            }
        }

        return $fullPrefix.str_pad((string) $sequence, $digits, '0', STR_PAD_LEFT);
    }
}
