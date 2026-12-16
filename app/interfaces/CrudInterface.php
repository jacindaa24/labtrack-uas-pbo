<?php

// Kontrak: semua repository CRUD wajib punya method ini
interface CrudInterface
{
    // Ambil semua data (class turunan boleh menambah parameter filter yang opsional)
    public function all(): array;
    // Ambil satu baris berdasarkan primary key; null jika tidak ditemukan
    public function find(int $id): ?array;
    // Tambah data baru dan kembalikan ID baris yang dibuat
    public function create(array $data): int;
    // Ubah data berdasarkan ID; true jika berhasil
    public function update(int $id, array $data): bool;
    // Hapus data berdasarkan ID; true jika berhasil
    public function delete(int $id): bool;
}