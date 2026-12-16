<?php
// GET  : status lab saat ini (semua pengguna yang login)  -> JSON
// POST : ubah status lab (khusus admin, wajib token CSRF) -> JSON, atau redirect bila tanpa JavaScript
require_once __DIR__ . '/../app/bootstrap.php';

// Mengirim respons JSON dengan kode HTTP tertentu lalu menghentikan skrip. Dipakai oleh semua jalur di bawah
function lab_json(int $kode, array $data): void
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// API hanya untuk pengguna yang sudah login (kode 401 jika belum)
$user = Auth::user();
if (!$user) {
    lab_json(401, ['ok' => false, 'pesan' => 'Silakan login terlebih dahulu.']);
}

// POST = ubah status lab. Urutan pemeriksaan: role admin (403) -> token CSRF (419) -> simpan status (500 jika gagal)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Penanda permintaan dari JavaScript (fetch). Jika tanpa JavaScript, halaman diarahkan kembali setelah menyimpan
    $lewatJs = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    if ($user->getRole() !== 'admin') {
        lab_json(403, ['ok' => false, 'pesan' => 'Hanya admin yang boleh mengubah status lab.']);
    }

    $kirim = $_POST['csrf_token'] ?? '';
    if (!is_string($kirim) || !hash_equals(Csrf::token(), $kirim)) {
        lab_json(419, ['ok' => false, 'pesan' => 'Token keamanan tidak valid. Muat ulang halaman.']);
    }

    $buka = ($_POST['status'] ?? '') === 'buka';

    try {
        LabStatus::set($buka, $user->getId());
    } catch (Throwable $e) {
        lab_json(500, ['ok' => false, 'pesan' => 'Status lab gagal disimpan.']);
    }

    if (!$lewatJs) {
        Session::flash('success', $buka ? 'Lab ditandai sudah buka.' : 'Lab ditandai masih tutup.');
        $asal = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . (strpos($asal, BASE_URL) === 0 ? $asal : url('admin/dashboard.php')));
        exit;
    }
}

// Jalur GET (dan POST lewat JavaScript): kirim status lab terkini sebagai JSON
lab_json(200, ['ok' => true] + LabStatus::get());
