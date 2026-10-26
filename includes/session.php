<?php
// Satu pintu untuk memulai session: flag cookie + opsi "Ingat saya".
// Harus dipanggil sebelum output apa pun (session_set_cookie_params wajib
// dijalankan sebelum session_start).
function mulai_sesi(bool $ingat = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => $ingat ? 60 * 60 * 24 * 30 : 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);

    session_start();
}
