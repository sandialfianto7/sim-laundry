# Sistem Informasi Manajemen Laundry (SIM Laundry)

Aplikasi web **Sistem Informasi Manajemen Laundry** berbasis **Laravel 13**, **MySQL 8.4**, **Blade**, **Bootstrap 5**, dan **Vite** untuk memusatkan operasional usaha laundry mulai dari pencatatan pelanggan, transaksi cucian, cetak nota thermal, pelacakan status cucian, pembayaran tunai & konfirmasi transfer manual, penanganan keluhan, hingga laporan operasional.

---

## 1. Ringkasan Kebutuhan, Alur Pengguna, Modul, dan Entitas Data

### A. Peran Pengguna & Hak Akses
1. **Admin (`admin`)**:
   - Mengakses dashboard operasional.
   - Mengelola paket layanan dan tarif (tambah, ubah, aktifkan/nonaktifkan).
   - Mengelola data pelanggan dan akun pengguna/peran (`admin`, `kasir`, `pelanggan`).
   - Mengakses transaksi, pembayaran, dan keluhan operasional.
   - Melihat laporan operasional berdasarkan rentang tanggal.
2. **Kasir (`kasir`)**:
   - Mengakses dashboard operasional.
   - Mengelola data pelanggan (termasuk membuatkan akun login pelanggan).
   - Membuat transaksi cucian baru, menerbitkan nomor resi unik, dan mencetak nota thermal.
   - Memperbarui status proses cucian (`antre → cuci → setrika → siap_diambil → selesai`).
   - Mencatat pembayaran tunai dan memverifikasi (terima/tolak) konfirmasi transfer manual.
   - Menangani keluhan pelanggan dan mencatat tindak lanjut.
3. **Pelanggan (`pelanggan`)**:
   - Melihat nota dan riwayat transaksi miliknya.
   - Melacak status cucian miliknya berdasarkan nomor resi atau daftar pesanan.
   - Mengirim konfirmasi transfer manual beserta unggahan bukti pembayaran.
   - Mengajukan keluhan atas transaksi miliknya serta memantau status dan tindak lanjut keluhan.

### B. Modul Aplikasi
1. **Autentikasi (`LoginController`)**: Login dengan pembatasan percobaan (*rate limiting*), regenerasi session, pengalihan sesuai peran, dan logout. Tidak ada registrasi publik.
2. **Dashboard Operasional (`DashboardController`)**: Ringkasan cucian dalam proses, siap diambil, pesanan baru hari ini, penerimaan terverifikasi hari ini, serta daftar transaksi terbaru.
3. **Paket Layanan (`PaketLayananController`)**: CRUD paket layanan (`kg`/`pcs`, tarif, estimasi jam) dengan nonaktif/aktifkan (tanpa hapus permanen jika sudah dipakai).
4. **Data Pelanggan (`PelangganController`)**: Tambah, lihat, ubah, cari pelanggan, serta pembuatan/penautan akun login pelanggan.
5. **Manajemen Pengguna (`UserController`)**: Khusus Admin untuk mengelola akun dan peran (`admin`, `kasir`, `pelanggan`).
6. **Transaksi Cucian & Nota (`TransaksiController`)**: Pilih pelanggan & satu atau lebih paket aktif, hitung subtotal/total/estimasi selesai otomatis, terbitkan nomor resi unik secara atomik, perbarui status cucian berurutan, dan cetak nota thermal (`@media print`).
7. **Pembayaran (`PembayaranController`)**: Pencatatan pembayaran tunai oleh Admin/Kasir dan verifikasi (terima/tolak + alasan) konfirmasi transfer manual. Mendukung pembayaran sebagian hingga lunas.
8. **Keluhan (`KeluhanController`)**: Penanganan keluhan oleh Admin/Kasir (status `diproses`/`selesai` dengan tindak lanjut wajib saat `selesai`).
9. **Laporan Operasional (`LaporanController`)**: Filter rentang tanggal, jumlah transaksi, total berat/jumlah per satuan (`kg` dan `pcs`), nilai pesanan, serta penerimaan aktual terverifikasi.
10. **Portal Pelanggan (`Pelanggan\PelacakanController`, `Pelanggan\TransaksiController`, `Pelanggan\PembayaranController`, `Pelanggan\KeluhanController`)**: Pelacakan resi, riwayat & nota, unggah bukti transfer, serta pengajuan & pemantauan keluhan milik sendiri (dilindungi `Policy`).

