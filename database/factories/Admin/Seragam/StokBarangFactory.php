<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\BarangUkuran;
use App\Models\Admin\Seragam\StokBarang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StokBarang>
 */
class StokBarangFactory extends Factory
{
    protected $model = StokBarang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'barang_ukuran_id' => BarangUkuran::factory(),
            'stok' => fake()->numberBetween(1, 25),
        ];
    }
}
