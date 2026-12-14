<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\PesananDetail;
use App\Models\Admin\Seragam\Retur;
use App\Models\Admin\Seragam\ReturDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturDetail>
 */
class ReturDetailFactory extends Factory
{
    protected $model = ReturDetail::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'retur_id' => Retur::factory(),
            'pesanan_detail_id' => PesananDetail::factory(),
            'kuantitas' => 1,
            'barang_ukuran_id' => null,
        ];
    }
}
