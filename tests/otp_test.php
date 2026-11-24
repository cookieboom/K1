<?php
// Cek logika verifikasi OTP 6 digit. Jalankan: php tests/otp_test.php
require __DIR__ . '/../includes/otp.php';

$now = time();
$kode = '123456';
$dasar = [
    'kode_hash' => password_hash($kode, PASSWORD_DEFAULT),
    'expires_at' => $now + OTP_TTL,
    'attempts' => 0,
];

$cek = function (string $nama, bool $lolos): void {
    if (!$lolos) {
        fwrite(STDERR, "GAGAL: $nama\n");
        exit(1);
    }
    echo "ok: $nama\n";
};

$cek('kode benar diterima', otp_status($dasar, $kode, $now) === 'ok');
$cek('kode salah ditolak', otp_status($dasar, '000000', $now) === 'salah');
$cek('bukan 6 digit ditolak', otp_status($dasar, '12ab', $now) === 'format');
$cek('kode kosong ditolak', otp_status($dasar, '', $now) === 'format');
$cek('kode kedaluwarsa ditolak', otp_status($dasar, $kode, $now + OTP_TTL + 1) === 'kedaluwarsa');
$cek('percobaan habis diblokir', otp_status(['kode_hash' => $dasar['kode_hash'], 'expires_at' => $dasar['expires_at'], 'attempts' => OTP_MAKS_PERCOBAAN], $kode, $now) === 'percobaan');
$cek('kedaluwarsa menang atas percobaan habis', otp_status(['kode_hash' => $dasar['kode_hash'], 'expires_at' => $now - 1, 'attempts' => 99], $kode, $now) === 'kedaluwarsa');

echo "OK: verifikasi OTP\n";
