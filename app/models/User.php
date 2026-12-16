<?php

require_once __DIR__ . '/../interfaces/Authenticatable.php';

// Abstract class: tidak boleh dibuat langsung (new User() akan error)
/**
 * User: class induk untuk semua pengguna (Admin dan Peminjam).
 * Identitas dasar disimpan sebagai atribut private (encapsulation). Perilaku yang berbeda per role
 * (role, dashboard, menu) tidak ditulis di sini, tetapi diwajibkan lewat abstract method sehingga
 * setiap class turunan mengisinya sendiri (polymorphism).
 */
abstract class User implements Authenticatable
{
    // Encapsulation: properti private, diakses lewat getter
    private int $idUser;
    private string $nama;
    private string $username;

    // Constructor mengisi identitas sekali saja. Tidak ada setter, sehingga identitas tidak bisa diubah dari luar
    public function __construct(int $idUser, string $nama, string $username)
    {
        $this->idUser   = $idUser;
        $this->nama     = $nama;
        $this->username = $username;
    }

    // Getter (method yang boleh dipakai dari luar)
    public function getId(): int
    {
        return $this->idUser;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    // Abstract method: tidak ada isinya di sini, WAJIB diisi oleh class turunan
    // Role pengguna: 'admin' atau 'peminjam'
    abstract public function getRole(): string;
    // URL dashboard tujuan setelah login
    abstract public function getDashboardUrl(): string;
    // Menu samping sesuai role (dipanggil oleh includes/header.php)
    abstract public function getMenu(): array;

    // Factory: membuat objek Admin atau Peminjam sesuai role dari database
    // Alur: baca kolom role dari baris hasil query -> buat objek Admin atau Peminjam.
    // Jika role tidak dikenal, lempar InvalidArgumentException.
    public static function fromRow(array $row): User
    {
        switch ($row['role']) {
            case 'admin':
                return new Admin((int)$row['id_user'], $row['nama'], $row['username']);
            case 'peminjam':
                return new Peminjam((int)$row['id_user'], $row['nama'], $row['username']);
            default:
                throw new InvalidArgumentException('Role tidak dikenali.');
        }
    }
}