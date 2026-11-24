<?php
// Satu pintu untuk memulai session: flag cookie + opsi "Ingat saya".
// Harus dipanggil sebelum output apa pun (session_set_cookie_params wajib
// dijalankan sebelum session_start).
function mulai_sesi(bool $ingat = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // "Ingat saya" = 30 hari. Cookie sesi yang sudah ada menandakan sesi
    // sebelumnya mungkin berasal dari "Ingat saya", jadi durasinya dipertahankan
    // agar data sesi di server tidak di-garbage-collect lebih cepat dari cookie.
    $durasi_ingat = 60 * 60 * 24 * 30;
    $lanjut = $ingat || isset($_COOKIE[session_name()]);

    // Semua pengaturan session harus sebelum session_start: PHP menolak
    // ini_set/session_set_cookie_params saat status sudah ACTIVE.
    if (session_status() === PHP_SESSION_NONE) {
        if ($lanjut) {
            ini_set('session.gc_maxlifetime', (string) $durasi_ingat);
        }

        session_set_cookie_params([
            'lifetime' => $lanjut ? $durasi_ingat : 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);

        session_start();
    }

    if ($ingat) {
        $_SESSION['_ingat_saya'] = true;
    }

    // Sliding expiration: setiap aktivitas memperbarui masa aktif cookie 30 hari
    // sejak request terakhir. gc_maxlifetime tidak diubah di sini karena sesi
    // sudah aktif.
    if (!empty($_SESSION['_ingat_saya'])) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + $durasi_ingat,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
    }
}