### C. Entitas Data Utama (7 Tabel)
1. `users`: Akun login dan peran (`admin`, `kasir`, `pelanggan`).
2. `pelanggan`: Data master pelanggan (`nama`, `no_telepon`, `alamat`, `user_id` opsional).
3. `paket_layanan`: Master paket cucian (`nama_paket`, `jenis_satuan`, `tarif`, `estimasi_waktu`, `is_aktif`).
4. `transaksi_laundry`: Header transaksi (`no_resi`, `pelanggan_id`, `user_id`, `tanggal_terima`, `estimasi_selesai`, `status_proses`, `total_biaya`, `status_bayar`, `catatan`).
5. `detail_transaksi`: Rincian item transaksi beserta snapshot `nama_paket`, `jenis_satuan`, `harga_satuan`, `jumlah_berat`, `subtotal`, `catatan_pakaian`.
6. `pembayaran`: Catatan pembayaran tunai dan konfirmasi transfer (`metode`, `jumlah`, `bukti_transfer`, `status_verifikasi`, `catatan_kasir`, `tanggal_bayar`, `diverifikasi_oleh`, `tanggal_verifikasi`).
7. `keluhan`: Pengaduan pelanggan (`transaksi_id`, `isi_keluhan`, `status`, `tindak_lanjut`, `ditangani_oleh`, `tanggal_keluhan`).

---

## 2. Daftar Perbedaan / Ambiguitas Antar Dokumen & Keputusan Implementasi

| No | Perbedaan / Ambiguitas pada Dokumen | Keputusan Implementasi |
| :--- | :--- | :--- |
| 1 | **Peran Pengguna**: SRS & dokumen database memakai satu peran `admin_kasir`, namun SRS & tabel hak akses membedakan tugas Admin (paket layanan, laporan) dan Kasir (transaksi). | Menggunakan **3 peran eksplisit**: `admin`, `kasir`, dan `pelanggan` pada `users.role`. Admin dapat mengelola paket layanan, laporan, pengguna, serta seluruh operasional; Kasir mengelola pelanggan, transaksi, pembayaran, dan keluhan; Pelanggan hanya mengakses data miliknya. |
| 2 | **Snapshot Paket pada Nota**: Dokumen database hanya menyalin `harga_satuan` di `detail_transaksi`, belum menyalin nama paket dan satuan. | Menambahkan kolom `nama_paket` dan `jenis_satuan` pada `detail_transaksi` agar perubahan nama, satuan, maupun tarif paket di masa depan tidak mengubah nota transaksi lama. |
| 3 | **Pelunasan & Pembayaran Sebagian**: Dokumen diagram/database langsung mengubah `status_bayar = lunas` saat satu pembayaran terverifikasi. | Menghitung `total_terbayar = SUM(pembayaran.jumlah WHERE status_verifikasi = 'terverifikasi')`. Status `lunas` hanya diberikan jika `total_terbayar >= total_biaya`. Pembayaran baru (tunai/transfer) dan verifikasi dibatasi agar tidak melebihi `sisa_tagihan`. |
| 4 | **Rumus Laporan (Nilai Transaksi vs Penerimaan Aktual)**: Dokumen desain menghitung omzet dari `transaksi_laundry.total_biaya` berdasarkan `tanggal_terima`. | Memisahkan **Nilai Pesanan** (`SUM(total_biaya)` berdasarkan `tanggal_terima`) dari **Penerimaan Aktual / Omzet Terverifikasi** (`SUM(pembayaran.jumlah)` dengan `status_verifikasi = 'terverifikasi'` berdasarkan `tanggal_bayar`). Total kuantitas juga dipisahkan antara `kg` dan `pcs`. |
| 5 | **Kolom `pelanggan_id` pada `keluhan`**: Class diagram mencantumkan `pelanggan_id`, sedangkan dokumen basis data menghapusnya. | Mengikuti dokumen basis data: `keluhan` terhubung ke `transaksi_laundry`, dan kepemilikan pelanggan diturunkan melalui relasi `keluhan->transaksi->pelanggan`. |
| 6 | **Pembuatan Akun Pelanggan**: Tidak dirinci di SRS dan tidak ada registrasi publik. | Tidak menyediakan registrasi publik (`/register`). Admin/Kasir dapat membuatkan atau menautkan akun pelanggan saat menambah/mengubah data pelanggan, atau melalui menu Pengguna oleh Admin. |
| 7 | **Format Nomor Resi & Estimasi Selesai**: Belum ditetapkan di SRS. | Format nomor resi otomatis: `LDR-YYYYMMDD-XXXX` (unik di basis data). `estimasi_selesai` dihitung dari `tanggal_terima + max(estimasi_waktu)` paket yang dipilih dalam transaksi. |
| 8 | **Riwayat Transaksi Pelanggan**: SRS menyebut riwayat transaksi yang telah selesai dan akses nota transaksi. | Halaman Riwayat Pelanggan menampilkan seluruh transaksi milik pelanggan dengan filter status (`Semua`, `Dalam Proses`, `Selesai`) agar nota, pelacakan, dan pembayaran tetap mudah diakses. |

