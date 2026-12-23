# Paket Tugas — Ali

## Fokus tugas

Transaksi reguler/custom, perhitungan harga, status cucian, dan laporan.

## Isi paket

Paket ini berisi salinan berkas modul dan pendukung yang menjadi tanggung jawab **Ali**. Struktur direktori mengikuti repository SIM Laundry.

- `app/Http/Controllers/LaporanController.php`
- `app/Http/Controllers/Pelanggan/PesananController.php`
- `app/Http/Controllers/Pelanggan/TransaksiController.php`
- `app/Http/Controllers/TransaksiController.php`
- `app/Http/Requests/StorePesananCustomRequest.php`
- `app/Http/Requests/StoreTransaksiRequest.php`
- `app/Models/DetailTransaksi.php`
- `app/Models/RiwayatStatusTransaksi.php`
- `app/Models/TransaksiLaundry.php`
- `app/Services/CustomOrderPricingService.php`
- `app/Services/PricingService.php`
- `app/Services/StatusTransaksiService.php`
- `config/laundry.php`
- `database/factories/DetailTransaksiFactory.php`
- `database/factories/TransaksiLaundryFactory.php`
- `database/migrations/2026_11_25_000003_create_transaksi_laundry_table.php`
- `database/migrations/2026_11_25_000004_create_detail_transaksi_table.php`
- `database/migrations/2026_11_25_000009_add_pricing_fields_to_transaksi_and_details.php`
- `database/migrations/2026_11_27_000001_alter_status_proses_add_diantar.php`
- `database/migrations/2026_11_27_000002_add_custom_order_fields_to_transaksi_laundry.php`
- `database/migrations/2026_11_27_000003_create_riwayat_status_transaksi_table.php`
- `resources/views/pelanggan-portal/transaksi/index.blade.php`
- `resources/views/pelanggan-portal/transaksi/show.blade.php`
- `resources/views/transaksi/create.blade.php`
- `resources/views/transaksi/index.blade.php`
- `resources/views/transaksi/show.blade.php`
- `tests/Feature/LaporanTest.php`
- `tests/Feature/PesananCustomTest.php`
- `tests/Feature/StatusTransisiTest.php`
- `tests/Feature/TransaksiTest.php`

## Cara menggunakan

1. Ekstrak ZIP ke folder sementara.
2. Salin isi folder ZIP ke root repository utama dengan mempertahankan struktur direktorinya.
3. Jangan menimpa perubahan anggota lain pada berkas bersama seperti `routes/web.php`, `bootstrap/app.php`, migration, layout, atau konfigurasi. Paket Sandi berisi fondasi integrasi dan beberapa berkas bersama; gabungkan perubahan dengan hati-hati.
4. ZIP ini adalah **paket modul**, bukan aplikasi mandiri. `vendor/`, `node_modules/`, `.env`, database, dan data runtime tidak disertakan. Jalankan aplikasi dari repository utama setelah modul digabung.
5. Sebelum integrasi, periksa validasi, otorisasi, migration, tampilan, dan feature test modul.

## Batas tanggung jawab

Kerjakan modul yang tercantum di atas. Perubahan pada kontrak data lintas modul (akun/pelanggan, transaksi/status, pembayaran, route, policy, atau migration) perlu disepakati dengan pemilik modul terkait. Seluruh modul tetap menjadi satu sistem Laravel bersama.

## Catatan keamanan

Jangan memasukkan `.env`, password, bukti pembayaran, backup database, atau data pelanggan nyata ke ZIP atau repository tugas.


## Catatan untuk GitHub

- Paket ini adalah bagian dari satu aplikasi Laravel. Untuk pengembangan kelompok, gunakan satu repository utama dan gabungkan modul berdasarkan path; jangan membuat lima repository aplikasi terpisah dari paket parsial ini.
- `.env.example` adalah template konfigurasi. Salin menjadi `.env` hanya di mesin lokal dan isi kredensial lokal di sana.
- `.gitignore` mengabaikan `.env`, dependency, cache, build, dan file lokal umum. Tetap periksa daftar file sebelum commit.
- Jangan pernah commit `.env`, password asli, API key aktif, dump SQL, bukti pembayaran, atau data pelanggan.
- Unggah source repository utama ke GitHub. ZIP hasil pembagian dapat dibagikan terpisah atau diterbitkan sebagai GitHub Release bila diperlukan.
