<?php

require_once __DIR__ . '/User.php';

/**
 * Peminjam: turunan User untuk pengguna biasa yang meminjam alat.
 * Mewarisi atribut dan getter dari User, lalu mengisi tiga abstract method dengan nilai khusus peminjam.
 */
class Peminjam extends User
{
    // Override: role untuk class Peminjam
    public function getRole(): string
    {
        return 'peminjam';
    }

    // Override: setelah login, peminjam diarahkan ke dashboard peminjam
    public function getDashboardUrl(): string
    {
        return url('peminjam/dashboard.php');
    }

    // Override: menu samping khusus peminjam (hanya empat menu), berbeda dengan menu Admin.
    // Inilah contoh polymorphism: pemanggilnya sama ($user->getMenu()), hasilnya bergantung pada class objeknya.
    public function getMenu(): array
    {
        return [
            'Dashboard'      => url('peminjam/dashboard.php'),
            'Daftar Alat'    => url('peminjam/alat.php'),
            'Ajukan Pinjam'  => url('peminjam/ajukan.php'),
            'Riwayat'        => url('peminjam/riwayat.php'),
        ];
    }
}