<?php

/**
 * Session: pembungkus $_SESSION agar halaman tidak mengakses $_SESSION secara langsung.
 * Data yang disimpan melalui class ini: user_id dan role (login), csrf_token (keamanan form),
 * serta flash (pesan sekali tampil setelah suatu aksi). Semua method bersifat static.
 */
class Session
{
    // Memulai session dengan pengaturan cookie yang aman
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('LABTRACKSESSID');

        session_set_cookie_params([
            'lifetime' => 0,           // hilang saat browser ditutup
            'path'     => '/',
            'httponly' => true,        // tidak bisa dibaca JavaScript (anti XSS)
            'samesite' => 'Lax',       // mengurangi risiko CSRF
            'secure'   => !empty($_SERVER['HTTPS']), // aktif otomatis kalau pakai HTTPS
        ]);

        ini_set('session.use_strict_mode', '1'); // tolak session ID buatan sendiri
        ini_set('session.use_only_cookies', '1'); // session ID tidak boleh lewat URL

        session_start();
    }

    // Simpan sebuah nilai ke session
    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    // Ambil nilai dari session; jika kuncinya tidak ada, kembalikan nilai $default
    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    // Cek apakah sebuah kunci ada di session
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    // Hapus satu kunci dari session
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    // Dipanggil setelah login berhasil (mencegah session fixation)
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    // Dipanggil saat logout: kosongkan data, hapus cookie, hancurkan session
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
    }

    // Flash message: pesan sekali tampil (untuk notifikasi sukses/gagal)
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    // Ambil pesan flash lalu langsung hapus, sehingga pesan hanya tampil satu kali
    public static function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}