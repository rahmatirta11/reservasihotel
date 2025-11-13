# Migration: Tambah Fitur Gambar Kamar

## Deskripsi
Migration ini menambahkan kolom `gambar_kamar` ke tabel `kamar` untuk menyimpan nama file gambar kamar.

## Cara Menjalankan Migration

### Opsi 1: Menggunakan phpMyAdmin
1. Buka phpMyAdmin
2. Pilih database `reservasi_hotel`
3. Klik tab "SQL"
4. Copy dan paste query berikut:
```sql
ALTER TABLE `kamar` ADD COLUMN `gambar_kamar` VARCHAR(255) NULL DEFAULT NULL AFTER `deskripsi`;
```
5. Klik "Go" untuk menjalankan

### Opsi 2: Menggunakan Command Line MySQL
```bash
mysql -u root -p reservasi_hotel < migration_add_gambar_kamar.sql
```

### Opsi 3: Menggunakan MySQL Client
```sql
USE reservasi_hotel;
ALTER TABLE `kamar` ADD COLUMN `gambar_kamar` VARCHAR(255) NULL DEFAULT NULL AFTER `deskripsi`;
```

## Catatan
- Kolom `gambar_kamar` bersifat nullable (boleh kosong) untuk kompatibilitas dengan data yang sudah ada
- File gambar akan disimpan di folder `uploads/kamar/`
- Format file yang didukung: JPG, PNG, GIF, WEBP

## Verifikasi
Setelah migration, jalankan query berikut untuk memastikan kolom sudah ditambahkan:
```sql
DESCRIBE kamar;
```
Pastikan kolom `gambar_kamar` muncul dalam hasil.

