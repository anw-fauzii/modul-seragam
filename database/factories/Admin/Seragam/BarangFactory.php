<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Barang;
use App\Models\Admin\Seragam\Kategori;
use App\Models\Admin\Seragam\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    protected $model = Barang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = fake()->randomElement(Barang::UNITS);

        return [
            'id' => $unit.'-'.fake()->unique()->numerify('########'),
            'kategori_id' => Kategori::factory(),
            'supplier_id' => Supplier::factory(),
            'nama_barang' => 'Seragam '.fake()->words(2, true),
            'unit' => $unit,
            'foto' => null,
        ];
    }
}
