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

## Cara Menjalankan di Server Lokal (XAMPP / Laragon)
1. Ekstrak folder `sistem-reservasi-resto` ke dalam `C:\xampp\htdocs\` atau `C:\laragon\www\`.
2. Aktifkan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, buat database `db_reservasi_resto`, lalu impor file `database/db_reservasi_resto.sql`.
4. (Opsional) Jalankan `composer dump-autoload` di terminal dalam folder proyek.
5. Buka browser dan akses: `http://localhost/sistem-reservasi-resto/public/`

## Akun Demo (Password semua akun: `password`)
- **Admin:** `admin`
- **Kasir:** `kasir1`
- **Pelanggan:** `zaskiya@gmail.com`
