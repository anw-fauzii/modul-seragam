<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Pesanan;
use App\Models\Admin\Seragam\Retur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Retur>
 */
class ReturFactory extends Factory
{
    protected $model = Retur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 'RTR-'.fake()->unique()->numerify('#########'),
            'pesanan_id' => Pesanan::factory(),
        ];
    }
}
