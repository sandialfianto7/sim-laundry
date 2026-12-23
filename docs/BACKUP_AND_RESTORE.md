# Prosedur Pencadangan & Pemulihan Basis Data SIM Laundry

Dokumen ini menjelaskan prosedur operasional standar (SOP) untuk mencadangkan (*backup*) dan memulihkan (*restore*) basis data MySQL **SIM Laundry** secara aman.

## Prinsip Keamanan
1. **Penyimpanan Non-Publik**: Seluruh file cadangan disimpan di `storage/app/private/backups/` (di luar `public/` dan diabaikan oleh `.gitignore`).
2. **Tanpa Unggahan Eksternal Otomatis**: Sistem tidak mengunggah file cadangan ke layanan pihak ketiga.
3. **Pemulihan Hanya dengan Konfirmasi Eksplisit**: Tidak ada tombol pemulihan otomatis di antarmuka web agar data aktif tidak tertimpa secara tidak sengaja.

## 1. Membuat Cadangan (Backup)
Jalankan perintah Artisan berikut dari direktori proyek:

```powershell
cd C:\Users\XOLTX\Documents\sim-laundry
php artisan laundry:backup --keep=14
```

Perintah ini akan:
- Menggunakan `mysqldump --single-transaction --routines --triggers`.
- Menyimpan file `sim_laundry_YYYYMMDD_HHMMSS.sql` ke `storage/app/private/backups/`.
- Mempertahankan 14 file cadangan terbaru secara otomatis.

## 2. Verifikasi File Cadangan
Pastikan ukuran file tidak 0 byte dan berisi struktur tabel (`CREATE TABLE`, `INSERT INTO`):

```powershell
Get-ChildItem storage\app\private\backups\*.sql | Sort-Object LastWriteTime -Descending | Select-Object Name, Length, LastWriteTime
```

## 3. Prosedur Pemulihan (Restore) ΓÇö Hanya dengan Konfirmasi Operator
1. **Verifikasi Lingkungan**: Pastikan Anda berada di server dan basis data target yang benar (`sim_laundry`, bukan `sim_laundry_test` atau produksi lain tanpa izin).
2. **Buat Cadangan Darurat Kondisi Saat Ini** sebelum menimpa data:
   ```powershell
   php artisan laundry:backup
   ```
3. **Aktifkan Mode Pemeliharaan** agar tidak ada transaksi baru selama pemulihan:
   ```powershell
   php artisan down
   ```
4. **Pulihkan dari File `.sql` Terpilih** (ganti `<nama_file.sql>`):
   ```powershell
   mysql -u root sim_laundry < storage\app\private\backups\<nama_file.sql>
   ```
5. **Verifikasi Data & Keluar dari Mode Pemeliharaan**:
   ```powershell
   php artisan migrate:status
   php artisan up
   ```
