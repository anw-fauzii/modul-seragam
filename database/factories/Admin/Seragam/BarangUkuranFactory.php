<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\BarangUkuran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarangUkuran>
 */
class BarangUkuranFactory extends Factory
{
    protected $model = BarangUkuran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hargaDasar = fake()->numberBetween(20000, 150000);

        return [
            'id' => 'PG'.fake()->unique()->numerify('#########'),
            'barang_id' => Barang::factory(),
            'ukuran' => fake()->randomElement(['S', 'M', 'L', 'XL', '2XL']),
            'harga_dasar' => $hargaDasar,
            'harga_jual' => $hargaDasar + 25000,
            'stok' => fake()->numberBetween(0, 50),
            'diskon' => 0,
        ];
    }
}
