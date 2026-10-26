<?php
// Aturan akses berbasis peran. File ini tidak memulai session sendiri;
// pemanggil harus sudah menjalankan mulai_sesi() (lihat includes/auth.php).
require_once __DIR__ . '/helpers.php';

function peran_sekarang(): string
{
    return (string) ($_SESSION['peran'] ?? '');
}

// Beranda tiap peran, relatif terhadap root proyek.
function beranda(string $peran): string
{
    return 'admin/' . ($peran === 'pemilik' ? 'index.php' : 'cek_harga.php');
}

function wajib_login(): void
{
    global $base;

    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $base . 'auth/login.php');
        exit;
    }
}

// Halaman khusus satu peran: peran lain dipulangkan ke berandanya sendiri
// dengan flash message, bukan halaman 403 buntu.
function wajib_peran(string $peran): void
{
    global $base;

    wajib_login();

    if (peran_sekarang() === $peran) {
        return;
    }

    $_SESSION['flash'] = 'Halaman ini hanya untuk ' . ($peran === 'pemilik' ? 'pemilik toko' : 'penjaga toko') . '.';
    header('Location: ' . $base . beranda(peran_sekarang()));
    exit;
}