---

## 3. Rumus Perhitungan Laporan & Pembayaran

- **Subtotal Detail**: `ROUND(jumlah_berat * harga_satuan, 2)`
- **Total Biaya Transaksi**: `SUM(detail_transaksi.subtotal)`
- **Total Terbayar**: `SUM(pembayaran.jumlah)` di mana `status_verifikasi = 'terverifikasi'`
- **Sisa Tagihan**: `MAX(0, total_biaya - total_terbayar)`
- **Status Bayar**: `lunas` jika `total_terbayar >= total_biaya`, selain itu `belum_lunas`
- **Laporan — Jumlah Transaksi**: Banyaknya `transaksi_laundry` dengan `tanggal_terima` pada rentang `[tanggal_awal, tanggal_akhir]`
- **Laporan — Total Berat (`kg`) & Jumlah (`pcs`)**: `SUM(detail_transaksi.jumlah_berat)` dikelompokkan per `jenis_satuan` untuk transaksi pada rentang `tanggal_terima`
- **Laporan — Nilai Pesanan**: `SUM(transaksi_laundry.total_biaya)` pada rentang `tanggal_terima`
- **Laporan — Penerimaan Aktual (Omzet Terverifikasi)**: `SUM(pembayaran.jumlah)` di mana `status_verifikasi = 'terverifikasi'` dan `tanggal_bayar` pada rentang `[tanggal_awal, tanggal_akhir]`

---

## 4. Persiapan dan Cara Menjalankan Aplikasi

