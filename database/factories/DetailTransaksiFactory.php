<?php

namespace Database\Factories;

use App\Models\DetailTransaksi;
use App\Models\PaketLayanan;
use App\Models\TransaksiLaundry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailTransaksi>
 */
class DetailTransaksiFactory extends Factory
{
    protected $model = DetailTransaksi::class;

    public function definition(): array
    {
        return [
            'transaksi_id'    => TransaksiLaundry::factory(),
            'paket_id'        => PaketLayanan::factory(),
            'nama_paket'      => null,
            'jenis_satuan'    => null,
            'harga_satuan'    => null,
            'jumlah_berat'    => 1.0,
            'subtotal'        => null,
            'catatan_pakaian' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (DetailTransaksi $detail) {
            $paket = PaketLayanan::find($detail->paket_id);

            if ($paket) {
                $detail->nama_paket   = $detail->nama_paket ?? $paket->nama_paket;
                $detail->jenis_satuan = $detail->jenis_satuan ?? $paket->jenis_satuan;
                $detail->harga_satuan = $detail->harga_satuan ?? $paket->tarif;
            } else {
                $detail->nama_paket   = $detail->nama_paket ?? 'Cuci Kering';
                $detail->jenis_satuan = $detail->jenis_satuan ?? 'kg';
                $detail->harga_satuan = $detail->harga_satuan ?? 10000;
            }

            $detail->subtotal = round((float) $detail->harga_satuan * (float) $detail->jumlah_berat, 2);
        });
    }
}
