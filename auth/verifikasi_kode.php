<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/akses.php';
require_once __DIR__ . '/../includes/otp.php';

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

$reset = $_SESSION['reset_login'] ?? null;
$kode = trim((string) ($_POST['kode'] ?? ''));

if (!is_array($reset)) {
    jawab(400, false, 'Belum ada permintaan kode. Silakan minta kode baru.');
}

$hasil = otp_status($reset, $kode, time());

if ($hasil === 'kedaluwarsa') {
    unset($_SESSION['reset_login']);
    jawab(400, false, 'Kode kedaluwarsa. Silakan minta kode baru.');
}
if ($hasil === 'percobaan') {
    unset($_SESSION['reset_login']);
    jawab(429, false, 'Terlalu banyak percobaan. Silakan minta kode baru.');
}
if ($hasil !== 'ok') {
    $_SESSION['reset_login']['attempts'] = ($reset['attempts'] ?? 0) + 1;
    jawab(422, false, $hasil === 'format' ? 'Kode harus 6 digit angka.' : 'Kode verifikasi salah.');
}

$stmt = $pdo->prepare('SELECT id_user, nama, role, sesi_jaga, is_aktif FROM users WHERE id_user = ?');
$stmt->execute([(int) $reset['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || !in_array($user['is_aktif'], [true, 1, '1', 't', 'true'], true)) {
    unset($_SESSION['reset_login']);
    jawab(403, false, 'Akun tidak tersedia atau dinonaktifkan.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id_user'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['peran'] = $user['role'];
$_SESSION['sesi_jaga'] = $user['sesi_jaga'];
unset($_SESSION['reset_login'], $_SESSION['flash']);
$pdo->prepare('UPDATE users SET last_login = NOW() WHERE id_user = ?')->execute([$user['id_user']]);

$tujuan = '../' . beranda($user['role']);
if ($user['role'] === 'pemilik') {
    $_SESSION['wajib_ganti_password'] = true;
    $tujuan = '../admin/pengguna.php?reset=' . (int) $user['id_user'] . '#panel';
}
jawab(200, true, 'Kode terverifikasi.', ['redirect' => $tujuan]);
