<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\PesananDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PesananDetail>
 */
class PesananDetailFactory extends Factory
{
    protected $model = PesananDetail::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pesanan_id' => Pesanan::factory(),
            'barang_ukuran_id' => BarangUkuran::factory(),
            'kuantitas' => 1,
            'harga' => 100000,
            'diskon' => 0,
            'subtotal' => 100000,
        ];
    }
}
