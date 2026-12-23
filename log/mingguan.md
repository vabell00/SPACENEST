# Catatan Log Mingguan SPACENEST

---

## MINGGU 1: Transisi Repositori Solo ke Repositori Tim & Finalisasi Environment

* **Tanggal Execution:** 9 November 2026
* **Penanggung Jawab / PM:** Vabellian Naoni
* **Target Utama:** Mengubah proyek SPACENEST format ZIP menjadi repositori GitHub terstruktur (`vabell00/SPACENEST`), menguji skema database lokal, menetapkan SOP kolaborasi, dan memastikan kelayakan repositori sebelum mengundang anggota tim.

---

### 1. Rincian Kronologi & Aktivitas Teknis (What Was Done)

#### A. Restrukturisasi & Manajemen Repositori (Git Hygiene)
1. **Penerapan `.gitignore`:** 
   - Membuat file `.gitignore` di root proyek untuk menyaring file sampah bawaan OS (`Thumbs.db`, `.DS_Store`, `desktop.ini`), file konfigurasi lokal editor (`.vscode/`, `.idea/`), serta file log/cache (`*.log`).
   - Verifikasi kebersihan repositori agar tidak ada konfigurasi pribadi atau file temporary yang mengotori GitHub.
2. **Sinkronisasi & Perbaikan Dokumen Remote:**
   - Mengisi dan menyinkronkan file SOP kolaborasi `docs/panduan-kerja.md` (awalnya ter-push 0 bytes, berhasil dilakukan re-commit dan push hingga utuh 109 lines / 5.35 KB).
   - Memperbarui panduan instalasi lokal pada `README.md`.

