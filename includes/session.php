<?php
// Satu pintu untuk memulai session: flag cookie + opsi "Ingat saya".
// Harus dipanggil sebelum output apa pun (session_set_cookie_params wajib
// dijalankan sebelum session_start).
function mulai_sesi(bool $ingat = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Header keamanan standar untuk semua respons PHP. Dikirim di sini karena
    // mulai_sesi() dipanggil paling awal oleh halaman publik, admin, auth, dan
    // 404.php. Halaman yang mengirim CSP sendiri menggantikan header ini
    // (PHP header() menimpa nama yang sama), jadi keduanya juga memuat
    // frame-ancestors 'self'.
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: frame-ancestors 'self';");
    }

    $durasi_ingat = 60 * 60 * 24 * 30;
    $opsi = [
        'lifetime' => $ingat ? $durasi_ingat : 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ];

    // Hanya opsi eksplisit "Ingat saya" yang membuat cookie persisten.
    // Keberadaan cookie sesi tidak boleh dipakai sebagai petunjuk: halaman
    // login juga membuat cookie sementara (lifetime 0) untuk token CSRF,
    // sehingga menebaknya di sini membuat cookie 30 hari tanpa centang.
    session_set_cookie_params($opsi);

    // Flag sesi baru terbaca setelah session_start, sedangkan gc_maxlifetime
    // tidak bisa diubah setelahnya. Naikkan retensi server bila sesi mungkin
    // "Ingat saya" agar data tidak dibersihkan lebih cepat dari cookie-nya;
    // cookie tetap sesi biasa selama flag tidak diset.
    if ($ingat || isset($_COOKIE[session_name()])) {
        ini_set('session.gc_maxlifetime', (string) $durasi_ingat);
    }

    session_start();

    if ($ingat) {
        $_SESSION['_ingat_saya'] = true;
    }

    // Sliding expiration: sesi "Ingat saya" yang sudah berjalan menerbitkan
    // ulang cookie 30 hari pada setiap request.
    if (!empty($_SESSION['_ingat_saya'])) {
        setcookie(session_name(), session_id(), [
            'expires' => time() + $durasi_ingat,
            'path' => $opsi['path'],
            'httponly' => $opsi['httponly'],
            'samesite' => $opsi['samesite'],
            'secure' => $opsi['secure'],
        ]);
    }
}