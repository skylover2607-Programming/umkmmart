UMKM MART — PETUNJUK INSTALASI
================================

TEKNOLOGI
- PHP Native
- MySQL
- Bootstrap 5
- XAMPP (Apache + MySQL)

CARA MENJALANKAN
1. Install dan buka XAMPP.
2. Jalankan Apache dan MySQL.
3. Ekstrak folder umkm_mart ke C:\xampp\htdocs\
4. Buka http://localhost/phpmyadmin
5. Buat database dengan nama umkm_mart (atau langsung impor database.sql; file ini sudah berisi CREATE DATABASE).
6. Pilih menu Import, pilih file database.sql, lalu klik Import/Go.
7. Buka http://localhost/umkm_mart/

LOGIN ADMIN AWAL
Username: admin
Password: password

PENTING:
Jika login admin awal tidak berhasil karena hash seed database berbeda/bermasalah,
jalankan SQL berikut di phpMyAdmin untuk membuat ulang akun admin:
DELETE FROM admins;
INSERT INTO admins(name,username,password)
VALUES ('Administrator','admin',
'$2y$10$92IXUNpkjO0rQO5byMi.Ye4oKoEa3Ro9llC/.og/at2.u');
Jika masih gagal, buat hash password baru menggunakan PHP:
<?php echo password_hash('password', PASSWORD_DEFAULT); ?>
Lalu masukkan hasilnya pada kolom admins.password.

KONEKSI DATABASE
Pengaturan ada di config.php:
host = localhost
database = umkm_mart
username = root
password = (kosong, default XAMPP)

FITUR CUSTOMER
- Homepage dan katalog produk
- Pencarian produk dan filter kategori
- Detail produk
- Register dan login
- Keranjang belanja
- Checkout dan pilihan metode pembayaran
- Riwayat/status pesanan
- Review produk setelah pesanan selesai

FITUR ADMIN
- Dashboard ringkasan
- CRUD produk
- Kelola kategori
- Data customer
- Kelola status pesanan dan pembayaran
- Laporan transaksi harian

CATATAN DEMONSTRASI
- Daftarkan customer dari halaman Daftar.
- Login sebagai customer, pilih produk, tambahkan ke keranjang, lalu checkout.
- Login admin melalui http://localhost/umkm_mart/admin.php
- Ubah status pesanan menjadi Diproses, Dikirim, lalu Selesai.
- Login kembali sebagai customer untuk melihat status pesanan dan memberi ulasan.

CATATAN PENGEMBANGAN
Ini adalah versi dasar proyek untuk pembelajaran dan demonstrasi lokal. Integrasi pembayaran online sungguhan, ongkir otomatis, notifikasi, verifikasi bukti transfer, CSRF protection, dan pengelolaan gambar melalui upload belum diintegrasikan. Untuk penggunaan produksi, lakukan audit keamanan, validasi tambahan, dan konfigurasi HTTPS.
