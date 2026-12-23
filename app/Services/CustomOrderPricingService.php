<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class CustomOrderPricingService
{
    /**
     * Hitung harga pesanan custom sepenuhnya di backend.
     * Client hanya mengirim berat per item, jumlah item, setrika, dan metode pengiriman.
     *
     * @param  array{berat_per_item: float|int|string, jumlah_item: int|string, tambahan_setrika: bool, metode_pengiriman: string, latitude: float|int|string, longitude: float|int|string}  $input
     */
    public function calculate(array $input, ?Carbon $tanggalTerima = null): array
    {
        $tanggalTerima = $tanggalTerima ?? now();

        $beratPerItem = round((float) $input['berat_per_item'], 2);
        $jumlahItem = (int) $input['jumlah_item'];
        $beratTotal = round($beratPerItem * $jumlahItem, 2);
        $metode = (string) $input['metode_pengiriman'];
        $setrika = (bool) ($input['tambahan_setrika'] ?? false);

        $tarifCuci = round((float) config('laundry.tarif_cuci_per_kg', 7000), 2);
        $tarifSetrika = round((float) config('laundry.tarif_setrika_per_kg', 4000), 2);
        $tarifOngkir = round((float) config('laundry.tarif_ongkir_per_km', 2000), 2);

        $jarakKm = 0.0;
        if ($metode === 'kurir') {
            $jarakKm = $this->distanceKm(
                (float) config('laundry.latitude_laundry', -6.2088),
                (float) config('laundry.longitude_laundry', 106.8456),
                (float) $input['latitude'],
                (float) $input['longitude']
            );

            $jarakMaks = (float) config('laundry.jarak_maks_km', 100);
            if ($jarakKm > $jarakMaks) {
                throw ValidationException::withMessages([
                    'metode_pengiriman' => "Lokasi Anda terlalu jauh untuk layanan kurir (maksimal {$jarakMaks} km).",
                ]);
            }

            $jarakKm = round(max((float) config('laundry.jarak_min_km', 1), $jarakKm), 2);
        }

        $biayaCuci = round($beratTotal * $tarifCuci, 2);
        $biayaSetrika = $setrika ? round($beratTotal * $tarifSetrika, 2) : 0.0;
        $biayaOngkir = $metode === 'kurir' ? round($jarakKm * $tarifOngkir, 2) : 0.0;
        $totalBiaya = round($biayaCuci + $biayaSetrika + $biayaOngkir, 2);

        return [
            'berat_per_item' => $beratPerItem,
            'jumlah_item' => $jumlahItem,
            'berat_total' => $beratTotal,
            'tambahan_setrika' => $setrika,
            'metode_pengiriman' => $metode,
            'jarak_km' => $jarakKm,
            'tarif_cuci_per_kg' => $tarifCuci,
            'tarif_setrika_per_kg' => $tarifSetrika,
            'tarif_ongkir_per_km' => $tarifOngkir,
            'biaya_cuci' => $biayaCuci,
            'biaya_setrika' => $biayaSetrika,
            'biaya_ongkir' => $biayaOngkir,
            'biaya_tambahan' => round($biayaSetrika + $biayaOngkir, 2),
            'subtotal_awal' => $biayaCuci,
            'total_biaya' => $totalBiaya,
            'estimasi_selesai' => $tanggalTerima->copy()->addHours(max(1, (int) config('laundry.estimasi_jam_custom', 48))),
        ];
    }

    /**
     * Jarak garis lurus antara laundry dan pelanggan (Haversine, km).
     */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = M_PI / 180;
        $dLat = ($lat2 - $lat1) * $rad;
        $dLng = ($lng2 - $lng1) * $rad;

        $a = sin($dLat / 2) ** 2
            + cos($lat1 * $rad) * cos($lat2 * $rad) * sin($dLng / 2) ** 2;

        return 6371.0088 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
