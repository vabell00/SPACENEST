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
-- Password untuk kedua akun ini adalah: password123
INSERT IGNORE INTO `users` (`name`, `npm`, `user_type`, `email`, `password`, `role`, `prodi`) VALUES
('Mahasiswa FTST', '20240000000001', 'mahasiswa', 'mahasiswa@unisma.ac.id', '$2y$10$CuUmW9QoQtBbzEtk3uVWe.KavY4iDPOuiueTFUQD.daeFs2F4m/QO', 'pelapor', 'Teknik Informatika (S1)'),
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
