<?php
// Fallback lama untuk pengembangan lokal. Utamakan Environment Variables
// (SMTP_*) atau berkas .env di root proyek; nilai di sini hanya dipakai bila
// variabel lingkungan tidak diisi. Berkas ini sengaja berisi placeholder.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'secure' => 'tls',             // 'tls' (587) | 'ssl' (465) | '' (tanpa enkripsi)
    'user' => 'emailkamu@gmail.com',
    'pass' => 'xxxx xxxx xxxx xxxx', // App Password Gmail, bukan password akun
    'from_email' => '',            // kosong = ikut 'user'
    'from_name' => 'Toko Sembako A1',
    'debug' => 0,                  // 2 = tampilkan percakapan SMTP ke error log
];