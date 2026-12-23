<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan Harga & Perhitungan Transaksi Laundry
    |--------------------------------------------------------------------------
    | Semua nilai bawaan aman dan dapat diubah melalui file .env tanpa
    | mengubah kode sumber. Perhitungan final selalu dijalankan di backend.
    */

    // Berat minimum (kg) untuk layanan bersatuan 'kg'. Default: 1.0 kg.
    'min_berat_kg' => (float) env('LAUNDRY_MIN_BERAT_KG', 1.0),

    // Mode pembulatan berat (kg):
    // - 'none'      : tidak dibulatkan di luar presisi desimal
    // - 'ceil_half' : dibulatkan ke atas ke kelipatan 0.5 kg (mis. 2.2 -> 2.5)
    // - 'ceil_int'  : dibulatkan ke atas ke bilangan bulat (mis. 2.2 -> 3.0)
    'pembulatan_berat_mode' => env('LAUNDRY_PEMBULATAN_BERAT', 'none'),

    // Presisi angka desimal untuk kg dan pcs.
    'presisi_kg' => (int) env('LAUNDRY_PRESISI_KG', 2),
    'presisi_pcs' => (int) env('LAUNDRY_PRESISI_PCS', 0),

    // Pembulatan nilai uang total (Rupiah): 1 (tanpa pembulatan), 100, 500, 1000.
    'pembulatan_uang' => (int) env('LAUNDRY_PEMBULATAN_UANG', 1),

    // Dukungan diskon dan biaya tambahan pada transaksi.
    'izinkan_diskon' => (bool) env('LAUNDRY_IZINKAN_DISKON', true),
    'izinkan_biaya_tambahan' => (bool) env('LAUNDRY_IZINKAN_BIAYA_TAMBAHAN', true),

    // Ambang jam pengingat cucian "Siap Diambil" dianggap sudah menunggu lama.
    'ambang_pengingat_jam' => (int) env('LAUNDRY_AMBANG_PENGINGAT_JAM', 24),

    // Tarif pesanan custom (per kg / per km) dan titik laundry untuk jarak kurir.
    'tarif_cuci_per_kg' => (float) env('LAUNDRY_TARIF_CUCI_PER_KG', 7000),
    'tarif_setrika_per_kg' => (float) env('LAUNDRY_TARIF_SETRIKA_PER_KG', 4000),
    'tarif_ongkir_per_km' => (float) env('LAUNDRY_TARIF_ONGKIR_PER_KM', 2000),
    'latitude_laundry' => (float) env('LAUNDRY_LATITUDE', -6.2088),
    'longitude_laundry' => (float) env('LAUNDRY_LONGITUDE', 106.8456),
    'jarak_min_km' => (float) env('LAUNDRY_JARAK_MIN_KM', 1),
    'jarak_maks_km' => (float) env('LAUNDRY_JARAK_MAKS_KM', 100),
    'estimasi_jam_custom' => (int) env('LAUNDRY_ESTIMASI_JAM_CUSTOM', 48),
    'berat_per_item_maks' => (float) env('LAUNDRY_BERAT_PER_ITEM_MAKS_KG', 25),
    'jumlah_item_maks' => (int) env('LAUNDRY_JUMLAH_ITEM_MAKS', 50),

    // Direktori penyimpanan backup lokal (non-publik).
    'backup_path' => storage_path('app/private/backups'),
];
