CREATE DATABASE IF NOT EXISTS `spacenest_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `spacenest_db`;

-- Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `npm` VARCHAR(20) DEFAULT NULL,
  `user_type` ENUM('mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa',
  `email` VARCHAR(100) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('pelapor', 'admin') NOT NULL DEFAULT 'pelapor',
  `prodi` VARCHAR(50) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_users_npm` (`npm`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB;
-- Pelapor mandiri memakai NPM (mahasiswa, tepat 14 digit) atau NIDN/nomor induk
-- (dosen, 8–20 digit) sebagai identitas login dan tidak wajib punya email.
-- Admin tetap memakai email resmi. Satu identitas hanya boleh terdaftar pada satu akun.
-- Kolom `user_type` membedakan Mahasiswa dan Dosen; kolom `npm` menyimpan
-- nomor identitas login untuk keduanya.
-- Kolom `avatar` menyimpan nama file di uploads/avatars/ (nilai NULL = avatar inisial).
--
-- Migrasi database lama (juga dijalankan otomatis oleh includes/auth.php):
-- ALTER TABLE users ADD COLUMN npm VARCHAR(20) DEFAULT NULL AFTER name;
-- ALTER TABLE users ADD COLUMN user_type ENUM('mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa' AFTER npm;
-- ALTER TABLE users ADD UNIQUE KEY uq_users_npm (npm);
-- ALTER TABLE users MODIFY email VARCHAR(100) NULL;
-- Migrasi kolom avatar dijalankan otomatis oleh profil.php.

-- Tabel Auth Attempts (rate limit login & lupa kata sandi)
CREATE TABLE IF NOT EXISTS `auth_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `context` VARCHAR(40) NOT NULL,
  `identifier_hash` CHAR(64) NOT NULL,
  `ip_hash` CHAR(64) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_auth_attempts_lookup` (`context`, `identifier_hash`, `ip_hash`, `attempted_at`)
) ENGINE=InnoDB;
-- Rate limit: maksimal 3 kegagalan dalam 5 menit untuk konteks + identifier + IP yang sama.
-- Identifier dan IP disimpan sebagai hash SHA-256, bukan teks asli.

-- Tabel Reports (Laporan Kerusakan)
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `facility_name` VARCHAR(150) NOT NULL,
  `category` ENUM('Hardware/Lab', 'Jaringan/Internet', 'Mebel/Ruangan', 'Lainnya') NOT NULL,
  `priority` ENUM('Rendah', 'Sedang', 'Tinggi') NOT NULL DEFAULT 'Sedang',
  `location` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Dikirim', 'Diverifikasi', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Dikirim',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel Status Logs (Riwayat Perubahan Status - US-10)
CREATE TABLE IF NOT EXISTS `status_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `report_id` INT NOT NULL,
  `status` ENUM('Dikirim', 'Diverifikasi', 'Diproses', 'Selesai') NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`report_id`) REFERENCES `reports`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Data Awal (Akun Sample)
-- Akun admin bawaan memakai password: password123
-- Lima akun demo pelapor memakai password: Spacenest#2026
INSERT IGNORE INTO `users` (`name`, `npm`, `user_type`, `email`, `password`, `role`, `prodi`) VALUES
('Admin FTST', NULL, 'mahasiswa', 'admin.ftst@unisma.ac.id', '$2y$10$CuUmW9QoQtBbzEtk3uVWe.KavY4iDPOuiueTFUQD.daeFs2F4m/QO', 'admin', NULL)
ON DUPLICATE KEY UPDATE
  `password` = IF(
    `password` IN (
      '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1q9A1a9t9b3mGfW1g7hJ8kL2mN3oP4q',
      '$2y$10$8sZYyZU8A8qXPO/suv2KZ.Asou.k1mYCu.MWWi9VWm2LMvq.Jql36',
      '$2y$10$0mT1JjCNL0/EgaKSVbYl.l1.Ovxm4Q0ZpaJCcV.jCnDPmpqeVLm2'
    ),
    VALUES(`password`),
    `password`
  );

-- 5 akun demo pelapor (password: Spacenest#2026)
INSERT IGNORE INTO `users` (`name`, `npm`, `user_type`, `email`, `password`, `role`, `prodi`) VALUES
('Alya Prameswari', '24010000000001', 'mahasiswa', NULL, '$2y$10$Rsm2.AkDmrcaVzRxnE785O61jNeo0MzqWpgxfWiRp8EtLWlgV7E5a', 'pelapor', 'Teknik Informatika (S1)'),
('Bagas Herlambang', '24010000000002', 'mahasiswa', NULL, '$2y$10$Rsm2.AkDmrcaVzRxnE785O61jNeo0MzqWpgxfWiRp8EtLWlgV7E5a', 'pelapor', 'Teknik Mesin (S1)'),
('Dr. Candra Wijaya, S.T., M.T.', '0712345678', 'dosen', NULL, '$2y$10$Rsm2.AkDmrcaVzRxnE785O61jNeo0MzqWpgxfWiRp8EtLWlgV7E5a', 'pelapor', 'Teknik Elektro (S1)'),
('Dinda Ayu Lestari', '24010000000003', 'mahasiswa', NULL, '$2y$10$Rsm2.AkDmrcaVzRxnE785O61jNeo0MzqWpgxfWiRp8EtLWlgV7E5a', 'pelapor', 'Teknik Sipil (S1)'),
('Eko Nurcahyo, S.Kom., M.Kom.', '1987654321', 'dosen', NULL, '$2y$10$Rsm2.AkDmrcaVzRxnE785O61jNeo0MzqWpgxfWiRp8EtLWlgV7E5a', 'pelapor', 'Teknik Komputer (D3)');

-- Segarkan laporan demo agar impor ulang tidak membuat duplikat.
DELETE FROM `reports` WHERE `user_id` IN (SELECT `id` FROM `users` WHERE `npm` IN ('24010000000001', '24010000000002', '0712345678', '24010000000003', '1987654321'));

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Proyektor Lab AI tidak menyala', 'Hardware/Lab', 'Tinggi', 'Lab AI', 'Proyektor utama di Lab AI tidak menyala saat praktik pagi. Kabel HDMI sudah diganti tetapi layar tetap tidak menampilkan gambar.', NULL, 'Selesai', '2026-07-14 09:20:00'
FROM `users` WHERE `npm` = '24010000000001';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-07-14 09:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Proyektor Lab AI tidak menyala';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-07-15 09:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Proyektor Lab AI tidak menyala';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-07-16 09:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Proyektor Lab AI tidak menyala';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Selesai', 'Perbaikan selesai dan fasilitas siap digunakan.', '2026-07-18 09:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Proyektor Lab AI tidak menyala';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Koneksi internet Lab AI terputus', 'Jaringan/Internet', 'Tinggi', 'Lab AI', 'Koneksi internet di Lab AI terputus sejak pagi sehingga mahasiswa tidak bisa mengakses server praktikum.', NULL, 'Diproses', '2026-10-21 13:45:00'
FROM `users` WHERE `npm` = '24010000000001';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-10-21 13:45:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Koneksi internet Lab AI terputus';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-10-22 13:45:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Koneksi internet Lab AI terputus';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-10-23 13:45:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Koneksi internet Lab AI terputus';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Stop kontak meja praktikum longgar', 'Hardware/Lab', 'Sedang', 'Lab AI', 'Stop kontak pada meja praktikum nomor 4 longgar dan kadang tidak mengalirkan listrik.', NULL, 'Diverifikasi', '2026-11-24 10:10:00'
FROM `users` WHERE `npm` = '24010000000001';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-11-24 10:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Stop kontak meja praktikum longgar';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-11-25 10:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000001' AND r.`facility_name` = 'Stop kontak meja praktikum longgar';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Mesin bubut bengkel bergetar', 'Hardware/Lab', 'Tinggi', 'Bengkel Teknik Mesin', 'Mesin bubut di bengkel bergetar tidak normal saat digunakan dan mengganggu presisi pengerjaan.', NULL, 'Diproses', '2026-08-05 08:30:00'
FROM `users` WHERE `npm` = '24010000000002';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-08-05 08:30:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Mesin bubut bengkel bergetar';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-08-06 08:30:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Mesin bubut bengkel bergetar';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-08-07 08:30:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Mesin bubut bengkel bergetar';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Kursi kerja bengkel patah', 'Mebel/Ruangan', 'Sedang', 'Bengkel Teknik Mesin', 'Salah satu kursi kerja di bengkel patah pada bagian rangka sehingga tidak aman digunakan.', NULL, 'Selesai', '2026-11-15 14:05:00'
FROM `users` WHERE `npm` = '24010000000002';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-11-15 14:05:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Kursi kerja bengkel patah';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-11-16 14:05:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Kursi kerja bengkel patah';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-11-17 14:05:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Kursi kerja bengkel patah';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Selesai', 'Perbaikan selesai dan fasilitas siap digunakan.', '2026-11-19 14:05:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Kursi kerja bengkel patah';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Lampu bengkel mati sebagian', 'Lainnya', 'Rendah', 'Bengkel Teknik Mesin', 'Lampu di area bengkel bagian belakang mati sehingga pencahayaan kurang saat praktik sore.', NULL, 'Dikirim', '2026-12-01 07:55:00'
FROM `users` WHERE `npm` = '24010000000002';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-12-01 07:55:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000002' AND r.`facility_name` = 'Lampu bengkel mati sebagian';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Osiloskop Lab Elektronika perlu kalibrasi', 'Hardware/Lab', 'Sedang', 'Lab Elektronika', 'Hasil pengukuran osiloskop bergeser dari referensi. Perlu kalibrasi ulang sebelum praktikum berikutnya.', NULL, 'Diverifikasi', '2026-09-18 11:00:00'
FROM `users` WHERE `npm` = '0712345678';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-09-18 11:00:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Osiloskop Lab Elektronika perlu kalibrasi';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-09-19 11:00:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Osiloskop Lab Elektronika perlu kalibrasi';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Jaringan ruang dosen lambat', 'Jaringan/Internet', 'Sedang', 'Ruang Dosen FTST', 'Akses jaringan di ruang dosen sangat lambat, terutama saat mengunggah dokumen akademik.', NULL, 'Selesai', '2026-11-08 16:20:00'
FROM `users` WHERE `npm` = '0712345678';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-11-08 16:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Jaringan ruang dosen lambat';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-11-09 16:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Jaringan ruang dosen lambat';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-11-10 16:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Jaringan ruang dosen lambat';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Selesai', 'Perbaikan selesai dan fasilitas siap digunakan.', '2026-11-12 16:20:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '0712345678' AND r.`facility_name` = 'Jaringan ruang dosen lambat';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Atap bocor ruang kelas 201', 'Lainnya', 'Tinggi', 'Ruang Kelas FTST 201', 'Air menetes dari plafon ruang kelas 201 saat hujan dan membasahi sebagian meja kuliah.', NULL, 'Diproses', '2026-10-02 10:40:00'
FROM `users` WHERE `npm` = '24010000000003';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-10-02 10:40:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000003' AND r.`facility_name` = 'Atap bocor ruang kelas 201';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-10-03 10:40:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000003' AND r.`facility_name` = 'Atap bocor ruang kelas 201';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-10-04 10:40:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000003' AND r.`facility_name` = 'Atap bocor ruang kelas 201';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Meja gambar studio goyang', 'Mebel/Ruangan', 'Sedang', 'Studio Gambar Teknik Sipil', 'Meja gambar di studio goyang dan sulit dipakai untuk menggambar garis lurus.', NULL, 'Dikirim', '2026-11-28 09:15:00'
FROM `users` WHERE `npm` = '24010000000003';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-11-28 09:15:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '24010000000003' AND r.`facility_name` = 'Meja gambar studio goyang';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Komputer Lab IoT tidak booting', 'Hardware/Lab', 'Tinggi', 'Lab IoT', 'Tiga unit komputer di Lab IoT tidak bisa booting dan hanya menampilkan layar hitam.', NULL, 'Selesai', '2026-08-22 13:10:00'
FROM `users` WHERE `npm` = '1987654321';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-08-22 13:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Komputer Lab IoT tidak booting';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-08-23 13:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Komputer Lab IoT tidak booting';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diproses', 'Tim teknis mulai menangani laporan.', '2026-08-24 13:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Komputer Lab IoT tidak booting';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Selesai', 'Perbaikan selesai dan fasilitas siap digunakan.', '2026-08-26 13:10:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Komputer Lab IoT tidak booting';

INSERT INTO `reports` (`user_id`, `facility_name`, `category`, `priority`, `location`, `description`, `image`, `status`, `created_at`)
SELECT `id`, 'Switch jaringan Lab IoT error', 'Jaringan/Internet', 'Tinggi', 'Lab IoT', 'Lampu indikator switch jaringan Lab IoT berkedip merah dan koneksi perangkat terputus.', NULL, 'Diverifikasi', '2026-11-24 15:30:00'
FROM `users` WHERE `npm` = '1987654321';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Dikirim', 'Laporan berhasil dibuat oleh pelapor.', '2026-11-24 15:30:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Switch jaringan Lab IoT error';
INSERT INTO `status_logs` (`report_id`, `status`, `notes`, `created_at`)
SELECT r.`id`, 'Diverifikasi', 'Laporan diverifikasi oleh admin FTST.', '2026-11-25 15:30:00'
FROM `reports` r JOIN `users` u ON u.`id` = r.`user_id`
WHERE u.`npm` = '1987654321' AND r.`facility_name` = 'Switch jaringan Lab IoT error';

-- Tabel Admin Invites (Kode Undangan Sekali Pakai)
CREATE TABLE IF NOT EXISTS `admin_invites` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `token_hash` CHAR(64) NOT NULL,
  `created_by` INT NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_admin_invites_token_hash` (`token_hash`),
  KEY `idx_admin_invites_created_by` (`created_by`),
  CONSTRAINT `fk_admin_invites_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
