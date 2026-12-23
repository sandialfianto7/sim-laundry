<?php

namespace Database\Factories;

use App\Models\Pelanggan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pelanggan>
 */
class PelangganFactory extends Factory
{
    protected $model = Pelanggan::class;

    public function definition(): array
    {
        return [
            'user_id'    => null,
            'nama'       => fake()->name(),
            'no_telepon' => fake()->numerify('08##########'),
            'alamat'     => fake()->address(),
            'latitude'   => -6.2087634,
            'longitude'  => 106.8455990,
        ];
    }
}
