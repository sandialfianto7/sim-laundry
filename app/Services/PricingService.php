<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class PricingService
{
    /**
     * Hitung rincian transaksi secara terpusat di backend berdasarkan config/laundry.php.
     *
     * @param  array<int, array{paket_id: int|string, jumlah_berat: float|int|string, catatan_pakaian?: ?string}>  $items
     * @param  Collection<int, \App\Models\PaketLayanan>  $pakets
     */
    public function calculate(
        array $items,
        Collection $pakets,
        float $diskon = 0,
        float $biayaTambahan = 0,
        ?Carbon $tanggalTerima = null
    ): array {
        $tanggalTerima = $tanggalTerima ?? now();
        $minKg = (float) config('laundry.min_berat_kg', 1.0);
        $modePembulatan = (string) config('laundry.pembulatan_berat_mode', 'none');
        $presisiKg = (int) config('laundry.presisi_kg', 2);
        $presisiPcs = (int) config('laundry.presisi_pcs', 0);
        $pembulatanUang = max(1, (int) config('laundry.pembulatan_uang', 1));

        $diskon = config('laundry.izinkan_diskon', true) ? max(0, round($diskon, 2)) : 0.0;
        $biayaTambahan = config('laundry.izinkan_biaya_tambahan', true) ? max(0, round($biayaTambahan, 2)) : 0.0;

        $calculatedItems = [];
        $subtotalAwal = 0.0;
        $maxEstimasiJam = 0;

        foreach ($items as $item) {
            $paket = $pakets[(int) $item['paket_id']];
            $jumlahAsli = (float) $item['jumlah_berat'];

            if ($paket->jenis_satuan === 'kg') {
                $jumlahAsli = round($jumlahAsli, $presisiKg);
                $jumlahDitagih = max($jumlahAsli, $minKg);
                $jumlahDitagih = $this->applyWeightRounding($jumlahDitagih, $modePembulatan, $presisiKg);
            } else {
                $jumlahAsli = round($jumlahAsli, $presisiPcs);
                $jumlahDitagih = max(1, (float) round($jumlahAsli, $presisiPcs));
            }

            $hargaSatuan = round((float) $paket->tarif, 2);
            $subtotal = round($jumlahDitagih * $hargaSatuan, 2);

            $subtotalAwal += $subtotal;
            $maxEstimasiJam = max($maxEstimasiJam, (int) $paket->estimasi_waktu);

            $calculatedItems[] = [
                'paket_id' => $paket->id,
                'nama_paket' => $paket->nama_paket,
                'jenis_satuan' => $paket->jenis_satuan,
                'jumlah_asli' => $jumlahAsli,
                'jumlah_berat' => $jumlahDitagih,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
                'catatan_pakaian' => $item['catatan_pakaian'] ?? null,
            ];
        }

        $subtotalAwal = round($subtotalAwal, 2);
        $diskon = min($diskon, $subtotalAwal + $biayaTambahan);
        $totalMentah = max(0, $subtotalAwal - $diskon + $biayaTambahan);
        $totalBiaya = $this->roundCurrency($totalMentah, $pembulatanUang);
        $estimasiSelesai = $tanggalTerima->copy()->addHours(max(1, $maxEstimasiJam));

        return [
            'items' => $calculatedItems,
            'subtotal_awal' => $subtotalAwal,
            'diskon' => round($diskon, 2),
            'biaya_tambahan' => round($biayaTambahan, 2),
            'total_biaya' => $totalBiaya,
            'estimasi_selesai' => $estimasiSelesai,
            'aturan' => [
                'min_berat_kg' => $minKg,
                'pembulatan_berat_mode' => $modePembulatan,
                'pembulatan_uang' => $pembulatanUang,
            ],
        ];
    }

    private function applyWeightRounding(float $berat, string $mode, int $precision): float
    {
        return match ($mode) {
            'ceil_half' => round(ceil($berat * 2) / 2, $precision),
            'ceil_int' => round(ceil($berat), $precision),
            default => round($berat, $precision),
        };
    }

    private function roundCurrency(float $amount, int $step): float
    {
        if ($step <= 1) {
            return round($amount, 2);
        }

        return (float) (ceil($amount / $step) * $step);
    }
}
