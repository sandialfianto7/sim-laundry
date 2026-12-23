<?php

namespace Database\Factories;

use App\Models\PaketLayanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaketLayanan>
 */
class PaketLayananFactory extends Factory
{
    protected $model = PaketLayanan::class;

    public function definition(): array
    {
        return [
            'nama_paket'     => ucfirst(fake()->unique()->words(2, true)) . ' ' . fake()->unique()->numberBetween(1, 9999),
            'jenis_satuan'   => fake()->randomElement(['kg', 'pcs']),
            'tarif'          => fake()->numberBetween(5000, 50000),
            'estimasi_waktu' => fake()->numberBetween(6, 72),
            'is_aktif'       => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_aktif' => false]);
    }
}
