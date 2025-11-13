-- Migration: Tambah kolom gambar_kamar ke tabel kamar
-- Tanggal: 2024
-- Deskripsi: Menambahkan kolom untuk menyimpan nama file gambar kamar

-- Tambah kolom gambar_kamar jika belum ada
ALTER TABLE `kamar` 
ADD COLUMN IF NOT EXISTS `gambar_kamar` VARCHAR(255) NULL DEFAULT NULL AFTER `deskripsi`;

-- Jika menggunakan MySQL versi lama yang tidak support IF NOT EXISTS, gunakan query berikut:
-- ALTER TABLE `kamar` ADD COLUMN `gambar_kamar` VARCHAR(255) NULL DEFAULT NULL AFTER `deskripsi`;

