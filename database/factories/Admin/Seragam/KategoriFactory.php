<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kategori>
 */
class KategoriFactory extends Factory
{
    protected $model = Kategori::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 'KTG-'.fake()->unique()->numerify('######'),
            'nama_kategori' => fake()->unique()->word(),
        ];
    }
}
