<?php

require_once __DIR__ . '/User.php';

// Inheritance: Admin mewarisi semua milik User
class Admin extends User
{
    // Override: role untuk class Admin
    public function getRole(): string
    {
        return 'admin';
    }

    // Override: setelah login, admin diarahkan ke dashboard admin
    public function getDashboardUrl(): string
    {
        return url('admin/dashboard.php');
    }

    // Override: menu samping khusus admin (kelola data master, pengajuan, pengembalian).
    // Dipanggil header.php tanpa memeriksa role, karena method ini sudah menyesuaikan diri (polymorphism).
    public function getMenu(): array
    {
        return [
            'Dashboard'    => url('admin/dashboard.php'),
            'Kategori'     => url('admin/kategori.php'),
            'Alat'         => url('admin/alat.php'),
            'Unit Alat'    => url('admin/unit.php'),
            'Pengajuan'    => url('admin/peminjaman.php'),
            'Pengembalian' => url('admin/pengembalian.php'),
            'Riwayat Kembali' => url('admin/riwayat_pengembalian.php'),
        ];
    }
}