### Prasyarat Lingkungan
- PHP >= 8.4.1 (terverifikasi pada PHP 8.4.28 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`)
- Composer >= 2.x
- MySQL Server >= 8.0.16 (terverifikasi pada MySQL 8.4.9)
- Node.js LTS & npm

### Langkah Setup
1. Masuk ke direktori proyek:
   ```powershell
   cd C:\Users\XOLTX\Documents\sim-laundry
   ```
2. Isi kredensial database dari panel hosting. Gunakan user aplikasi dengan hak minimal pada `sim_laundry`, bukan `root`. Jangan simpan kata sandi di README atau source:
   ```env
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=<host-dari-panel-hosting>
   DB_PORT=3306
   DB_DATABASE=sim_laundry
   DB_USERNAME=<user-aplikasi>
   DB_PASSWORD=<sandi-dari-panel-hosting>
   ```
3. Pasang dependensi (jika belum):
   ```powershell
   composer install
   npm install
   npm run build
   ```
4. Jalankan migrasi dan seeder awal pengembangan:
   ```powershell
   php artisan migrate --seed
   ```
5. Jalankan server pengembangan:
   ```powershell
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

### Akun Awal Pengembangan (Seeder)
*Catatan: Hanya untuk lingkungan pengembangan lokal (`DevelopmentSeeder`).*

Kredensial demo tidak lagi disimpan di repositori. Nilainya ada di `.env` lokal
(`SEED_ADMIN_PASSWORD`, `SEED_KASIR_PASSWORD`, `SEED_PELANGGAN_PASSWORD`) dan di
`Panduan.docx` yang disimpan di luar repositori website. Isi ketiga variabel itu
sebelum menjalankan `php artisan migrate --seed`, lalu ganti password setelah
login pertama bila sistem dipakai bersama.

---

## 5. Konfigurasi Aturan Harga (`config/laundry.php`)

Seluruh perhitungan transaksi dipusatkan di `App\Services\PricingService` dan dapat dikonfigurasi melalui `.env`:

| Variabel `.env` | Nilai Bawaan | Keterangan |
| :--- | :--- | :--- |
| `LAUNDRY_MIN_BERAT_KG` | `1.0` | Berat minimum per layanan kiloan (`kg`). Jika berat aktual `< 1.0`, tagihan dihitung `1.0 kg` dan berat asli tetap disimpan di `detail_transaksi.jumlah_asli`. |
| `LAUNDRY_PEMBULATAN_BERAT` | `none` | Mode pembulatan berat kiloan: `none`, `ceil_half` (kelipatan `0.5` ke atas), atau `ceil_int` (bilangan bulat ke atas). |
| `LAUNDRY_PRESISI_KG` / `LAUNDRY_PRESISI_PCS` | `2` / `0` | Presisi angka desimal untuk satuan `kg` dan `pcs`. |
| `LAUNDRY_PEMBULATAN_UANG` | `1` | Pembulatan total tagihan (mis. `1`, `100`, `500`, `1000`). |
| `LAUNDRY_AMBANG_PENGINGAT_JAM` | `24` | Ambang jam cucian berstatus `siap_diambil` ditandai menunggu lama pada panel pengingat. |

### Pesanan custom pelanggan

Pelanggan dapat membuat pesanan sendiri di **Pesanan Saya → Buat Pesanan**. Harga dihitung di backend dengan rumus:

- `biaya cuci = berat per item × jumlah item × tarif cuci/kg`
- `biaya setrika = total berat × tarif setrika/kg` (jika dipilih)
- `ongkir = jarak laundry–pelanggan × tarif ongkir/km` (jika kurir, minimal `jarak_min_km`)

| Variabel `.env` | Nilai Bawaan | Keterangan |
| :--- | :--- | :--- |
| `LAUNDRY_TARIF_CUCI_PER_KG` | `7000` | Tarif cuci per kg. |
| `LAUNDRY_TARIF_SETRIKA_PER_KG` | `4000` | Tarif tambahan setrika per kg. |
| `LAUNDRY_TARIF_ONGKIR_PER_KM` | `2000` | Tarif kurir per km (pulang-pergi). |
| `LAUNDRY_LATITUDE` / `LAUNDRY_LONGITUDE` | `-6.2088` / `106.8456` | Titik lokasi laundry untuk perhitungan jarak. |
| `LAUNDRY_JARAK_MIN_KM` / `LAUNDRY_JARAK_MAKS_KM` | `1` / `100` | Minimum tagihan jarak dan batas layanan kurir. |
| `LAUNDRY_ESTIMASI_JAM_CUSTOM` | `48` | Estimasi selesai pesanan custom. |

Status pesanan tersedia: `antre → cuci → setrika → siap_diambil → diantar → selesai`. Untuk pesanan **antar sendiri**, tahap `diantar` dilewati otomatis. Setiap perubahan status tercatat di **Riwayat Perubahan Status** pada detail pesanan pelanggan.

Halaman masuk dibedakan: pelanggan di `/login`, admin/kasir di `/staff/login` (tidak tautan publik).

---

## 6. Pencadangan & Pemulihan

- Perintah backup aman (non-publik): `php artisan laundry:backup` (tersimpan di `storage/app/private/backups/`).
- Prosedur lengkap pencadangan, verifikasi, dan pemulihan dengan konfirmasi eksplisit tersedia di [docs/BACKUP_AND_RESTORE.md](docs/BACKUP_AND_RESTORE.md).

---

## 7. Pengujian

Pengujian otomatis menggunakan PHPUnit terhadap basis data MySQL pengujian (`sim_laundry_test`):
```powershell
php artisan test
```

> **Catatan Produksi**: Paket ini sudah memakai `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, cookie Secure otomatis, validasi upload berbasis MIME, dan pelacakan dengan 4 digit telepon. Set `APP_URL=https://<domain-hosting>` serta `SESSION_SECURE_COOKIE=true` di panel hosting, pastikan document root = `public/`, dan ganti kata sandi seeder sebelum go-live.
