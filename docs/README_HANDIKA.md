# Paket Tugas — Handika

## Fokus tugas

Paket layanan dan keluhan pelanggan/staf.

## Isi paket

Paket ini berisi salinan berkas modul dan pendukung yang menjadi tanggung jawab **Handika**. Struktur direktori mengikuti repository SIM Laundry.

- `app/Http/Controllers/KeluhanController.php`
- `app/Http/Controllers/PaketLayananController.php`
- `app/Http/Controllers/Pelanggan/KeluhanController.php`
- `app/Http/Requests/StoreKeluhanRequest.php`
- `app/Http/Requests/StorePaketRequest.php`
- `app/Http/Requests/UpdateKeluhanRequest.php`
- `app/Http/Requests/UpdatePaketRequest.php`
- `app/Models/Keluhan.php`
- `app/Models/PaketLayanan.php`
- `app/Policies/KeluhanPolicy.php`
- `database/factories/KeluhanFactory.php`
- `database/factories/PaketLayananFactory.php`
- `database/migrations/2026_11_25_000002_create_paket_layanan_table.php`
- `database/migrations/2026_11_25_000006_create_keluhan_table.php`
- `tests/Feature/KeluhanTest.php`
- `tests/Feature/PaketLayananTest.php`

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
