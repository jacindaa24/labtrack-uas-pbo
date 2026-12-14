# LABTRACK

Sistem informasi peminjaman dan manajemen inventaris peralatan laboratorium.
Proyek Ujian Akhir Semester mata kuliah Pemrograman Berorientasi Objek,
D4 Manajemen Informatika, Universitas Negeri Surabaya.

## Anggota Kelompok 1
- Dafa Prima Nugraha (25091397133)
- Jacinda Jihan Rahmadani (25091397135)
- Muhammad Faiz Fadhlurrohman (25091397140)

## Teknologi
PHP 8.2 (berorientasi objek), MariaDB/MySQL (PDO), Bootstrap 5, GSAP, Motion.

## Konsep OOP yang diterapkan
- Encapsulation: atribut private/protected dan getter (class `User`, `Database`)
- Inheritance: `Admin` dan `Peminjam` mewarisi `User`; repository mewarisi `BaseRepository`
- Polymorphism: method `getMenu()`, `getRole()`, `table()` yang di-override
- Abstraction: abstract class `User`, `BaseRepository`; interface `Authenticatable`, `CrudInterface`
- Design pattern: Singleton (`Database`), Factory (`User::fromRow()`), Repository

## Cara menjalankan
1. Install XAMPP, lalu jalankan Apache dan MySQL.
2. Salin folder proyek ke `C:\xampp\htdocs\labtrack`.
3. Buka phpMyAdmin, buat database `labtrack`, lalu import `labtrack.sql`.
4. Sesuaikan `BASE_URL` di `app/config/config.php`.
5. Buka `http://localhost/labtrack/auth/login.php`.

## Akun uji
- Admin: `adminlab`
- Peminjam: `peminjam01`
Password:
- adminlab: adminlab3
- peminjam01: Peminjam01

## Dokumentasi
Laporan lengkap dan diagram UML ada di folder `docs/`.

## Pembagian Tugas
Kebutuhan dan alur sistem ditentukan bersama oleh seluruh anggota.
- **Dafa Prima Nugraha**: Bersama anggota lain menentukan kebutuhan dan alur sistem pada tahap awal, percobaan implementasi tahap awal, membantu diagram UML, dan penyusunan laporan
- **Jacinda Jihan Rahmadani**: Bersama anggota lain menentukan kebutuhan dan alur sistem pada tahap awal, basis data, implementasi sistem (OOP, logika peminjaman dan pengembalian), perbaikan dan pengujian sistem, serta penyusunan laporan
- **Muhammad Faiz Fadhlurrohman**: Bersama anggota lain menentukan kebutuhan dan alur sistem pada tahap awal, antarmuka (CSS, tata letak, animasi JavaScript), membantu diagram UML dan penyusunan laporan
