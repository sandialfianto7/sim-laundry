# Paket Tugas — Akaza

## Fokus tugas

Data pelanggan, nota, serah terima, chat, audit, manajemen pengguna, dan backup.

## Isi paket

Paket ini berisi salinan berkas modul dan pendukung yang menjadi tanggung jawab **Akaza**. Struktur direktori mengikuti repository SIM Laundry.

- `app/Console/Commands/BackupDatabaseCommand.php`
- `app/Http/Controllers/AuditLogController.php`
- `app/Http/Controllers/ChatController.php`
- `app/Http/Controllers/Pelanggan/AlamatController.php`
- `app/Http/Controllers/PelangganController.php`
- `app/Http/Controllers/SerahTerimaController.php`
- `app/Http/Controllers/UserController.php`
- `app/Http/Middleware/EnsureAddressCompleted.php`
- `app/Http/Requests/StoreChatRequest.php`
- `app/Http/Requests/StorePelangganRequest.php`
- `app/Http/Requests/StoreUserRequest.php`
- `app/Http/Requests/UpdatePelangganRequest.php`
- `app/Http/Requests/UpdateUserRequest.php`
- `app/Models/AuditLog.php`
- `app/Models/ChatPesanan.php`
- `app/Models/Pelanggan.php`
- `app/Models/SerahTerimaCucian.php`
- `app/Services/AuditService.php`
- `database/factories/PelangganFactory.php`
- `database/migrations/2026_11_25_000001_create_pelanggan_table.php`
- `database/migrations/2026_11_25_000008_create_audit_logs_table.php`
- `database/migrations/2026_11_25_000010_create_serah_terima_cucian_table.php`
- `database/migrations/2026_11_25_000011_add_lat_lng_to_pelanggan_table.php`
- `database/migrations/2026_11_26_000012_create_chat_pesanan_table.php`
- `docs/BACKUP_AND_RESTORE.md`
- `resources/views/pelanggan-portal/alamat.blade.php`
- `resources/views/pelanggan-portal/transaksi/nota.blade.php`
- `resources/views/transaksi/nota.blade.php`
- `tests/Feature/ChatTest.php`
- `tests/Feature/EnhancedFeaturesTest.php`
- `tests/Feature/MapsScriptTest.php`
- `tests/Feature/PelangganCrudTest.php`
- `tests/Feature/PelangganOwnershipTest.php`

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
