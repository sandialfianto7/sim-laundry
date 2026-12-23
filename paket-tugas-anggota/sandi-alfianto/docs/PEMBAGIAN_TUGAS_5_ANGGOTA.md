# Pembagian Tugas SIM Laundry untuk 5 Anggota

Dokumen ini membagi pekerjaan berdasarkan modul pada `Pembagian Modul dan Anggota.md` dan fitur yang benar-benar ada di repository. Pembagian berarti **kepemilikan modul dan berkas**, bukan memindahkan source code ke lima aplikasi terpisah. Semua bagian tetap berada dalam satu aplikasi Laravel.

## Asumsi nama anggota

Daftar modul sumber menulis `Sandi Alfianto` pada Login dan `Sandi` pada Pelacakan Status. Dokumen ini menganggap keduanya orang yang sama. Dengan demikian anggota kelompok adalah Sandi Alfianto, Kevin, Handika, Ali, dan Akaza. Jika ternyata Sandi dan Sandi Alfianto orang berbeda, pembagian ini perlu disesuaikan karena akan menjadi enam orang.

## Pembagian utama

| Anggota | Modul utama | Tanggung jawab dan hasil kerja |
|---|---|---|
| **Sandi Alfianto** | Login, akses pengguna, pelacakan status | Login pelanggan dan staf, logout, pembatasan role, registrasi pelanggan yang saat ini aktif, pelacakan publik dengan resi dan empat digit telepon, serta otorisasi akses transaksi pelanggan. Menyelaraskan perilaku registrasi dengan keputusan kelompok dan dokumentasi. |
| **Kevin** | Dashboard, pembayaran | Ringkasan operasional staf dan dashboard pelanggan; pencatatan pembayaran tunai, unggah bukti transfer, verifikasi/tolak transfer, hitung sisa tagihan, dan status lunas. |
| **Handika** | Paket layanan, keluhan | CRUD dan aktif/nonaktif paket beserta tarif; pengajuan keluhan pelanggan, daftar/detail keluhan, tindak lanjut staf dan status keluhan. |
| **Ali** | Transaksi cucian, pesanan custom, status proses, laporan | Transaksi staf, hitung harga reguler, pembuatan resi, pesanan custom pelanggan beserta estimasi/ongkir, transisi status cucian dan riwayatnya, serta laporan dan ekspor CSV. |
| **Akaza** | Data pelanggan, nota, serah terima, chat, administrasi pendukung | CRUD pelanggan dan akun pelanggan dari panel staf; nota staf/pelanggan; pencatatan penyerahan/pengambilan; chat pelanggan dengan staf; audit log dan backup operasional. |

## Peta berkas per anggota

### Sandi Alfianto — Login dan pelacakan

- `app/Http/Controllers/LoginController.php`, `RegisterController.php`, `PublicTrackingController.php`
- `app/Http/Requests/LoginRequest.php`
- `app/Http/Middleware/EnsureRole.php`
- `app/Policies/TransaksiPolicy.php`
- `resources/views/auth/`, `resources/views/public/track.blade.php`
- `routes/web.php` hanya bagian login, logout, registrasi, dan `/lacak` (perubahan rute dikoordinasikan dengan anggota lain)
- `tests/Feature/AuthTest.php`, `PublicFlowTest.php`, dan bagian akses role yang berkaitan

### Kevin — Dashboard dan pembayaran

- `app/Http/Controllers/DashboardController.php`, `PembayaranController.php`, `VerifikasiPembayaranController.php`
- `app/Http/Controllers/Pelanggan/DashboardController.php`, `app/Http/Controllers/Pelanggan/PembayaranController.php`
- `app/Http/Requests/StorePembayaranRequest.php`, `app/Policies/PembayaranPolicy.php`
- `app/Models/Pembayaran.php`; perubahan terkait saldo pada `TransaksiLaundry.php` harus dikoordinasikan dengan Ali
- `resources/views/dashboard.blade.php`, `resources/views/pelanggan-portal/dashboard.blade.php`, partial status/bayar dan tampilan pembayaran di detail transaksi
- `tests/Feature/PembayaranTest.php`, serta pengujian dashboard terkait di `EnhancedFeaturesTest.php`

### Handika — Paket layanan dan keluhan

- `app/Http/Controllers/PaketLayananController.php`, `KeluhanController.php`
- `app/Http/Controllers/Pelanggan/KeluhanController.php`
- `app/Http/Requests/StorePaketRequest.php`, `UpdatePaketRequest.php`, `StoreKeluhanRequest.php`, `UpdateKeluhanRequest.php`
- `app/Models/PaketLayanan.php`, `Keluhan.php`, `app/Policies/KeluhanPolicy.php`
- `resources/views/paket-layanan/`, `resources/views/keluhan/`, `resources/views/pelanggan-portal/keluhan/`
- `tests/Feature/PaketLayananTest.php`, `KeluhanTest.php`

### Ali — Transaksi, pesanan custom, status, dan laporan

- `app/Http/Controllers/TransaksiController.php`, `LaporanController.php`
- `app/Http/Controllers/Pelanggan/PesananController.php`, `app/Http/Controllers/Pelanggan/TransaksiController.php`
- `app/Http/Requests/StoreTransaksiRequest.php`, `StorePesananCustomRequest.php`
- `app/Services/PricingService.php`, `CustomOrderPricingService.php`, `StatusTransaksiService.php`
- `app/Models/TransaksiLaundry.php`, `DetailTransaksi.php`, `RiwayatStatusTransaksi.php`
- `resources/views/transaksi/`, `resources/views/pelanggan-portal/pesanan/`, tampilan daftar/detail transaksi pelanggan, `resources/views/laporan/`
- `tests/Feature/TransaksiTest.php`, `StatusTransisiTest.php`, `PesananCustomTest.php`, `LaporanTest.php`

