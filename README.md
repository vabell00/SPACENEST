# SPACENEST
Sistem Pengajuan dan Administrasi Catatan Eksklusif dengan Navigasi Efisiensi Sarana Tempat.

## Menjalankan aplikasi lokal (Windows/XAMPP)

1. Buka XAMPP Control Panel, lalu jalankan **MySQL**. Pastikan port `3306` tersedia.
2. Impor `database.sql` ke MariaDB/MySQL. Contoh melalui PowerShell:

   ```powershell
   Get-Content -Raw .\database.sql | & 'C:\xampp\mysql\bin\mysql.exe' -h 127.0.0.1 -u root
   ```

3. Jalankan server PHP dari folder proyek:

   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
   ```

4. Buka `http://127.0.0.1:8000`.

Konfigurasi bawaan memakai database `spacenest_db`, pengguna MySQL `root` tanpa kata sandi, dan port `3306`. Nilainya dapat diubah menggunakan `SPACENEST_DB_HOST`, `SPACENEST_DB_PORT`, `SPACENEST_DB_NAME`, `SPACENEST_DB_USER`, dan `SPACENEST_DB_PASS`.

Akun demo setelah mengimpor `database.sql`:

- Admin: `admin.ftst@unisma.ac.id` / `password123`
- Pelapor (semua memakai password `Spacenest#2026`):
  - `24010000000001` — Alya Prameswari — Teknik Informatika (S1) — Mahasiswa
  - `24010000000002` — Bagas Herlambang — Teknik Mesin (S1) — Mahasiswa
  - `0712345678` — Dr. Candra Wijaya, S.T., M.T. — Teknik Elektro (S1) — Dosen
  - `24010000000003` — Dinda Ayu Lestari — Teknik Sipil (S1) — Mahasiswa
  - `1987654321` — Eko Nurcahyo, S.Kom., M.Kom. — Teknik Komputer (D3) — Dosen

`database.sql` sudah memuat 12 laporan contoh beserta riwayat statusnya. Untuk
menyegarkan data demo tanpa impor ulang, jalankan dari folder proyek:

```powershell
php seed_demo.php
```

Seeder memakai `password_hash()` untuk akun demo, membuat ulang laporan contoh
tanpa duplikat, dan membersihkan akun pelapor yang prodinya kosong atau di luar
8 prodi FTST.

Jika akun demo lama sudah ada tetapi kata sandinya tidak cocok, impor ulang `database.sql`.
Impor memperbarui kata sandi admin hanya jika masih berupa hash bawaan lama yang tidak valid;
kata sandi akun yang sudah diubah sendiri tidak ditimpa.
