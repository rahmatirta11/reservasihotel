# Sistem Informasi Reservasi Kamar Hotel

Sistem informasi reservasi kamar hotel yang modern dan mudah digunakan dengan fitur hak akses admin dan pelanggan.

## Fitur Utama

### 🏨 **Fitur Umum**
- Header dan navbar responsif
- Footer informatif
- Desain modern dan simpel
- Responsive design untuk semua device

### 👤 **Hak Akses Pelanggan**
- Registrasi dan login
- Lihat daftar kamar tersedia
- Buat reservasi kamar
- Kelola pembayaran
- Lihat status reservasi

### 🔐 **Hak Akses Admin**
- Dashboard dengan statistik lengkap
- Kelola kamar (CRUD)
- Kelola pelanggan
- Kelola reservasi
- Kelola pembayaran
- Konfirmasi reservasi dan pembayaran

## Teknologi yang Digunakan

- **Backend**: PHP Native dengan PDO
- **Database**: MySQL
- **Frontend**: Bootstrap 5, Font Awesome
- **Security**: Password hashing, Session management
- **Architecture**: MVC-like structure

## Struktur Database

### Tabel `users`
- Admin dan pelanggan
- Role-based access control
- Data pribadi lengkap

### Tabel `kamar`
- Informasi kamar hotel
- Status ketersediaan
- Harga dan kapasitas

### Tabel `reservasi`
- Data reservasi pelanggan
- Status reservasi
- Perhitungan total harga

### Tabel `pembayaran`
- Data pembayaran
- Status pembayaran
- Metode pembayaran

## Instalasi

### 1. **Persiapan Server**
- XAMPP/WAMP/LAMP server
- PHP 7.4+ dengan ekstensi PDO MySQL
- MySQL 5.7+

### 2. **Setup Database**
```sql
-- Import file database.sql ke MySQL
-- Atau jalankan query SQL secara manual
```

### 3. **Konfigurasi**
- Edit file `config/database.php`
- Sesuaikan host, username, password database
- Pastikan nama database sesuai

### 4. **Upload File**
- Upload semua file ke folder web server
- Pastikan permission folder sesuai

### 5. **Akses Sistem**
- Buka browser dan akses URL sistem
- Login admin default: `admin` / `password`

## Cara Penggunaan

### **Untuk Pelanggan**
1. Register akun baru
2. Login ke sistem
3. Lihat daftar kamar tersedia
4. Pilih kamar dan buat reservasi
5. Lakukan pembayaran
6. Tunggu konfirmasi admin

### **Untuk Admin**
1. Login dengan akun admin
2. Akses dashboard untuk overview
3. Kelola kamar (tambah, edit, hapus)
4. Konfirmasi reservasi pelanggan
5. Verifikasi pembayaran
6. Monitor statistik sistem

## Struktur File

```
reservasi_hotel/
├── config/
│   └── database.php          # Konfigurasi database
├── includes/
│   ├── auth.php              # Sistem autentikasi
│   ├── header.php            # Header dan navbar
│   └── footer.php            # Footer
├── admin/
│   ├── dashboard.php         # Dashboard admin
│   ├── kamar.php            # Kelola kamar
│   ├── pelanggan.php        # Kelola pelanggan
│   ├── reservasi.php        # Kelola reservasi
│   └── pembayaran.php       # Kelola pembayaran
├── index.php                 # Halaman utama
├── login.php                 # Halaman login
├── register.php              # Halaman registrasi
├── kamar.php                # Daftar kamar
├── reservasi.php            # Form reservasi
├── pembayaran.php           # Form pembayaran
├── logout.php               # Logout
├── database.sql             # Database structure
└── README.md                # Dokumentasi
```

## Fitur Keamanan

- ✅ Password hashing dengan bcrypt
- ✅ Session management
- ✅ Role-based access control
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS protection
- ✅ CSRF protection (basic)

## Customization

### **Mengubah Tema**
- Edit CSS di file `includes/header.php`
- Modifikasi warna dan style sesuai kebutuhan

### **Menambah Fitur**
- Sistem modular mudah dikembangkan
- Tambahkan tabel database sesuai kebutuhan
- Buat file PHP baru untuk fitur tambahan

### **Integrasi Payment Gateway**
- Modifikasi file `pembayaran.php`
- Integrasikan dengan payment gateway (Midtrans, Xendit, dll)

## Troubleshooting

### **Database Connection Error**
- Periksa konfigurasi database
- Pastikan MySQL service berjalan
- Cek username dan password

### **Session Error**
- Pastikan folder memiliki permission write
- Cek PHP session configuration

### **Page Not Found**
- Periksa .htaccess (jika menggunakan Apache)
- Pastikan URL routing benar

## Support

Untuk bantuan dan pertanyaan:
- Email: support@hotelreservasi.com
- Dokumentasi lengkap tersedia di sistem

## License

Sistem ini dibuat untuk keperluan edukasi dan komersial.
© 2024 Hotel Reservasi System

---

**Note**: Pastikan untuk selalu backup database sebelum melakukan update atau perubahan sistem.
