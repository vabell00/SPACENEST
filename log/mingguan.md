# Catatan Log Mingguan SPACENEST CI4

---

## Lanjutan Minggu ke-5 — Migrasi Modul 1–3 ke CodeIgniter 4, Pengecekan Browser, & Perbaikan Bug UI

* **Lingkup Kerja:** `D:\smt 5\PPL\spacenest-ci4`
* **Database:** `spacenest_ci4` (terpisah dari `spacenest_db` native; database native tidak disentuh)
* **Referensi Native (read-only):** `C:\xampp\htdocs\spacenest` (branch `fix/stabilkan-php-native`, commit `e24ebfc`)
* **Target Utama:** Migrasi fondasi SPACENEST ke arsitektur MVC CodeIgniter 4, verifikasi alur utama pelapor/admin melalui `php spark serve`, serta perbaikan bug UI navigasi dan avatar navbar.

---

### 1. Ringkasan Migrasi Modul 1–3 (CodeIgniter 4 + `spacenest_ci4`)

#### A. Fondasi / Modul 1 — Layout, Tema, & Autentikasi
- **Konfigurasi lingkungan CI4:** `.env` menggunakan `spacenest_ci4` (`localhost`, `root`, utf8mb4), `app.baseURL=http://localhost:8080/`, `appTimezone=Asia/Jakarta`; CSRF filter global aktif; helper `form,url,spacenest` di-autoload.
- **Layout & tema anti-FOUC:** `app/Views/layouts/main.php` + `app/Views/partials/theme.php` menerapkan Dark Mode dan Mode Baca hangat secara global melalui `data-theme`, `data-reading`, localStorage, dan cookie sebelum body dirender.
- **Autentikasi:** `Auth` controller + `UserModel` + `spacenest_helper` (katalog/validasi prodi FTST, rate limit, validasi identitas/password) memakai Query Builder/parameterized query, `password_hash`/`password_verify`, session key `user_id,name,role,prodi,user_type,avatar`.
- **Halaman migrasi awal:** landing publik, login, register, lupa password, logout, placeholder dashboard; aset dipindah ke `public/assets`.

#### B. Modul 2 — Dashboard Pelapor & Admin
- **Dashboard Pelapor (`/dashboard`):** data nyata milik user login dari `spacenest_ci4`, kartu ringkasan status, Chart.js status laporan dan aktivitas 6 bulan, responsif serta mendukung Dark Mode/Mode Baca.
- **Dashboard Admin (`/admin/dashboard`):** statistik laporan, Chart.js kategori/hotspot/sebaran prodi-peran, tabel laporan, update status (`/admin/dashboard/update-status`) dengan catatan `status_logs`.
- **Distribusi Pelapor:** batang horizontal proporsional (tidak mentok kanan), label/angka jelas, tinggi/ketebalan responsif, warna prodi:
  - Teknik Informatika (S1) / `S1INF`: Hijau (`#22C55E`)
  - Teknik Mesin (S1) / `S1MSN`: Merah (`#EF4444`)
  - Teknik Elektro (S1) / `S1EKTR`: Biru (`#3B82F6`)
  - Teknik Komputer (D3) / `D3KOM`: Kuning (`#EAB308`)
  - Teknik Sipil (S1) / `S1SPL`: Abu-abu (`#6B7280`)
  - Prodi FTST lain: warna pelengkap konsisten/terbaca.
- **Panel admin pendukung:** `/admin/invite` (kode undangan admin, token hash, expiry 15 menit).
- **Kontrol akses:** pelapor diblokir dari route admin (redirect ke dashboard).

#### C. Modul 3 — Laporan, Panduan, Profil
- **Manajemen Laporan:**
  - `/laporan/buat` (GET/POST): form buat laporan, validasi input, upload foto aman opsional (`jpg,jpeg,png,webp`, max 5MB, `getimagesize`/MIME), simpan ke `public/uploads/reports/`.
  - `/laporan/daftar`: filter status/pencarian, pelapor melihat laporan miliknya, admin dapat meninjau semua laporan.
  - `/laporan/detail/{id}`: detail laporan, foto/lightbox, riwayat `status_logs`; akses owner/admin.
  - **Log status awal:** `ReportModel::createWithInitialLog()` menggunakan transaksi DB; insert `reports` + insert `status_logs` status `Dikirim` dengan catatan "Laporan berhasil dibuat oleh pelapor."
- **Panduan:** `/panduan` untuk pelapor, konten panduan alur laporan dengan link route CI4.
- **Profil:** `/profil`, `/profil/simpan`, `/profil/avatar`, `/profil/avatar/hapus`; data akun/prodi/NPM/tipe, ringkasan aktivitas laporan, upload/hapus avatar aman (`public/uploads/avatars/`), kontrol Dark Mode & Mode Baca hangat global yang konsisten dengan `partials/theme.php`.

