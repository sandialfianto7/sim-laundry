<?php

namespace Database\Factories;

use App\Models\Keluhan;
use App\Models\TransaksiLaundry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Keluhan>
 */
class KeluhanFactory extends Factory
{
    protected $model = Keluhan::class;

    public function definition(): array
    {
        return [
            'transaksi_id'    => TransaksiLaundry::factory(),
            'isi_keluhan'     => fake()->sentence(),
            'status'          => 'diajukan',
            'tindak_lanjut'   => null,
            'ditangani_oleh'  => null,
            'tanggal_keluhan' => now(),
        ];
    }
}
