<?php

namespace Database\Factories;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    protected $model = Pembayaran::class;

    public function definition(): array
    {
        return [
            'transaksi_id'       => TransaksiLaundry::factory(),
            'metode'             => 'tunai',
            'jumlah'             => 10000,
            'status_verifikasi'  => 'menunggu',
            'bukti_transfer'     => null,
            'tanggal_bayar'      => now(),
            'tanggal_verifikasi' => null,
            'diverifikasi_oleh'  => null,
            'catatan_kasir'      => null,
        ];
    }
}
