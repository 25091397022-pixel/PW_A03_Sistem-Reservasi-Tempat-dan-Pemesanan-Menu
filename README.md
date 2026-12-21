# Sistem Reservasi Tempat dan Pemesanan Menu — Teman Setia Surabaya

Proyek Mata Kuliah **Pemrograman Web** — Kelompok A03 (D4 Manajemen Informatika, Fakultas Vokasi, Universitas Negeri Surabaya, 2026).

## Anggota Kelompok
1. **Zaskiya Dwi Adea Mecca** (25091397016)
2. **Rizky Caecar Ramadhana** (25091397022)
3. **Vita Citra Rini** (25091397034)

## Spesifikasi Teknis (Sesuai Ketentuan)
- **Backend:** PHP 8.x Native OOP (Tanpa Framework)
- **Autoloading:** Composer PSR-4 (`App\` -> `app/`)
- **Database:** MySQL / MariaDB (11 Tabel Relasional)
- **Frontend:** HTML5, CSS3 Native (Tanpa Framework), JavaScript Native

## Pembagian Tugas Kelompok A03

| Anggota & NIM | Peran Utama | Tanggung Jawab & Modul Pengerjaan |
| :--- | :--- | :--- |
| **Anggota 1**<br>Rizky Caecar Ramadhana<br>(25091397022) | **Database, Auth & Modul Admin** | • Setup repositori GitHub, struktur folder, konfigurasi `composer.json`, & deploy hosting.<br>• Implementasi skema 11 tabel MySQL & data awal outlet (file `.sql`).<br>• Class koneksi PDO, `AuthHelper` (Login, Register, Session & Role Guard).<br>• Halaman CRUD Master Admin (Outlet, Area, Meja, Kategori, Menu, Promo, User). |
| **Anggota 2**<br>Zaskiya Dwi Adea Mecca<br>(25091397016) | **Frontend Native & Modul Pelanggan** | • Perancangan antarmuka responsif (**HTML5 & CSS3 Native / Flexbox**) & layout **CSS Grid** denah meja.<br>• Halaman publik (Beranda, Katalog Menu, dan Info Ketersediaan Meja).<br>• Modul Pelanggan: Form reservasi, validasi bentrok jadwal, dan Pre-order menu.<br>• Halaman Riwayat Reservasi, notifikasi status, dan fitur pembatalan reservasi. |
| **Anggota 3**<br>Vita Citra Rini<br>(25091397034) | **POS Kasir, Dapur & Laporan** | • Modul Kasir: Denah meja interaktif (Vanilla JS / Fetch), check-in reservasi (dengan validasi anti *double booking*), dan input *walk-in*.<br>• Pengelolaan keranjang pesanan meja, penerapan kode promo, Void Order dengan OTP Admin, dan antrean dapur.<br>• Logika kalkulasi tagihan otomatis (Service 3% & Pajak 10%), transaksi pembayaran, cetak & *reprint bill*.<br>• Dashboard penjualan, statistik & *sales recap* harian/top menu untuk Admin. |

## Cara Menjalankan di Server Lokal (XAMPP / Laragon)
1. Ekstrak folder `PW_A03_Sistem-Reservasi-Tempat-dan-Pemesanan-Menu` ke dalam `C:\xampp\htdocs\` atau `C:\laragon\www\`.
2. Aktifkan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, buat database `db_reservasi_resto`, lalu impor file `database/db_reservasi_resto.sql`.
4. (Opsional) Jalankan `composer dump-autoload` di terminal dalam folder proyek.
5. Buka browser dan akses: `http://localhost/sistem-reservasi-resto/public/`

## Akun Demo (Password semua akun: `password`)
- **Admin:** `admin`
- **Kasir:** `kasir1`
- **Pelanggan:** `zaskiya@gmail.com`
