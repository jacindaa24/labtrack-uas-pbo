<?php
// Halaman: Logout. Menghapus session lewat Auth::logout() lalu kembali ke halaman login.
require_once __DIR__ . '/../app/bootstrap.php';

Auth::logout();
redirect('auth/login.php');