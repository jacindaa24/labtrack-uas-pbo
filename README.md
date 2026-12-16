# LABTRACK

Sistem informasi peminjaman dan manajemen inventaris peralatan laboratorium berbasis web.
Proyek Ujian Akhir Semester mata kuliah Pemrograman Berorientasi Objek,
D4 Manajemen Informatika, Fakultas Vokasi, Universitas Negeri Surabaya.

## Anggota Kelompok 1
| Nama | NIM |
|---|---|
| Dafa Prima Nugraha | 25091397133 |
| Jacinda Jihan Rahmadani | 25091397135 |
| Muhammad Faiz Fadhlurrohman | 25091397140 |

## Fitur Utama
- Inventaris bertingkat: kategori, alat, dan unit alat (kode unit dan nomor seri per barang)
- Peminjam: registrasi, login, melihat daftar alat, mengajukan peminjaman, riwayat, nota, dan rekap (PDF)
- Admin: kelola kategori, alat, dan unit; menyetujui atau menolak pengajuan; mencatat pengembalian
  (penuh maupun sebagian) beserta kondisi unit; riwayat dan rekap pengembalian
- Status lab buka/tutup yang diperbarui otomatis di semua halaman
- Hak akses berdasarkan peran (admin dan peminjam)

## Teknologi
PHP 8.2 (berorientasi objek, tanpa framework), MariaDB/MySQL dengan PDO, Bootstrap 5, GSAP, Motion.

## Konsep OOP yang Diterapkan
- **Encapsulation**: atribut `private`/`protected` dan getter (`User`, `Database`)
- **Inheritance**: `Admin` dan `Peminjam` mewarisi `User`; tiga repository mewarisi `BaseRepository`
- **Polymorphism**: method `getRole()`, `getDashboardUrl()`, `getMenu()`, `table()`, dan `primaryKey()` yang di-override
- **Abstraction**: abstract class `User` dan `BaseRepository`; interface `Authenticatable` dan `CrudInterface`
- **Design pattern**: Singleton (`Database`), Factory (`User::fromRow()`), Repository

## Struktur Folder
| Folder | Isi |
|---|---|
| `app/` | Class inti (`core`), interface, model dan repository, helper, konfigurasi |
| `auth/` | Login, registrasi, logout |
| `peminjam/` | Halaman peminjam |
| `admin/` | Halaman admin |
| `api/` | Endpoint JSON status lab |
| `includes/`, `assets/` | Kerangka tampilan, CSS, JavaScript |
| `docs/` | Laporan PDF dan diagram UML |
| `labtrack.sql` | Struktur dan data awal basis data |

## Cara Menjalankan
1. Install XAMPP, lalu jalankan **Apache** dan **MySQL**.
2. Salin folder proyek ke `C:\xampp\htdocs\labtrack-main\labtrack`.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), buat database bernama `labtrack`,
   lalu **Import** berkas `labtrack.sql`.
4. Jika folder proyek ada di lokasi lain, sesuaikan `BASE_URL` pada `app/config/config.php`.
5. Buka `http://localhost/labtrack-main/labtrack/auth/login.php`.

## Akun Uji
- Admin: `adminlab`
- Peminjam: `peminjam01`
- Password: hubungi penyusun

## Dokumentasi
- Laporan lengkap: [Laporan PDF](docs/Kelompok%201%202025D_Laporan%20UAS%20PBO%LABTRACK.pdf)
- Diagram UML dan ERD: folder [`docs/diagram`](docs/diagram)

![Class Diagram](docs/diagram/classd%20labtrack.drawio.png)

## Pembagian Tugas
Kebutuhan dan alur sistem ditentukan bersama; diagram UML disusun bersama.
- **Dafa Prima Nugraha**: modul peminjam dan autentikasi (login, registrasi, hak akses, keamanan form)
- **Jacinda Jihan Rahmadani**: modul admin, repository inti, basis data, perbaikan sistem, dokumentasi pengujian, dan laporan
- **Muhammad Faiz Fadhlurrohman**: antarmuka (CSS, tata letak, animasi JavaScript) dan fitur status lab
