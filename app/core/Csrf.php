<?php

/**
 * Csrf: perlindungan terhadap serangan Cross-Site Request Forgery pada form POST.
 * Alur: token() membuat token acak yang disimpan di session -> field() menyisipkannya
 * sebagai input hidden di form -> verify() membandingkan token yang dikirim form dengan
 * token di session ketika form disubmit. Jika tidak cocok, permintaan dihentikan.
 */
class Csrf
{
    // Buat token (sekali per session) dan kembalikan
    public static function token(): string
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    // Input hidden untuk ditaruh di dalam <form>
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    // Cek token dari form. Kalau salah, hentikan dengan 419.
    public static function verify(): void
    {
        $kirim = $_POST['csrf_token'] ?? '';

        if (!is_string($kirim) || !hash_equals(self::token(), $kirim)) {
            http_response_code(419);
            exit('Token keamanan tidak valid. Silakan kembali dan muat ulang halaman.');
        }
    }
}