#### B. Standar Operasional Prosedur (SOP) & Kolaborasi Tim
1. **Penetapan Dokumentasi Kolaborasi (`docs/panduan-kerja.md`):**
   - **Rapat & Diskusi:** Penetapan alur rapat fleksibel (via WhatsApp / Tatap Muka Kampus), format 3 pertanyaan kunci (What's Done, Blockers, Next Plan), dan kewajiban pengisian log mingguan.
   - **GitHub Issues:** Penetapan alur kerja berbasis *Issue-Driven Development*, pembuatan label tugas, penunjukan *Assignee*, dan terminasi otomatis Issue via pesan commit (`closes #issue_id`).
   - **Git Branching & Push SOP:** Penetapan standar commit message (`feat:`, `fix:`, `docs:`, `chore:`), serta prosedur `git pull` sebelum `git push` untuk menghindari conflict.
   - **Simulasi Konkret Workflow:** Membuat draf simulasi langkah demi langkah dari pengerjaan Issue oleh Lead Dev (Andika) hingga pengujian/dokumentasi oleh PM/QA.

#### C. Pengujian Database & Environment Lokal (XAMPP)
1. **Identifikasi Skema Database:**
   - Memeriksa file koneksi database pada folder `config/` (`config/koneksi.php`) untuk mengetahui variabel koneksi yang digunakan.
   - Mengidentifikasi nama database resmi proyek: **`spacenest_db`**.
2. **Import & Verification Testing:**
   - Menjalankan Service Apache & MySQL pada XAMPP Control Panel.
   - Membuat database `spacenest_db` via phpMyAdmin (`http://localhost/phpmyadmin`).
   - Mengimpor file `database.sql` ke dalam database `spacenest_db`.
   - **Hasil Uji:** Mengetes alur registrasi akun (`admin_register.php` / `register.php`) dan alur login (`login.php` / `index.php`). Aplikasi **100% sukses terhubung** dan data berhasil masuk/terbaca tanpa error.

---

### 2. Inventarisasi Status Dokumen Proyek

| Kode Dokumen | Nama File | Status | Fungsi Utama |
| :--- | :--- | :---: | :--- |
| **D1** | `docs/D1-team-charter.md` | **Siap** | Struktur peran tim (Vabellian: PM, Andika: Lead Dev, Alif: UI/UX/QA) |
| **D2** | `docs/D2-identifikasi-masalah.md` | **Siap** | Latar belakang masalah & landasan proyek SPACENEST |
| **D3** | `docs/D3-srs-product-backlog.md` | **Siap** | Spesifikasi kebutuhan software & backlog fitur |
| **D4** | `docs/D4-proposal-proyek.md` | **Siap** | Proposal formal perencanaan proyek |
| **D5** | `docs/D5-rencana-proyek.md` | **Siap** | Timeline, milestone, & alokasi resource |
| **SOP Tim** | `docs/panduan-kerja.md` | **Siap** | Panduan rapat, pengkodean, Git workflow & simulasi |
| **Root** | `.gitignore` | **Siap** | Filtering file temporary & OS |
| **Root** | `README.md` | **Siap** | Panduan setup cepat `spacenest_db` bagi anggota tim |
| **Log** | `log/mingguan.md` | **Aktif** | Catatan rekam jejak mingguan proyek |

---

### 3. Kendala, Analisis Error & Solusi (Troubleshooting Log)

1. **Kendala File Kosong (0 Bytes) di GitHub:**
   - *Masalah:* File `docs/panduan-kerja.md` ter-push ke remote repository dalam kondisi belum tersimpan (*0 bytes*).
   - *Penyebab:* Eksekusi `git add` & `git commit` dilakukan sebelum teks di-paste dan di-save (`Ctrl+S`) pada VS Code.
   - *Solusi:* Melakukan penyalinan ulang teks Markdown lengkap ke VS Code, simpan file, lalu jalankan `git add`, `git commit -m "docs: mengisi kembali teks panduan kerja tim yang kosong"`, dan `git push origin main`. Hasil terverifikasi 5.35 KB di GitHub.

2. **Ketidakpastian Nama Database Target:**
   - *Masalah:* Database belum diimpor ke XAMPP lokal dan nama database belum terkonfirmasi.
   - *Penyebab:* Proyek baru saja diekstrak dari format ZIP solo-developer.
   - *Solusi:* Melakukan inspeksi skrip koneksi pada folder `config/`, menemukan variabel `$db = "spacenest_db"`, lalu membuat database dengan nama yang persis di phpMyAdmin sebelum mengimpor `database.sql`.

---

### 4. Rencana Tindak Lanjut (Next Action Items)

- [ ] **Onboarding Anggota Tim:**
  - Mengundang `Andika Cahya Syahputra` dan `Alif Fitrah Ramadhan` sebagai Collaborator di repositori GitHub `vabell00/SPACENEST` (*Settings > Collaborators*).
  - Memastikan kedua anggota menerima undangan email/notifikasi GitHub.
- [ ] **Setup Laptop Anggota:**
  - Meminta Andika dan Alif melakukan `git clone https://github.com/vabell00/SPACENEST.git`.
  - Meminta mereka mengimpor `database.sql` ke `spacenest_db` di XAMPP masing-masing sesuai panduan `README.md`.
- [ ] **Manajemen Tugas Pertama (Sprint 1):**
  - Membuat **Issue #1** (Pengembangan Fitur/UI Utama oleh Andika) dan **Issue #2** (Perancangan Asset UI/Pengujian oleh Alif) pada tab *Issues* GitHub.

---

## MINGGU 2: Integrasi Tim, Perbaikan Struktur Root, & Sinkronisasi Environment

* **Tanggal Execution:** 10 November 2026
* **Penanggung Jawab / PM:** Vabellian Naoni
* **Target Utama:** Merapikan direktori proyek ke root directory, mengimplementasikan workflow Feature Branching & Pull Request (PR) untuk redesign UI autentikasi, menyinkronkan file database `spacenest_db`, serta memastikan seluruh lingkungan XAMPP lokal terhubung lancar di branch `main`.

---

### 1. Rincian Kronologi & Aktivitas Teknis (What Was Done)

#### A. Restrukturisasi Direktori Proyek (`fix` / `refactor`)
1. **Eliminasi Subfolder Ganda (`ed99373`):**
   - Memindahkan seluruh file utama (`index.php`, `login.php`, `register.php`, `dashboard.php`, `admin_dashboard.php`, `database.sql`, dll.) dari dalam subfolder ganda (`SPACENEST-main`) langsung ke *root directory* repositori.
   - Menyesuaikan struktur folder `config/`, `includes/`, `assets/`, `docs/`, dan `log/` agar dapat diakses tanpa hambatan oleh Web Server Apache XAMPP.

#### B. Redesign UI Autentikasi & Git Workflow (`style` / `feat`)
1. **Pembaruan Halaman Login & Register (`a5895f4`):**
   - Mengubah skema warna dan tata letak antarmuka `login.php` dan `register.php` agar lebih modern dan sesuai standar visual SPACENEST.
2. **Penerapan Feature Branching & Pull Request (PR) Workflow:**
   - **Feature Branching (`1-pembaruan-skema-warna-tampilan-halaman-login-redesign-pewarnaam`):** Mengisolasi pengerjaan fitur/redesign tampilan ke dalam cabang terpisah agar perubahan yang masih diuji coba tidak mengganggu kestabilan kode di branch utama (`main`).
   - **Pull Request #2 & #3 (`aafb6aa` & `780156b`):** Pengajuan izin penggabungan kode dari feature branch ke branch `main`. Melalui proses *code review* dan verifikasi bersama, PR disetujui dan di-merge agar fitur baru resmi masuk ke kode utama proyek.
   - **Remote & Local Sync (`4dd5292` & `63dc85e`):** Melakukan sinkronisasi riwayat commit antara GitHub remote dan XAMPP lokal agar lingkungan pengembangan kedua pengembang (`vabell00` dan `cahya01`) tetap identik.

#### C. Sinkronisasi Database & Kredensial Admin (`feat` / `docs`)
1. **Pembaruan Skema Database (`6ce5c25`):**
   - Memperbarui skrip `database.sql` dengan enkripsi password standar dan penyesuaian tabel untuk akun admin.
2. **Pembaruan Dokumentasi Testing (`README.md`):**
   - Mengisi panduan kredensial pengujian lokal terbaru di `README.md`:
     - **Pelapor:** `mahasiswa@unisma.ac.id` / `password123`
     - **Admin:** `admin.ftst@unisma.ac.id` / `password123`

---

### 2. Troubleshooting & Verifikasi Environment Lokal

1. **Uji Coba Sinkronisasi Database (`database.sql`):**
   - *Tantangan:* Gagal login pada environment lokal `vabell00` setelah penyesuaian skema warna login oleh `cahya01`.
   - *Penyebab:* File `database.sql` lokal belum di-impor ulang setelah ada pembaruan hash password di GitHub.
   - *Solusi:* Melakukan `git pull origin main`, mengimpor ulang `database.sql` ke database `spacenest_db` via phpMyAdmin, serta mengonfirmasi parameter koneksi pada `config/database.php`.
2. **Verifikasi Pengujian Form Login:**
   - Berhasil login ke dashboard menggunakan akun mahasiswa dan admin tanpa kendala (*100% Pass*).

---

### 3. Rencana Tindak Lanjut (Next Action Items)

- [ ] **Pengembangan Formulir Pelaporan Sarana (Sprint 1):**
  - Mengembangkan antarmuka dan penanganan backend untuk pemuatan laporan kerusakan fasilitas pada `laporan_buat.php`.
- [ ] **Pengembangan Dashboard Admin:**
  - Menyusun tabel status pengajuan dan aksi validasi laporan oleh pihak sarpras di `admin_dashboard.php`.

## Minggu ke-4 — Fitur Pelapor, Aset Lab, Panduan, Profil & Layout

### Ringkasan Pekerjaan
- **Dashboard Pelapor (`dashboard.php`):** Menampilkan foto laboratorium resmi FTST UM.ID (`labai.png`, `labiot.png`, `labelektro.png`, `labmesin.png`, `labsipil.png`) di *grid* fasilitas dengan *aspect ratio*/frame seragam, sudut membulat konsisten, dan *full-bleed* pada Lab AI serta Lab IoT; menambahkan kartu pelengkap aksi di slot *grid* serta merapikan bagian penutup sebelum *footer* menjadi paragraf informasi sederhana yang merujuk ke situs resmi FTST UM.ID.
- **Aset & Penyimpanan Gambar (`assets/img/dashboard_user/` & `uploads/`):** Merapikan dan menyeragamkan nama file aset gambar laboratorium ke format `.png` (`labai.png`, `labelektro.png`, `labiot.png`, `labmesin.png`, `labsipil.png`), serta menyediakan folder unggahan (`uploads/`) untuk menampung file unggahan lokal/avatar/laporan.
- **Halaman Panduan Pelaporan (`panduan_laporan.php`):** Membuat halaman panduan khusus peran pelapor yang memuat langkah pembuatan laporan, perbandingan contoh laporan spesifik vs kurang lengkap, rincian detail per jenis kendala, tautan cepat ke halaman laporan dan *dashboard*, serta menyambungkan aksesnya ke navigasi/menu pelapor.
- **Halaman Profil Pelapor (`profil.php`):** Membuat halaman profil khusus pelapor dengan informasi akun, ringkasan aktivitas laporan, *form* ubah informasi dasar, penghapusan *bar* navigasi bawah yang duplikat, serta fitur CRUD foto profil (tampil foto dengan *fallback* inisial, unggah/ganti foto dengan validasi sisi server & hapus file lama, serta hapus foto).
- **Interaksi Drag & Drop Unggah Foto (`profil.php`, `laporan_buat.php`, dll.):** Mengubah *input* unggah foto menjadi area *drag and drop* yang juga mendukung klik pilih file.
- **Layout & Header/Footer (`includes/header.php`, `includes/footer.php`, `database.sql`):** Menyesuaikan *shell layout*, tampilan avatar di *header*, dan dukungan skema/data terkait fitur baru tanpa mengubah alur utama admin.

### Catatan & Hal yang Masih Perlu Dibereskan / Diverifikasi Nanti
- **Foto profil di *navbar*:** Masih muncul inisial NS di beberapa halaman—perlu dipastikan sinkronisasi *path* dan *session*/DB-nya benar-benar jalan.
- **Lebar penuh konten (*full width*):** Di `panduan_laporan.php`, `profil.php`, dan `laporan_daftar.php` masih terasa belum penuh maksimal.

---

## Minggu ke-5 — Stabilisasi Auth, Pemindahan Section Fasilitas, Checkpoint Commit & Statistik Chart

### Progres Awal Minggu ke-5
- Menyelesaikan dan memvalidasi sistem autentikasi & registrasi berbasis PHP Native (katalog 8 prodi FTST: `S1INF`, `S1EKTR`, `D3EKTR`, `S1MSN`, `D3MSN`, `S1SPL`, `D3KOM`, `S1IND`; validasi NPM mahasiswa 14 digit; peran Dosen dengan kode akses `PRODI` + `DOSEN` tanpa spasi; *toggle* lihat/sembunyikan kata sandi & aturan kekuatan kata sandi; *rate limit* maksimal 3 percobaan gagal; CSRF token; `session_regenerate_id(true)`; *prepared statement*; serta *escaping* `htmlspecialchars`).
- Memindahkan *section* **Fasilitas FTST UM.ID** dari `dashboard.php` ke `index.php` di antara bagian hero *"Setiap laporan punya jejak. Setiap perubahan tercatat."* dan *"Tiga langkah dari laporan sampai selesai"*.
- Membatalkan blok statistik teks/panel putaran lalu dan memulihkan `dashboard.php` serta `admin_dashboard.php` setelah sempat terkena `git checkout --`, lalu memverifikasi seluruh file PHP (`php -l`) dan status *working tree* melalui audit kode.
- Melakukan `git commit` dan `git push` ke branch `fix/stabilkan-php-native` untuk mengunci *checkpoint* progres fitur pelapor beserta perbaikan awal minggu ini.

### Rencana & Fokus Lanjutan Minggu ke-5
- **Statistik Berbentuk *Chart* (Opsi 1 Modifikasi):**
  - **Halaman Pelapor (`dashboard.php` — *Personal Impact & Response Tracker*):** Visualisasi berbasis *chart* untuk status laporan pribadi dan aktivitas/riwayat laporan milik pelapor dengan *prepared statement* serta *empty state* yang rapi.
  - **Halaman Admin (`admin_dashboard.php` — *Hotspot, Prodi & Category Intelligence*):** Visualisasi berbasis *chart* untuk **Top Hotspot Fasilitas**, **Sebaran per Program Studi FTST & Peran (Mahasiswa vs Dosen)**, serta **Sebaran per Kategori Kerusakan** (*Hardware/Lab*, *Jaringan/Internet*, *Mebel/Ruangan*, *Lainnya*, dll.).
- **Persiapan CodeIgniter 4 & Hardening Tambahan:** Menjadikan fondasi PHP Native yang sudah stabil sebagai acuan transisi ke arsitektur MVC CodeIgniter 4, sekaligus merapikan *hardening* lanjutan bila diperlukan.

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

---

## Lanjutan Minggu ke-5 - Self-Register Pelapor, Approval User Manager, & Registrasi Admin via Kode Undangan (CI4)

* **Tanggal Execution:** 10-23 Desember 2026
* **Branch Kerja:** `migrasi-ci4` (`D:\smt 5\PPL\spacenest-ci4`, CI4 + `spacenest_ci4`)
* **Referensi Native (read-only):** `C:\xampp\htdocs\spacenest` (tidak disentuh)
* **Target Utama:** Melengkapi alur onboarding/approval pelapor dan alur registrasi admin berbasis kode undangan pada CodeIgniter 4, dengan hardening akses dan verifikasi E2E.

---

### 1. Self-Register Pelapor, Approval, & Hardening Akses (Commit `8e9a88b`)

#### A. Self-Register Pelapor (Approval-Based)
- **`Auth::register` (`GET/POST /register`):** form registrasi pelapor dengan field `name`, `identity_number` (NPM wajib 14 digit untuk mahasiswa), `prodi` (katalog FTST), dan upload dokumen verifikasi **wajib** (`PDF/DOC/DOCX`, maks 5MB, validasi MIME/ekstensi + penyimpanan aman di `writable/uploads/verification_docs/` dengan nama acak).
- **Akun baru dibuat dengan status `pending` dan `token_version=0`** (belum bisa login sampai disetujui). Rate limit registrasi ditambahkan; pesan UX jelas untuk status akun pending/rejected/suspended.
- **`Auth::attemptLogin`:** memblok login akun non-aktif (`pending`/`rejected`/`suspended`) dengan pesan aman; session login menyimpan konteks user aktif.

#### B. Manajemen Persetujuan Pengguna (`/user-manager`)
- **Controller/route `/user-manager`:** daftar akun `pending` + ringkasan pengguna terkelola.
- **Aksi admin/user_manager:** `approve`, `reject`, `suspend`, `reactivate`, `revoke`.
- **Aturan keamanan aksi:** proteksi CSRF (`POST`), validasi role target/aksi, tolak aksi pada akun `admin`, serta increment `token_version` pada aksi yang menonaktifkan sesi (`reject`/`suspend`/`revoke`) agar sesi lama tidak valid.
- **Kebersihan data:** file dokumen verifikasi dihapus saat `reject` (dan path dibersihkan) untuk mengurangi data sensitif yang tidak diperlukan.

#### C. Filter Akses & Migrasi Skema User
- **`AuthFilter`:** wajib session login aktif; validasi ulang status user + `token_version` ke DB (session mismatch/akun non-aktif dipaksa logout).
- **`RoleFilter`:** pembatasan route berbasis role (`admin`, `user_manager`).
- **Migrasi skema:** `2026-12-09-000001_AddUserStatusAndTokenVersion.php`, `2026-12-09-000003_AddUserManagerRoleAndBackfillStatus.php`, `2026-12-09-000005_AddVerificationDocPathToUsers.php`.
- **Pembersihan:** migrasi lama `000002`/`000004` dihapus; referensi `user_manager_tokens.php` dibersihkan dari `navbar.php`/view terkait.

---

### 2. Registrasi Admin via Kode Undangan & Migrasi `admin_invites` (Commit `9ac2a1c`)

#### A. Alur `GET/POST /admin/register`
- **Controller `AdminRegister`:** akses diizinkan hanya jika (a) session admin aktif, atau (b) membawa kode undangan valid. Kode undangan divalidasi dengan `hash('sha256', token)` terhadap `admin_invites` (`used_at IS NULL` dan `expires_at > NOW()`/waktu valid).
- **Keamanan form/submit:** CSRF aktif, validasi input (`name`, `email`, `password` min 8, kode undangan), pesan error aman (`esc()`), dan token raw **tidak** ditampilkan ulang setelah submit gagal/sukses.
- **Transaksi DB + race-safety:** `transBegin/Commit/Rollback`, cek/lock undangan dengan `FOR UPDATE`, cek duplikasi email dengan lock, buat user baru `role=admin`, `status=active`, `token_version=0`, lalu set `used_at` pada undangan (sekali pakai).
- **Respons akses:** undangan tidak valid/expired/tanpa hak akses -> halaman **403** (`admin/register_forbidden.php`); sukses -> redirect ke login dengan pesan sukses.

#### B. Route, Filter, View, & Migrasi
- **Route:** `GET admin/register` dan `POST admin/register` ditambahkan di `app/Config/Routes.php`.
- **Pengecualian filter:** `AuthFilter` dan `RoleFilter` melewati `/admin/register` (termasuk path `/index.php/admin/register`) agar pendaftar admin via undangan valid tidak terblokir guard `admin/*`.
- **View:** `admin/register.php` (form, prefill `?invite=...`, CSRF, tautan login) dan `admin/register_forbidden.php` (403 jelas/aman). `admin/invite.php` dirapikan dengan tombol **salin kode/link** dan link pendaftaran.
- **Migrasi idempoten:** `2026-12-10-000006_CreateAdminInvitesTable.php` membuat tabel `admin_invites` (`id`, `token_hash` UNIQUE, `created_by` FK -> `users.id`, `expires_at`, `used_at` nullable, `created_at`) secara aman/kompatibel untuk kondisi DB existing (`CREATE TABLE IF NOT EXISTS`).

---

### 3. Verifikasi, Pembersihan Data Uji, & Rencana Berikutnya

#### A. Verifikasi E2E / Teknis
- **`php -l`:** lulus untuk controller/filter/view/migrasi yang diubah.
- **`php spark migrate:status`:** bersih (migrasi `000001`, `000003`, `000005`, `000006` berstatus migrated).
- **E2E `/admin/register`:** akses tanpa invite/non-admin ditolak (403); invite valid menampilkan form (200, prefill token); submit valid membuat akun admin (`role=admin`, `status=active`, `token_version=0`) + redirect login; `used_at` terisi; reuse invite (GET/POST) ditolak.
- **Kontrol akses admin:** admin login tetap dapat mengakses halaman generate undangan/registrasi sesuai guard.

#### B. Pembersihan Data Uji DB
- Data uji alur `/admin/register` dibersihkan dari `spacenest_ci4`: **`admin_invites` kosong** dan **tidak ada sisa akun admin uji** (`testadmin*`).
- `AUTO_INCREMENT` dirapikan (`admin_invites=1`; `users` disesuaikan ke `MAX(id)+1`).
- Akun asli yang valid tetap dipertahankan (termasuk admin utama `id=1`).

#### C. Rencana Berikutnya
- [ ] **Hardening & uji paritas modul Laporan:** validasi edge case upload foto, otorisasi detail/update status, dan konsistensi `status_logs`.
- [ ] **Hardening & uji paritas modul Dashboard:** verifikasi query/chart untuk data kosong, filter rentang/status, dan konsistensi angka kartu vs chart.
- [ ] **Hardening & uji paritas modul Profil:** validasi update profil/avatar, fallback avatar, dan sinkronisasi session.
- [ ] **QA regresi end-to-end:** skenario login/register pending-approval, approval user manager, invite admin, create/update laporan, dark/reading mode, dan kontrol akses role.
- [ ] **Dokumentasi & commit log:** finalisasi catatan setup `spacenest_ci4`/migrasi dan checklist regresi sebelum merge/push lanjutan.