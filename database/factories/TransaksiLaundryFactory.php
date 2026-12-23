<?php

namespace Database\Factories;

use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiLaundry>
 */
class TransaksiLaundryFactory extends Factory
{
    protected $model = TransaksiLaundry::class;

    public function definition(): array
    {
        $terima = now();

        return [
            'pelanggan_id'     => Pelanggan::factory(),
            'user_id'          => User::factory()->kasir(),
            'tanggal_terima'   => $terima,
            'estimasi_selesai' => $terima->copy()->addHours(24),
            'status_proses'    => 'antre',
            'total_biaya'      => 0,
            'status_bayar'     => 'belum_lunas',
            'catatan'          => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (TransaksiLaundry $transaksi) {
            if (empty($transaksi->no_resi)) {
                $transaksi->no_resi = 'LDR-' . now()->format('Ymd') . '-' . str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
