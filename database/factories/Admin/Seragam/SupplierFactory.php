<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 'SPLR-'.fake()->unique()->numerify('######'),
            'nama_supplier' => 'CV. '.fake()->company(),
            'penanggung_jawab' => fake()->name(),
            'telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
        ];
    }
}
