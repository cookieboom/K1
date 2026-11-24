<?php
// Konfigurasi SMTP.
// Salin berkas ini menjadi includes/mailer_config.local.php lalu isi nilainya
// (berkas .local sudah di-.gitignore). Nilai di sini hanya contoh.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'secure' => 'tls',             // 'tls' (587) | 'ssl' (465) | '' (tanpa enkripsi)
    'user' => 'emailkamu@gmail.com',
    'pass' => 'xxxx xxxx xxxx xxxx', // App Password Gmail, bukan password akun
    'from_name' => 'Toko Sembako A1',
    'debug' => 0,                  // 2 = tampilkan percakapan SMTP ke error log
];
