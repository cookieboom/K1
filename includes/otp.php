<?php
// Logika verifikasi kode OTP 6 digit reset password. Dipisah dari handler HTTP
// agar bisa diuji tanpa sesi/server: lihat tests/otp_test.php.
const OTP_TTL = 600;              // 10 menit
const OTP_MAKS_PERCOBAAN = 5;

// Nilai balik: 'ok' | 'kedaluwarsa' | 'percobaan' | 'format' | 'salah'.
// Urutan pengecekan disengaja: kode kedaluwarsa tidak boleh menambah percobaan.
function otp_status(array $reset, string $kode, int $sekarang): string
{
    if (($reset['expires_at'] ?? 0) < $sekarang) {
        return 'kedaluwarsa';
    }
    if (($reset['attempts'] ?? 0) >= OTP_MAKS_PERCOBAAN) {
        return 'percobaan';
    }
    if (!preg_match('/^\d{6}$/', $kode)) {
        return 'format';
    }
    // password_verify() membandingkan hash secara constant-time (setara
    // hash_equals()). Kode asli tidak pernah disimpan, hanya hash-nya.
    if (!password_verify($kode, (string) ($reset['kode_hash'] ?? ''))) {
        return 'salah';
    }
    return 'ok';
}
