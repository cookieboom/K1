<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json; charset=utf-8');

function jawab(int $status, bool $ok, string $pesan, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'message' => $pesan], $extra));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jawab(405, false, 'Metode tidak diizinkan.');
}
csrf_verify();

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jawab(422, false, 'Masukkan alamat email yang valid.');
}

// Cooldown 60 detik untuk alamat yang sama, agar tombol "Kirim ulang" tidak
// bisa dipakai membanjiri SMTP. Dicatat per-alamat (bukan per-IP) karena
// endpoint ini membutuhkan email akun yang terdaftar.
$terakhir = (int) ($_SESSION['reset_kirim_terakhir'][$email] ?? 0);
if (time() - $terakhir < 60) {
    jawab(429, false, 'Tunggu ' . (60 - (time() - $terakhir)) . ' detik sebelum minta kode lagi.');
}

$stmt = $pdo->prepare('SELECT id_user, nama, role, sesi_jaga, is_aktif FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || !in_array($user['is_aktif'], [true, 1, '1', 't', 'true'], true)) {
    // Pesan generik agar alamat terdaftar tidak dapat ditebak.
    jawab(200, true, 'Jika email terdaftar dan aktif, kode verifikasi akan dikirim.');
}

$_SESSION['reset_kirim_terakhir'][$email] = time();

$kode = (string) random_int(100000, 999999);
try {
    kirim_kode_verifikasi($email, $kode);
} catch (Throwable $e) {
    unset($_SESSION['reset_kirim_terakhir'][$email]);
    error_log('Gagal mengirim kode verifikasi: ' . $e->getMessage());
    jawab(500, false, 'Kode belum dapat dikirim. Periksa konfigurasi SMTP lalu coba lagi.');
}

$_SESSION['reset_login'] = [
    'user_id' => (int) $user['id_user'],
    'nama' => $user['nama'],
    'kode_hash' => password_hash($kode, PASSWORD_DEFAULT),
    'expires_at' => time() + OTP_TTL,
    'attempts' => 0,
];
jawab(200, true, 'Kode verifikasi telah dikirim ke ' . $email . '.');
