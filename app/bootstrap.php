<?php

// bootstrap.php: titik masuk semua halaman.
// Setiap halaman memanggil file ini lebih dulu supaya konfigurasi, helper, interface,
// class, dan session sudah siap dipakai. Urutan pemuatan penting: bagian dasar
// (konfigurasi, helper, koneksi, session, CSRF) dahulu, lalu interface, lalu class yang memakainya.
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/Csrf.php';

// Interface dimuat sebelum class yang mengimplementasikannya
require_once __DIR__ . '/interfaces/Authenticatable.php';
require_once __DIR__ . '/interfaces/CrudInterface.php';
// Model dan repository (User dimuat sebelum Admin dan Peminjam karena keduanya mewarisinya)
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Admin.php';
require_once __DIR__ . '/models/Peminjam.php';
require_once __DIR__ . '/models/UserRepository.php';
require_once __DIR__ . '/models/BaseRepository.php';
require_once __DIR__ . '/models/KategoriRepository.php';
require_once __DIR__ . '/models/AlatRepository.php';
require_once __DIR__ . '/models/UnitRepository.php';
require_once __DIR__ . '/models/PeminjamanRepository.php';
require_once __DIR__ . '/models/PengembalianRepository.php';
require_once __DIR__ . '/models/LabStatus.php';
// Auth dan Guard dimuat terakhir karena memakai UserRepository, User, dan Session
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Guard.php';

// Mulai session satu kali di sini, sehingga seluruh halaman otomatis memiliki session
Session::start();