### Akaza — Pelanggan, nota, serah terima, chat, dan pendukung

- `app/Http/Controllers/PelangganController.php`, `SerahTerimaController.php`, `ChatController.php`, `AuditLogController.php`, `UserController.php`
- `app/Http/Controllers/Pelanggan/AlamatController.php`
- `app/Http/Requests/StorePelangganRequest.php`, `UpdatePelangganRequest.php`, `StoreChatRequest.php`, `StoreUserRequest.php`, `UpdateUserRequest.php`
- `app/Models/Pelanggan.php`, `SerahTerimaCucian.php`, `ChatPesanan.php`, `AuditLog.php`, `User.php`
- `resources/views/pelanggan/`, `resources/views/transaksi/nota.blade.php`, `resources/views/pelanggan-portal/transaksi/nota.blade.php`, `resources/views/layouts/print.blade.php`, `resources/views/chat/`, `resources/views/audit-log/`, `resources/views/users/`, `resources/views/pelanggan-portal/alamat.blade.php`
- `app/Services/AuditService.php`, `UploadedFileExtension.php`, `app/Console/Commands/BackupDatabaseCommand.php`, `docs/BACKUP_AND_RESTORE.md`
- `tests/Feature/PelangganCrudTest.php`, `PelangganOwnershipTest.php`, `ChatTest.php`, serta bagian serah terima dan audit pada `EnhancedFeaturesTest.php`

## Berkas lintas modul dan aturan integrasi

Beberapa berkas dipakai banyak modul. Anggota pemilik modul mengusulkan perubahan, tetapi perubahan lintas modul harus dibicarakan sebelum digabung.

| Berkas/area bersama | Aturan kerja |
|---|---|
| `routes/web.php` | Setiap pemilik modul hanya mengubah blok route miliknya. Satu orang ditunjuk sebagai integrator untuk menyelesaikan konflik route/name/middleware. |
| `database/migrations/` | Pemilik modul menulis migrasi untuk tabel/kolom yang dibutuhkan. Jangan mengedit migrasi yang sudah dipakai bersama tanpa persetujuan kelompok; tambah migrasi baru. |
| `database/factories/`, `database/seeders/` | Pemilik model terkait menjaga factory/seeder modulnya. Perubahan `DatabaseSeeder.php` dikoordinasikan. |
| `bootstrap/app.php`, `app/Providers/AppServiceProvider.php` | Middleware alias dan policy didaftarkan secara terkoordinasi, bukan diubah bersamaan. |
| `resources/views/layouts/`, `resources/css/`, `resources/js/`, `resources/views/partials/` | Perubahan global layout/theme perlu disepakati supaya tampilan lima modul konsisten. Pemilik modul boleh mengubah view spesifik modulnya. |
| `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `.env.example`, `vite.config.js` | Hanya diubah ketika ada kebutuhan dependency/config yang disepakati. Jangan membagikan `.env` aktual karena memuat rahasia lokal. |
| `README.md` | Satu editor/integrator merapikan dokumentasi utama setelah keputusan modul dan konfigurasi final diterima. |
| `tests/` | Pemilik modul menjaga feature test modulnya. Pengujian lintas modul perlu pemilik modul terkait bersama-sama. |

## Ketergantungan antaranggota

1. **Ali dan Kevin** menyepakati kontrak transaksi/pembayaran: sumber nominal tagihan, status pembayaran, dan aturan pelunasan sebelum cucian diserahkan.
2. **Ali dan Sandi** menyepakati sumber status transaksi: Ali menangani perubahan status dan riwayat; Sandi menangani tampilan/pelacakan status dan akses publik.
3. **Akaza dan Ali** menyepakati data pelanggan/transaksi untuk nota serta serah terima. Akaza menangani tampilan/operasi serah terima; Ali menjaga aturan status proses.
4. **Akaza dan Sandi** menyepakati relasi akun `users` ke `pelanggan`, kelengkapan alamat, dan alur registrasi/pembuatan akun.
5. Perubahan model/migrasi bersama harus diumumkan sebelum dikerjakan agar tidak ada dua versi schema atau relasi yang bertentangan.

## Cara kerja yang disarankan

1. Setiap anggota membuat branch sendiri dan bekerja pada daftar berkas miliknya.
2. Sebelum mengubah berkas bersama, tuliskan nama berkas, tujuan, dan anggota yang terdampak di kanal kelompok.
3. Integrasikan dengan urutan: schema/model dasar → paket/pelanggan → transaksi/status → pembayaran/keluhan → nota/dashboard/laporan → tampilan dan dokumentasi.
4. Setelah integrasi, jalankan pemeriksaan dan feature test per modul, lalu jalankan seluruh test suite pada satu lingkungan uji yang disepakati.
5. Masing-masing anggota menyiapkan penjelasan demo: tujuan modul, alur pengguna, berkas inti, aturan validasi/akses, dan contoh skenario berhasil/gagal.

## Catatan cakupan

Pembagian awal hanya menyebut sepuluh modul. Peta ini juga memasukkan fitur yang ditemukan di repository—pesanan custom, portal/alamat pelanggan, chat, audit log, dan backup—agar tanggung jawab seluruh fitur aplikasi tetap jelas. `vendor/` dan `node_modules/` adalah dependency pihak ketiga, bukan modul yang perlu dibagi untuk dikembangkan. File lokal seperti `.env` tidak dibagikan sebagai source tugas.
