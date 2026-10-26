<?php
// Include di baris pertama setiap halaman admin: memastikan sesi aktif dan
// pengguna sudah login. Untuk halaman khusus pemilik, panggil wajib_peran().
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/akses.php';

mulai_sesi();
wajib_login();
