-- Gudang PH MySQL import file
-- Generated from SQLite database
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
CREATE DATABASE IF NOT EXISTS `gudang_ph` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gudang_ph`;

DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `barang`;
DROP TABLE IF EXISTS `barang_masuk`;
DROP TABLE IF EXISTS `cache`;
DROP TABLE IF EXISTS `cache_locks`;
DROP TABLE IF EXISTS `detail_barang_masuk`;
DROP TABLE IF EXISTS `detail_penarikan`;
DROP TABLE IF EXISTS `failed_jobs`;
DROP TABLE IF EXISTS `job_batches`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `migrations`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `penarikan`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `stok_opname`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `audit_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_tabel` VARCHAR(255) NOT NULL,
  `data_id` INT NULL,
  `nama_data` VARCHAR(255) NULL,
  `aksi` VARCHAR(255) NOT NULL,
  `jenis_kolom` VARCHAR(255) NULL,
  `data_lama` TEXT NULL,
  `data_baru` TEXT NULL,
  `catatan` TEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `user_id` BIGINT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `audit_log_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_log` (`id`, `nama_tabel`, `data_id`, `nama_data`, `aksi`, `jenis_kolom`, `data_lama`, `data_baru`, `catatan`, `created_at`, `updated_at`, `user_id`) VALUES
  (1, 'barang', 4, 'Spidol Whiteboard', 'UPDATE', 'Stok Minimum', '18', '24', 'Penyesuaian stok minimum ruang kelas.', '2026-02-06 10:45:00', '2026-02-06 10:45:00', NULL),
  (2, 'barang', 13, 'Printer Canon TU', 'UPDATE', 'Kategori', 'Administrasi', 'Elektronik', 'Penyesuaian kategori inventaris.', '2026-02-13 08:30:00', '2026-02-13 08:30:00', NULL),
  (3, 'kategori', 2, 'Bahan Ajar', 'UPDATE', 'Tanggal', '2026-01-03 08:10', '2026-01-03 08:12', 'Perbaikan input awal data kategori.', '2026-02-08 09:05:00', '2026-02-08 09:05:00', NULL),
  (4, 'barang_masuk', 2, 'CV Mitra Kantor', 'UPDATE', 'Detail Barang', 'Kertas HVS A4: 20', 'Kertas HVS A4: 25', 'Tambahan stok untuk kebutuhan ujian.', '2026-02-09 11:20:00', '2026-02-09 11:20:00', NULL),
  (5, 'penarikan', 3, 'Kegiatan perpustakaan dan literasi pagi', 'UPDATE', 'Ulasan', 'Literasi pagi', 'Kegiatan perpustakaan dan literasi pagi', 'Penjelasan ulasan diperjelas.', '2026-02-12 14:05:00', '2026-02-12 14:05:00', NULL),
  (6, 'stok_opname', 2, 'Pel Microfiber', 'UPDATE', 'Qty', '2', '1', 'Koreksi hasil pengecekan petugas kebersihan.', '2026-02-19 15:00:00', '2026-02-19 15:00:00', NULL),
  (7, 'barang', 34, 'Kabel VGA Lama', 'DELETE', NULL, NULL, NULL, 'Data barang dihapus dari inventaris aktif.', '2026-03-05 09:10:00', '2026-03-05 09:10:00', NULL),
  (8, 'barang', 35, 'Ember Plastik Retak', 'DELETE', NULL, NULL, NULL, 'Data barang dihapus dari inventaris aktif.', '2026-03-05 09:20:00', '2026-03-05 09:20:00', NULL),
  (9, 'barang', 36, 'Map Arsip Rusak 2024', 'DELETE', NULL, NULL, NULL, 'Data barang dihapus dari inventaris aktif.', '2026-03-05 09:30:00', '2026-03-05 09:30:00', NULL),
  (10, 'barang', 37, 'Pompa Bola Manual', 'DELETE', NULL, NULL, NULL, 'Data barang dihapus dari inventaris aktif.', '2026-03-05 09:40:00', '2026-03-05 09:40:00', NULL),
  (11, 'barang', 38, 'Kotak Obat Besi Lama', 'DELETE', NULL, NULL, NULL, 'Data barang dihapus dari inventaris aktif.', '2026-03-05 09:50:00', '2026-03-05 09:50:00', NULL),
  (12, 'kategori', 9, 'Dekorasi Acara', 'DELETE', NULL, NULL, NULL, 'Kategori tidak lagi digunakan.', '2026-03-06 08:15:00', '2026-03-06 08:15:00', NULL),
  (13, 'kategori', 10, 'Prakarya Lama', 'DELETE', NULL, NULL, NULL, 'Kategori tidak lagi digunakan.', '2026-03-06 08:35:00', '2026-03-06 08:35:00', NULL),
  (14, 'kategori', 11, 'Peralatan Panggung', 'DELETE', NULL, NULL, NULL, 'Kategori tidak lagi digunakan.', '2026-03-06 08:50:00', '2026-03-06 08:50:00', NULL);

CREATE TABLE `barang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kategori_id` BIGINT UNSIGNED NOT NULL,
  `nama_barang` VARCHAR(255) NOT NULL,
  `stok_baik` INT NOT NULL DEFAULT '0',
  `stok_kurang_baik` INT NOT NULL DEFAULT '0',
  `stok_rusak` INT NOT NULL DEFAULT '0',
  `stok_minimum_baik` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `barang_kategori_id_foreign` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `barang` (`id`, `kategori_id`, `nama_barang`, `stok_baik`, `stok_kurang_baik`, `stok_rusak`, `stok_minimum_baik`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, 1, 'Buku Tulis Siswa', 280, 0, 0, 60, '2026-01-04 08:00:00', '2026-04-29 08:38:30', NULL),
  (2, 1, 'Pulpen Biru', 120, 0, 0, 80, '2026-01-04 08:05:00', '2026-04-29 08:38:30', NULL),
  (3, 1, 'Pensil 2B', 220, 0, 0, 80, '2026-01-04 08:10:00', '2026-04-29 08:38:30', NULL),
  (4, 1, 'Spidol Whiteboard', 48, 2, 0, 24, '2026-01-04 08:15:00', '2026-04-29 08:38:30', NULL),
  (5, 1, 'Penghapus Papan', 8, 0, 0, 10, '2026-01-04 08:20:00', '2026-04-29 08:38:30', NULL),
  (6, 1, 'Kertas HVS A4', 67, 0, 0, 20, '2026-01-04 08:25:00', '2026-04-29 08:38:30', NULL),
  (7, 2, 'Atlas Indonesia', 18, 0, 0, 5, '2026-01-04 08:30:00', '2026-04-29 08:38:30', NULL),
  (8, 2, 'Peta Dunia Dinding', 8, 0, 0, 3, '2026-01-04 08:35:00', '2026-04-29 08:38:30', NULL),
  (9, 2, 'Globe Sedang', 4, 0, 0, 2, '2026-01-04 08:40:00', '2026-04-29 08:38:30', NULL),
  (10, 2, 'Poster Organ Tubuh', 20, 0, 0, 6, '2026-01-04 08:45:00', '2026-04-29 08:38:30', NULL),
  (11, 3, 'Proyektor Epson', 3, 0, 0, 2, '2026-01-04 08:50:00', '2026-04-29 08:38:30', NULL),
  (12, 3, 'Speaker Portable Aula', 1, 0, 0, 1, '2026-01-04 08:55:00', '2026-04-29 08:38:30', NULL),
  (13, 3, 'Printer Canon TU', 1, 1, 0, 1, '2026-01-04 09:00:00', '2026-04-29 08:38:30', NULL),
  (14, 3, 'Mouse Wireless Lab', 18, 0, 2, 10, '2026-01-04 09:05:00', '2026-04-29 08:38:30', NULL),
  (15, 3, 'Keyboard USB Lab', 20, 0, 0, 10, '2026-01-04 09:10:00', '2026-04-29 08:38:30', NULL),
  (16, 4, 'Sapu Lantai', 16, 0, 0, 10, '2026-01-04 09:15:00', '2026-04-29 08:38:30', NULL),
  (17, 4, 'Pel Microfiber', 8, 0, 1, 8, '2026-01-04 09:20:00', '2026-04-29 08:38:30', NULL),
  (18, 4, 'Sabun Cuci Tangan', 23, 3, 0, 12, '2026-01-04 09:25:00', '2026-04-29 08:38:30', NULL),
  (19, 4, 'Tisu Gulung Toilet', 72, 0, 0, 24, '2026-01-04 09:30:00', '2026-04-29 08:38:30', NULL),
  (20, 4, 'Kantong Sampah Besar', 80, 0, 0, 20, '2026-01-04 09:35:00', '2026-04-29 08:38:30', NULL),
  (21, 5, 'Bola Sepak', 8, 0, 0, 4, '2026-01-04 09:40:00', '2026-04-29 08:38:30', NULL),
  (22, 5, 'Bola Basket', 7, 1, 0, 4, '2026-01-04 09:45:00', '2026-04-29 08:38:30', NULL),
  (23, 5, 'Kok Badminton', 60, 0, 0, 20, '2026-01-04 09:50:00', '2026-04-29 08:38:30', NULL),
  (24, 5, 'Raket Badminton', 16, 0, 0, 8, '2026-01-04 09:55:00', '2026-04-29 08:38:30', NULL),
  (25, 6, 'Novel Remaja', 29, 4, 0, 12, '2026-01-04 10:00:00', '2026-04-29 08:38:30', NULL),
  (26, 6, 'Ensiklopedia Anak', 10, 0, 0, 4, '2026-01-04 10:05:00', '2026-04-29 08:38:30', NULL),
  (27, 6, 'Rak Buku Kecil', 3, 0, 0, 2, '2026-01-04 10:10:00', '2026-04-29 08:38:30', NULL),
  (28, 7, 'Kotak P3K Kelas', 11, 0, 1, 6, '2026-01-04 10:15:00', '2026-04-29 08:38:30', NULL),
  (29, 7, 'Termometer Digital', 4, 0, 0, 2, '2026-01-04 10:20:00', '2026-04-29 08:38:30', NULL),
  (30, 7, 'Masker Medis', 400, 0, 0, 50, '2026-01-04 10:25:00', '2026-04-29 08:38:30', NULL),
  (31, 8, 'Map Arsip Coklat', 50, 0, 0, 30, '2026-01-04 10:30:00', '2026-04-29 08:38:30', NULL),
  (32, 8, 'Tinta Printer Hitam', 14, 0, 0, 6, '2026-01-04 10:35:00', '2026-04-29 08:38:30', NULL),
  (33, 8, 'Stempel Sekolah', 2, 0, 0, 2, '2026-01-04 10:40:00', '2026-04-29 08:38:30', NULL),
  (34, 3, 'Kabel VGA Lama', 0, 0, 1, 0, '2026-02-13 09:10:00', '2026-03-05 09:10:00', '2026-03-05 09:10:00'),
  (35, 4, 'Ember Plastik Retak', 0, 0, 1, 0, '2026-02-13 09:20:00', '2026-03-05 09:20:00', '2026-03-05 09:20:00'),
  (36, 8, 'Map Arsip Rusak 2024', 0, 0, 1, 0, '2026-02-13 09:30:00', '2026-03-05 09:30:00', '2026-03-05 09:30:00'),
  (37, 5, 'Pompa Bola Manual', 0, 0, 1, 0, '2026-02-13 09:40:00', '2026-03-05 09:40:00', '2026-03-05 09:40:00'),
  (38, 7, 'Kotak Obat Besi Lama', 0, 0, 1, 0, '2026-02-13 09:50:00', '2026-03-05 09:50:00', '2026-03-05 09:50:00');

CREATE TABLE `barang_masuk` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal_masuk` DATETIME NOT NULL,
  `sumber_toko` VARCHAR(255) NOT NULL,
  `dana_keluar` INT NULL,
  `catatan` TEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `barang_masuk` (`id`, `tanggal_masuk`, `sumber_toko`, `dana_keluar`, `catatan`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, '2026-01-08 09:00:00', 'Toko Sinar Ilmu', 1850000, 'Pembelian awal semester genap.', '2026-01-08 09:00:00', '2026-01-08 09:00:00', NULL),
  (2, '2026-01-09 10:15:00', 'CV Mitra Kantor', 960000, 'ATK kantor TU dan ruang guru.', '2026-01-09 10:15:00', '2026-01-09 10:15:00', NULL),
  (3, '2026-01-10 08:30:00', 'PT Edukasi Nusantara', 2750000, 'Pengadaan bahan ajar IPS dan IPA.', '2026-01-10 08:30:00', '2026-01-10 08:30:00', NULL),
  (4, '2026-01-12 13:20:00', 'Global Tech Supply', 14800000, 'Peralatan presentasi aula dan lab.', '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (5, '2026-01-15 07:40:00', 'Bersih Jaya', 1240000, 'Perlengkapan kebersihan tiap lantai.', '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (6, '2026-01-17 09:10:00', 'Sport Center Solo', 3180000, 'Peralatan PJOK semester genap.', '2026-01-17 09:10:00', '2026-01-17 09:10:00', NULL),
  (7, '2026-01-20 11:00:00', 'Toko Buku Pelajar', 4220000, 'Tambahan buku perpustakaan.', '2026-01-20 11:00:00', '2026-01-20 11:00:00', NULL),
  (8, '2026-01-22 14:15:00', 'Sehat Sentosa', 1680000, 'Stok UKS awal semester.', '2026-01-22 14:15:00', '2026-01-22 14:15:00', NULL),
  (9, '2026-02-03 09:20:00', 'CV Mitra Kantor', 720000, 'Restok ATK guru dan TU.', '2026-02-03 09:20:00', '2026-02-03 09:20:00', NULL),
  (10, '2026-02-10 08:50:00', 'Toko Sinar Ilmu', 940000, 'Tambahan buku tulis dan pensil ujian.', '2026-02-10 08:50:00', '2026-02-10 08:50:00', NULL);

CREATE TABLE `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` TEXT NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` VARCHAR(255) NOT NULL,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detail_barang_masuk` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `barang_masuk_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` BIGINT UNSIGNED NOT NULL,
  `qty_baik` INT NOT NULL DEFAULT '0',
  `qty_kurang_baik` INT NOT NULL DEFAULT '0',
  `qty_rusak` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `detail_barang_masuk_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `detail_barang_masuk_barang_masuk_id_foreign` FOREIGN KEY (`barang_masuk_id`) REFERENCES `barang_masuk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `detail_barang_masuk` (`id`, `barang_masuk_id`, `barang_id`, `qty_baik`, `qty_kurang_baik`, `qty_rusak`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, 1, 1, 240, 0, 0, '2026-01-08 09:00:00', '2026-01-08 09:00:00', NULL),
  (2, 1, 2, 180, 0, 0, '2026-01-08 09:00:00', '2026-01-08 09:00:00', NULL),
  (3, 1, 3, 180, 0, 0, '2026-01-08 09:00:00', '2026-01-08 09:00:00', NULL),
  (4, 1, 4, 36, 0, 0, '2026-01-08 09:00:00', '2026-01-08 09:00:00', NULL),
  (5, 2, 6, 50, 0, 0, '2026-01-09 10:15:00', '2026-01-09 10:15:00', NULL),
  (6, 2, 31, 80, 0, 0, '2026-01-09 10:15:00', '2026-01-09 10:15:00', NULL),
  (7, 2, 32, 18, 0, 0, '2026-01-09 10:15:00', '2026-01-09 10:15:00', NULL),
  (8, 2, 33, 2, 0, 0, '2026-01-09 10:15:00', '2026-01-09 10:15:00', NULL),
  (9, 3, 7, 18, 0, 0, '2026-01-10 08:30:00', '2026-01-10 08:30:00', NULL),
  (10, 3, 8, 8, 0, 0, '2026-01-10 08:30:00', '2026-01-10 08:30:00', NULL),
  (11, 3, 9, 4, 0, 0, '2026-01-10 08:30:00', '2026-01-10 08:30:00', NULL),
  (12, 3, 10, 20, 0, 0, '2026-01-10 08:30:00', '2026-01-10 08:30:00', NULL),
  (13, 4, 11, 4, 0, 0, '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (14, 4, 12, 2, 0, 0, '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (15, 4, 13, 2, 0, 0, '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (16, 4, 14, 20, 0, 0, '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (17, 4, 15, 20, 0, 0, '2026-01-12 13:20:00', '2026-01-12 13:20:00', NULL),
  (18, 5, 16, 24, 0, 0, '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (19, 5, 17, 14, 0, 0, '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (20, 5, 18, 36, 0, 0, '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (21, 5, 19, 96, 0, 0, '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (22, 5, 20, 80, 0, 0, '2026-01-15 07:40:00', '2026-01-15 07:40:00', NULL),
  (23, 6, 21, 8, 0, 0, '2026-01-17 09:10:00', '2026-01-17 09:10:00', NULL),
  (24, 6, 22, 8, 0, 0, '2026-01-17 09:10:00', '2026-01-17 09:10:00', NULL),
  (25, 6, 23, 60, 0, 0, '2026-01-17 09:10:00', '2026-01-17 09:10:00', NULL),
  (26, 6, 24, 16, 0, 0, '2026-01-17 09:10:00', '2026-01-17 09:10:00', NULL),
  (27, 7, 25, 45, 0, 0, '2026-01-20 11:00:00', '2026-01-20 11:00:00', NULL),
  (28, 7, 26, 12, 0, 0, '2026-01-20 11:00:00', '2026-01-20 11:00:00', NULL),
  (29, 7, 27, 3, 0, 0, '2026-01-20 11:00:00', '2026-01-20 11:00:00', NULL),
  (30, 8, 28, 12, 0, 0, '2026-01-22 14:15:00', '2026-01-22 14:15:00', NULL),
  (31, 8, 29, 4, 0, 0, '2026-01-22 14:15:00', '2026-01-22 14:15:00', NULL),
  (32, 8, 30, 400, 0, 0, '2026-01-22 14:15:00', '2026-01-22 14:15:00', NULL),
  (33, 9, 4, 24, 0, 0, '2026-02-03 09:20:00', '2026-02-03 09:20:00', NULL),
  (34, 9, 5, 12, 0, 0, '2026-02-03 09:20:00', '2026-02-03 09:20:00', NULL),
  (35, 9, 6, 25, 0, 0, '2026-02-03 09:20:00', '2026-02-03 09:20:00', NULL),
  (36, 10, 1, 120, 0, 0, '2026-02-10 08:50:00', '2026-02-10 08:50:00', NULL),
  (37, 10, 3, 100, 0, 0, '2026-02-10 08:50:00', '2026-02-10 08:50:00', NULL);

CREATE TABLE `detail_penarikan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penarikan_id` BIGINT UNSIGNED NOT NULL,
  `barang_id` BIGINT UNSIGNED NOT NULL,
  `qty_baik` INT NOT NULL DEFAULT '0',
  `qty_kurang_baik` INT NOT NULL DEFAULT '0',
  `qty_rusak` INT NOT NULL DEFAULT '0',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `detail_penarikan_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `detail_penarikan_penarikan_id_foreign` FOREIGN KEY (`penarikan_id`) REFERENCES `penarikan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `detail_penarikan` (`id`, `penarikan_id`, `barang_id`, `qty_baik`, `qty_kurang_baik`, `qty_rusak`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, 1, 1, 80, 0, 0, '2026-02-05 10:00:00', '2026-02-05 10:00:00', NULL),
  (2, 1, 2, 60, 0, 0, '2026-02-05 10:00:00', '2026-02-05 10:00:00', NULL),
  (3, 1, 3, 60, 0, 0, '2026-02-05 10:00:00', '2026-02-05 10:00:00', NULL),
  (4, 2, 4, 10, 0, 0, '2026-02-07 09:15:00', '2026-02-07 09:15:00', NULL),
  (5, 2, 5, 4, 0, 0, '2026-02-07 09:15:00', '2026-02-07 09:15:00', NULL),
  (6, 2, 6, 8, 0, 0, '2026-02-07 09:15:00', '2026-02-07 09:15:00', NULL),
  (7, 3, 25, 12, 0, 0, '2026-02-12 11:40:00', '2026-02-12 11:40:00', NULL),
  (8, 3, 26, 2, 0, 0, '2026-02-12 11:40:00', '2026-02-12 11:40:00', NULL),
  (9, 4, 11, 1, 0, 0, '2026-02-14 08:20:00', '2026-02-14 08:20:00', NULL),
  (10, 4, 12, 1, 0, 0, '2026-02-14 08:20:00', '2026-02-14 08:20:00', NULL),
  (11, 5, 16, 8, 0, 0, '2026-02-18 09:00:00', '2026-02-18 09:00:00', NULL),
  (12, 5, 17, 5, 0, 0, '2026-02-18 09:00:00', '2026-02-18 09:00:00', NULL),
  (13, 5, 18, 10, 0, 0, '2026-02-18 09:00:00', '2026-02-18 09:00:00', NULL),
  (14, 5, 19, 24, 0, 0, '2026-02-18 09:00:00', '2026-02-18 09:00:00', NULL),
  (15, 6, 21, 3, 0, 0, '2026-02-20 15:10:00', '2026-02-20 15:10:00', NULL),
  (16, 6, 22, 3, 0, 0, '2026-02-20 15:10:00', '2026-02-20 15:10:00', NULL),
  (17, 6, 23, 18, 0, 0, '2026-02-20 15:10:00', '2026-02-20 15:10:00', NULL),
  (18, 6, 24, 6, 0, 0, '2026-02-20 15:10:00', '2026-02-20 15:10:00', NULL),
  (19, 7, 30, 120, 0, 0, '2026-02-22 09:30:00', '2026-02-22 09:30:00', NULL),
  (20, 7, 28, 4, 0, 0, '2026-02-22 09:30:00', '2026-02-22 09:30:00', NULL),
  (21, 8, 31, 30, 0, 0, '2026-03-03 13:45:00', '2026-03-03 13:45:00', NULL),
  (22, 8, 32, 4, 0, 0, '2026-03-03 13:45:00', '2026-03-03 13:45:00', NULL);

CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` TEXT NOT NULL,
  `exception` TEXT NOT NULL,
  `failed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` TEXT NOT NULL,
  `options` TEXT NULL,
  `cancelled_at` INT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(255) NOT NULL,
  `payload` TEXT NOT NULL,
  `attempts` INT NOT NULL,
  `reserved_at` INT NULL,
  `available_at` INT NOT NULL,
  `created_at` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kategori` (`id`, `nama_kategori`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, 'ATK', '2026-01-03 08:00:00', '2026-01-03 08:00:00', NULL),
  (2, 'Bahan Ajar', '2026-01-03 08:10:00', '2026-01-03 08:10:00', NULL),
  (3, 'Elektronik', '2026-01-03 08:20:00', '2026-01-03 08:20:00', NULL),
  (4, 'Kebersihan', '2026-01-03 08:30:00', '2026-01-03 08:30:00', NULL),
  (5, 'Olahraga', '2026-01-03 08:40:00', '2026-01-03 08:40:00', NULL),
  (6, 'Perpustakaan', '2026-01-03 08:50:00', '2026-01-03 08:50:00', NULL),
  (7, 'UKS', '2026-01-03 09:00:00', '2026-01-03 09:00:00', NULL),
  (8, 'Administrasi', '2026-01-03 09:10:00', '2026-01-03 09:10:00', NULL),
  (9, 'Dekorasi Acara', '2026-02-04 08:15:00', '2026-03-06 08:15:00', '2026-03-06 08:15:00'),
  (10, 'Prakarya Lama', '2026-02-04 08:35:00', '2026-03-06 08:35:00', '2026-03-06 08:35:00'),
  (11, 'Peralatan Panggung', '2026-02-04 08:50:00', '2026-03-06 08:50:00', '2026-03-06 08:50:00');

CREATE TABLE `migrations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
  (1, '0001_01_01_000000_create_users_table', 1),
  (2, '0001_01_01_000001_create_cache_table', 1),
  (3, '0001_01_01_000002_create_jobs_table', 1),
  (4, '2026_04_14_000100_create_kategori_table', 1),
  (5, '2026_04_14_000200_create_barang_table', 1),
  (6, '2026_04_14_000300_create_barang_masuk_table', 1),
  (7, '2026_04_14_000400_create_detail_barang_masuk_table', 1),
  (8, '2026_04_14_000500_create_penarikan_table', 1),
  (9, '2026_04_14_000600_create_detail_penarikan_table', 1),
  (10, '2026_04_14_000700_create_stok_opname_table', 1),
  (11, '2026_04_14_000800_create_audit_log_table', 1),
  (12, '2026_04_25_000100_add_role_to_users_table', 1),
  (13, '2026_04_25_000200_add_request_fields_to_penarikan_table', 1),
  (14, '2026_04_25_000300_add_user_id_to_audit_log_table', 1),
  (15, '2026_04_25_000400_add_auth_fields_to_users_table', 1),
  (16, '2026_04_26_000100_add_phone_whatsapp_to_users_table', 1),
  (17, '2026_04_28_000100_add_deleted_at_to_users_table', 1),
  (18, '2026_04_28_000200_drop_name_from_users_table', 1);

CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penarikan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal_penarikan` DATETIME NOT NULL,
  `ulasan` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'approved',
  `requested_by` BIGINT UNSIGNED NULL,
  `reviewed_by` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `rejection_reason` TEXT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `penarikan_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `penarikan_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `penarikan` (`id`, `tanggal_penarikan`, `ulasan`, `created_at`, `updated_at`, `deleted_at`, `status`, `requested_by`, `reviewed_by`, `reviewed_at`, `rejection_reason`) VALUES
  (1, '2026-02-05 10:00:00', 'Distribusi ATK kelas 1A sampai 1D', '2026-02-05 10:00:00', '2026-02-05 10:00:00', NULL, 'approved', 2, 2, '2026-02-05 10:00:00', NULL),
  (2, '2026-02-07 09:15:00', 'Kebutuhan rapat guru dan papan tulis', '2026-02-07 09:15:00', '2026-02-07 09:15:00', NULL, 'approved', 2, 1, '2026-02-07 09:20:00', NULL),
  (3, '2026-02-12 11:40:00', 'Kegiatan perpustakaan dan literasi pagi', '2026-02-12 11:40:00', '2026-02-12 11:40:00', NULL, 'approved', 3, 2, '2026-02-12 12:05:00', NULL),
  (4, '2026-02-14 08:20:00', 'Pemakaian aula untuk seminar parenting', '2026-02-14 08:20:00', '2026-02-14 08:20:00', NULL, 'approved', 3, 1, '2026-02-14 08:45:00', NULL),
  (5, '2026-02-18 09:00:00', 'Penyaluran alat kebersihan per lantai', '2026-02-18 09:00:00', '2026-02-18 09:00:00', NULL, 'approved', 2, 2, '2026-02-18 09:00:00', NULL),
  (6, '2026-02-20 15:10:00', 'Persiapan class meeting olahraga', '2026-02-20 15:10:00', '2026-02-20 15:10:00', NULL, 'pending', 3, NULL, NULL, NULL),
  (7, '2026-02-22 09:30:00', 'Pengisian ulang UKS dan kelas isolasi', '2026-02-22 09:30:00', '2026-02-22 09:30:00', NULL, 'rejected', 3, 2, '2026-02-22 10:00:00', 'Stok cadangan UKS harus dipertahankan dulu.'),
  (8, '2026-03-03 13:45:00', 'Distribusi map arsip untuk penilaian tengah semester', '2026-03-03 13:45:00', '2026-03-03 13:45:00', NULL, 'approved', 2, 1, '2026-03-03 13:55:00', NULL);

CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` INT NULL,
  `ip_address` VARCHAR(255) NULL,
  `user_agent` TEXT NULL,
  `payload` TEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  KEY `sessions_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
  ('oqt2sCF1PuXhcigA0EZzEzIiT6H66DleK0F02PL9', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:150.0) Gecko/20100101 Firefox/150.0', 'YTo4OntzOjY6Il90b2tlbiI7czo0MDoiVXo5dXl4T0dyY1RIbUpDNnMwM0hNOTl3SkQyTVVPYlZvYjh4QU9TOSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjYwOiJodHRwOi8vbG9jYWxob3N0OjgwMDAvb25ib2FyZGluZy9nb29nbGUvcmVkaXJlY3Q/c291cmNlPWFrdW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MjI6Imdvb2dsZV9jb25uZWN0X3VzZXJfaWQiO2k6MTtzOjIxOiJnb29nbGVfY29ubmVjdF9zb3VyY2UiO3M6NDoiYWt1biI7czo1OiJzdGF0ZSI7czo0MDoidHdaRUVEdkxVZ0d1ZE8wbGgwWjU0R3FETmQ1T3Bvaml2RFlqOXlUbSI7fQ==', 1777426963),
  ('gMvwMWZdKdbJS2whZ9eGJx04YU9Tek5EGVTpP9yx', 1, '127.0.0.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:150.0) Gecko/20100101 Firefox/150.0', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNEJESGJQZFRpMjdZWjRubmdoTkNDMVRJeXd0VWQwd3NKWlZKdEsyTiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6Mjg6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMC9kYXNib3IiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6NToic3RhdGUiO3M6NDA6IjB3VzRxRkwwRk13QXlZMFU0TEVjcmhhckN0UmVaVUZTZWRJODB0S3AiO30=', 1777427195);

CREATE TABLE `stok_opname` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `barang_id` BIGINT UNSIGNED NOT NULL,
  `tanggal_stok_opname` DATETIME NOT NULL,
  `dari_kondisi` VARCHAR(255) NOT NULL,
  `ke_kondisi` VARCHAR(255) NOT NULL,
  `qty` INT NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `stok_opname_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stok_opname` (`id`, `barang_id`, `tanggal_stok_opname`, `dari_kondisi`, `ke_kondisi`, `qty`, `created_at`, `updated_at`, `deleted_at`) VALUES
  (1, 4, '2026-02-11 15:00:00', 'baik', 'kurang_baik', 2, '2026-02-11 15:00:00', '2026-02-11 15:00:00', NULL),
  (2, 17, '2026-02-19 14:10:00', 'baik', 'rusak', 1, '2026-02-19 14:10:00', '2026-02-19 14:10:00', NULL),
  (3, 22, '2026-02-23 10:35:00', 'baik', 'kurang_baik', 1, '2026-02-23 10:35:00', '2026-02-23 10:35:00', NULL),
  (4, 13, '2026-02-25 09:20:00', 'baik', 'kurang_baik', 1, '2026-02-25 09:20:00', '2026-02-25 09:20:00', NULL),
  (5, 14, '2026-02-26 16:10:00', 'baik', 'rusak', 2, '2026-02-26 16:10:00', '2026-02-26 16:10:00', NULL),
  (6, 18, '2026-03-01 11:05:00', 'baik', 'kurang_baik', 3, '2026-03-01 11:05:00', '2026-03-01 11:05:00', NULL),
  (7, 25, '2026-03-02 13:25:00', 'baik', 'kurang_baik', 4, '2026-03-02 13:25:00', '2026-03-02 13:25:00', NULL),
  (8, 28, '2026-03-04 08:40:00', 'baik', 'rusak', 1, '2026-03-04 08:40:00', '2026-03-04 08:40:00', NULL);

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `email_verified_at` DATETIME NULL,
  `password` VARCHAR(255) NOT NULL,
  `remember_token` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `role` VARCHAR(255) NOT NULL DEFAULT 'manager',
  `username` VARCHAR(255) NULL,
  `google_id` VARCHAR(255) NULL,
  `force_password_change` TINYINT(1) NOT NULL DEFAULT '0',
  `otp_code` VARCHAR(255) NULL,
  `otp_email` VARCHAR(255) NULL,
  `otp_expires_at` DATETIME NULL,
  `phone_whatsapp` VARCHAR(255) NULL,
  `deleted_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`, `username`, `google_id`, `force_password_change`, `otp_code`, `otp_email`, `otp_expires_at`, `phone_whatsapp`, `deleted_at`) VALUES
  (1, 'brianhpbaru@gmail.com', '2026-04-29 08:38:29', '$2y$12$Po5cpjhu6V/MHIDFlf0NKentKSepiRuom37mI6PNDNm1klM.DZ4hK', NULL, '2026-04-29 08:38:29', '2026-04-29 08:43:20', 'admin', 'admin', '115245216756919143003', 0, NULL, NULL, NULL, NULL, NULL),
  (2, 'manager@gudangph.test', '2026-04-29 08:38:29', '$2y$12$9b2WQ0oY/pK8FJVIdqm4jO2pKTkUYFx6V9KyrPIJpVEbmaH2JAjjW', NULL, '2026-04-29 08:38:29', '2026-04-29 08:38:29', 'manager', 'manager', NULL, 0, NULL, NULL, NULL, NULL, NULL),
  (3, 'guru@gudangph.test', '2026-04-29 08:38:30', '$2y$12$LW3qHGpTHVwiGyf5yYhjlu42GAQq9AQOwS8weEBvlPoRoEALry7.C', NULL, '2026-04-29 08:38:30', '2026-04-29 08:38:30', 'teacher', 'guru', NULL, 0, NULL, NULL, NULL, NULL, NULL);

SET FOREIGN_KEY_CHECKS = 1;