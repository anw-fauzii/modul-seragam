<?php

use Sqids\Sqids;

return [
    /*
    |--------------------------------------------------------------------------
    | Sqids Alphabet & Minimum Length
    |--------------------------------------------------------------------------
    |
    | Konfigurasi global untuk trait HasSqid agar seluruh model di aplikasi
    | menghasilkan URL identifier yang seragam, acak, dan sulit ditebak.
    |
    */
    'alphabet' => env('SQIDS_ALPHABET', Sqids::DEFAULT_ALPHABET),

    'min_length' => (int) env('SQIDS_MIN_LENGTH', 8),
];

