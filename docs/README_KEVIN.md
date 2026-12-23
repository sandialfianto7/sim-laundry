# Paket Tugas — Kevin

## Fokus tugas

Dashboard staf/pelanggan dan pembayaran termasuk verifikasi transfer.

## Isi paket

Paket ini berisi salinan berkas modul dan pendukung yang menjadi tanggung jawab **Kevin**. Struktur direktori mengikuti repository SIM Laundry.

- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/Pelanggan/DashboardController.php`
- `app/Http/Controllers/Pelanggan/PembayaranController.php`
- `app/Http/Controllers/PembayaranController.php`
- `app/Http/Controllers/VerifikasiPembayaranController.php`
- `app/Http/Requests/StorePembayaranRequest.php`
- `app/Models/Pembayaran.php`
- `app/Policies/PembayaranPolicy.php`
- `database/factories/PembayaranFactory.php`
- `database/migrations/2026_11_25_000005_create_pembayaran_table.php`
- `resources/views/dashboard.blade.php`
- `resources/views/partials/bayar-badge.blade.php`
- `resources/views/pelanggan-portal/dashboard.blade.php`
- `tests/Feature/PembayaranTest.php`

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
