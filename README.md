# Paket Tugas — Sandi Alfianto

## Fokus tugas

Login, akses pengguna, pelacakan status, dan fondasi integrasi.

## Isi paket

Paket ini berisi salinan berkas modul dan pendukung yang menjadi tanggung jawab **Sandi Alfianto**. Struktur direktori mengikuti repository SIM Laundry.

- `.editorconfig`
- `.gitattributes`
- `.gitignore`
- `.npmrc`
- `app/Http/Controllers/Controller.php`
- `app/Http/Controllers/LoginController.php`
- `app/Http/Controllers/PublicTrackingController.php`
- `app/Http/Controllers/RegisterController.php`
- `app/Http/Middleware/EnsureRole.php`
- `app/Http/Requests/LoginRequest.php`
- `app/Models/User.php`
- `app/Policies/TransaksiPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/UploadedFileExtension.php`
- `artisan`
- `composer.json`
- `composer.lock`
- `config/app.php`
- `config/auth.php`
- `config/cache.php`
- `config/database.php`
- `config/filesystems.php`
- `config/logging.php`
- `config/mail.php`
- `config/queue.php`
- `config/services.php`
- `config/session.php`
- `database/factories/UserFactory.php`
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/0001_01_01_000001_create_cache_table.php`
- `database/migrations/0001_01_01_000002_create_jobs_table.php`
- `database/migrations/2026_11_25_000007_add_is_aktif_to_users_table.php`
- `docs/PEMBAGIAN_TUGAS_5_ANGGOTA.md`
- `package-lock.json`
- `package.json`
- `phpunit.xml`
- `resources/views/partials/auth-modal.blade.php`
- `resources/views/partials/error-summary.blade.php`
- `resources/views/partials/mode-toggle.blade.php`
- `resources/views/partials/status-badge.blade.php`
- `resources/views/partials/theme-init.blade.php`
- `resources/views/public/track.blade.php`
- `resources/views/welcome.blade.php`
- `storage/app/.gitignore`
- `storage/app/private/.gitignore`
- `storage/app/public/.gitignore`
- `tests/Feature/AuthTest.php`
- `tests/Feature/DisplayModeTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/PublicFlowTest.php`
- `tests/Feature/RoleAccessTest.php`
- `tests/TestCase.php`
- `tests/Unit/ExampleTest.php`
- `vite.config.js`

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
