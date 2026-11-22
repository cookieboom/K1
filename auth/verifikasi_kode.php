<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/akses.php';

header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}
csrf_verify();
$reset = $_SESSION['reset_login'] ?? null;
$kode = trim((string) ($_POST['kode'] ?? ''));
if (!is_array($reset) || ($reset['expires_at'] ?? 0) < time()) {
    unset($_SESSION['reset_login']);
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Kode kedaluwarsa. Silakan minta kode baru.']);
    exit;
}
if (($reset['attempts'] ?? 0) >= 5) {
    unset($_SESSION['reset_login']);
    http_response_code(429);
    echo json_encode(['ok' => false, 'message' => 'Terlalu banyak percobaan. Silakan minta kode baru.']);
    exit;
}
if (!preg_match('/^\d{6}$/', $kode) || !password_verify($kode, $reset['kode_hash'])) {
    $_SESSION['reset_login']['attempts']++;
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Kode verifikasi salah.']);
    exit;
}

$stmt = $pdo->prepare('SELECT id_user, nama, role, sesi_jaga, is_aktif FROM users WHERE id_user = ?');
$stmt->execute([(int) $reset['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || !in_array($user['is_aktif'], [true, 1, '1', 't', 'true'], true)) {
    unset($_SESSION['reset_login']);
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Akun tidak tersedia atau dinonaktifkan.']);
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id_user'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['peran'] = $user['role'];
$_SESSION['sesi_jaga'] = $user['sesi_jaga'];
unset($_SESSION['reset_login'], $_SESSION['flash']);
$pdo->prepare('UPDATE users SET last_login = NOW() WHERE id_user = ?')->execute([$user['id_user']]);
echo json_encode(['ok' => true, 'redirect' => '../' . beranda($user['role'])]);
