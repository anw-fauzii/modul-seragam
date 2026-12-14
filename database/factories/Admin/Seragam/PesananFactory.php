<?php

namespace Database\Factories\Admin\Seragam;

use App\Models\Admin\Seragam\Pesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    protected $model = Pesanan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 'INV-'.fake()->unique()->numerify('#########'),
            'nama_siswa' => fake()->name(),
            'nama_pemesan' => fake()->name(),
            'kelas' => fake()->randomElement(['PG 1', 'A1', 'B2', '1A', '3B', '6A']),
            'total_harga' => 100000,
            'user_id' => static fn (): int => (int) (User::query()->value('id') ?? User::query()->create([
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
            ])->getKey()),
            'status' => 'Selesai',
        ];
    }
}