#### D. Keamanan & Kualitas Implementasi
- Query Builder / parameterized bindings untuk operasi data.
- `esc()` pada output view; `csrf_field()` pada seluruh form POST.
- `php -l` lulus pada file Modul 1–3 yang dibuat/diubah.
- Pengujian `php spark serve` dilakukan pada port sementara dan port ditutup kembali setelah selesai.

---

### 2. Hasil Pengecekan Browser / Fungsional & Perbaikan Bug UI

#### A. Pengecekan Fungsional (Spark Serve)
- **Pelapor (Alya, `24010000000001` / `Spacenest#2026`):** login berhasil; dashboard pelapor memuat ringkasan/chart; buat laporan berhasil redirect ke daftar; daftar menampilkan laporan baru; detail menampilkan status dan log awal `Dikirim`; panduan termuat; profil termuat dengan sakelar Dark/Reading; simpan profil berhasil.
- **Admin (`admin.ftst@unisma.ac.id` / `Spacenest#2026`):** login ke admin dashboard berhasil; chart/statistik termuat; daftar/detail laporan pelapor dapat ditinjau; update status berjalan.
- **Kontrol akses:** pelapor mendapat redirect 302 saat akses `/admin/dashboard` dan `/admin/invite`; admin diarahkan sesuai guard pada route pelapor tertentu.
- **Bukti status log:** pengecekan DB `spacenest_ci4` menunjukkan `status_logs` awal dibuat untuk laporan uji, lalu data uji dibersihkan.

#### B. Perbaikan Bug UI — Navigasi
- **Masalah:** posisi navigasi tidak seragam antarhalaman; tombol nav di header konten membuat layout meloncat dan tombol Logout bisa turun ke baris kedua; ada duplikasi nav utama di body.
- **Perbaikan:**
  - Menambahkan `app/Views/partials/navbar.php` sebagai navbar utama terpusat (sticky top, responsive mobile toggle, active state `aria-current="page"`).
  - `layouts/main.php` merender navbar hanya untuk halaman app terautentikasi; halaman publik/auth tetap memakai chrome masing-masing.
  - Menu pelapor: Dashboard, Buat Laporan, Daftar Laporan, Panduan, Profil, Logout.
  - Menu admin: Dashboard, Daftar Laporan, Kode Undangan, Beranda, Logout.
  - Duplikasi nav utama di body dihapus; tombol aksi kontekstual yang relevan tetap dipertahankan.
- **Hasil uji:** semua route utama pelapor/admin merender `site-header`, logout/menu tampil, dan active state sesuai halaman (termasuk detail laporan menyorot Daftar Laporan).

#### C. Perbaikan Bug UI — Avatar Navbar
- **Masalah:** foto profil belum tampil di pojok kiri atas navbar.
- **Perbaikan:**
  - Navbar membaca avatar dari session, memvalidasi `basename` + keberadaan file di `public/uploads/avatars/`, merender dengan `base_url('uploads/avatars/...')` dan `esc()`.
  - Fallback rapi berupa inisial user jika avatar tidak ada/tidak valid.
  - `Auth::attemptLogin` menyinkronkan `session('avatar')` saat login.
  - `Profil` menyinkronkan session saat upload/hapus avatar dan saat `buildData()` membaca DB terbaru.
- **Hasil uji:** fallback inisial tampil saat belum ada avatar; setelah upload avatar, navbar dashboard/profil langsung menampilkan foto tanpa logout/login; setelah hapus avatar kembali ke fallback; login ulang tetap menampilkan avatar dari DB.

---

### 3. Catatan Perbandingan Visual / Hal yang Masih Dipantau Lanjutan

- **Pencocokan visual terhadap baseline:** masih perlu membandingkan detail tampilan CI4 dengan 15 screenshot baseline di `D:\smt 5\PPL\dokumentasi` (spacing, tipografi, ukuran kartu/chart, perilaku responsif, dan konsistensi Dark/Reading mode).
- **Cakupan browser manual:** pengecekan fungsional sudah dilakukan via `php spark serve` dan HTTP request; disarankan uji manual tambahan di browser desktop/mobile (Chrome/Edge) untuk interaksi Chart.js, lightbox foto, toggle tema, dan upload file.
- **Data & dokumen lanjutan:** persiapan commit/dokumentasi lanjutan CI4, termasuk ringkasan perubahan, cara setup `spacenest_ci4`, dan checklist regresi sebelum merge/push.
- **Kebersihan repo native:** seluruh pekerjaan CI4 tidak mengubah `C:\xampp\htdocs\spacenest`; repo native harus tetap `nothing to commit, working tree clean`.
