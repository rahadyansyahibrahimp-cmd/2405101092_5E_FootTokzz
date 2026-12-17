# Pengumpulan UAS Pemrograman Web Dasar

## Identitas Mahasiswa

- Nama: Rahadyansyah Ibrahim Purnomo
- NIM: 2405101092
- Kelas: 5E
- Program Studi: Teknik Informatika
- Mata Kuliah: Pemrograman Web Dasar
- Tahun Akademik: 2026/2027

## Deskripsi Aplikasi

FootTokzz adalah aplikasi web toko sepatu online yang menjual sepatu original dari berbagai merek seperti Nike, Puma, dan Onitsuka Tiger. Pengguna dapat melihat katalog sepatu, membuka detail produk, memilih ukuran sesuai stok, melakukan pemesanan, serta mengajukan return barang maksimal 14 hari. Aplikasi menggunakan tema warna putih dan kuning, dibangun dengan PHP Native dan terhubung ke database MySQL.

## Teknologi yang Digunakan

- Frontend: HTML, CSS, JavaScript
- Backend: PHP Native
- Database: MySQL
- Tools: Visual Studio Code, XAMPP, Git, GitHub

## Fitur yang Diimplementasikan

1. Landing page yang memperkenalkan toko dan keunggulan layanan (sepatu original, stok per ukuran, return 14 hari, bayar mudah)
2. Katalog produk sepatu berdasarkan merek
3. Halaman detail produk dengan pilihan ukuran dan stok
4. Registrasi dan login akun pengguna
5. Proses belanja dan pemesanan produk
6. Pengajuan return barang
7. Halaman akun pengguna

## Struktur Folder

```text
2405101092_FootTokzz_UAS/
├── database/
│   └── database.sql
├── screenshots/
├── akun.php
├── api.php
├── belanja.php
├── config.php
├── detail.php
├── index.php
├── landing.php
├── return.php
├── script.js
├── style.css
├── teskoneksi.php
└── README.md
```

## Cara Instalasi dan Menjalankan Aplikasi

1. Clone repository GitHub.
2. Pindahkan folder aplikasi ke direktori web server
   atau sesuaikan dengan konfigurasi server yang digunakan
   (contoh XAMPP: `C:\xampp\htdocs\`).
3. Jalankan web server dan database server (Apache dan MySQL).
4. Buat database sesuai konfigurasi aplikasi.
5. Import file `database/database.sql` menggunakan
   tools yang sesuai dengan DBMS (contoh: phpMyAdmin).
6. Sesuaikan konfigurasi koneksi database pada file `config.php`.
7. Jalankan aplikasi melalui browser, contoh:
   `http://localhost/FootTokzz/landing.php`

## Database

- DBMS: MySQL
- Versi Database: [isi versi MySQL/MariaDB dari XAMPP kamu]
- Nama Database: [isi nama database sesuai config.php]
- File Database: `database/database.sql`

## Screenshot Hasil Implementasi

Seluruh screenshot hasil implementasi aplikasi
tersedia di folder `screenshots/`.

## Referensi

- PHP Manual: https://www.php.net/manual/en/
- MDN Web Docs: https://developer.mozilla.org/
- W3Schools: https://www.w3schools.com/
- MySQL Documentation: https://dev.mysql.com/doc/
