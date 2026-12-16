<?php

// Interface = "kontrak": class yang implement WAJIB punya method-method ini
interface Authenticatable
{
    // ID pengguna (kolom id_user)
    public function getId(): int;
    // Role pengguna: 'admin' atau 'peminjam'
    public function getRole(): string;
    // URL dashboard tujuan pengguna setelah login (berbeda untuk tiap role)
    public function getDashboardUrl(): string;
    // Menu samping sesuai role, berupa pasangan label => URL
    public function getMenu(): array;
}