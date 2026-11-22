<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}
csrf_verify();
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Masukkan alamat email yang valid.']);
    exit;
}

$stmt = $pdo->prepare('SELECT id_user, nama, role, sesi_jaga, is_aktif FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || !in_array($user['is_aktif'], [true, 1, '1', 't', 'true'], true)) {
    // Pesan generik agar alamat email terdaftar tidak dapat ditebak.
    http_response_code(200);
    echo json_encode(['ok' => true, 'message' => 'Jika email terdaftar dan aktif, kode verifikasi akan dikirim.']);
    exit;
}

$kode = (string) random_int(100000, 999999);
try {
    kirim_kode_verifikasi($email, $kode);
} catch (Throwable $e) {
    error_log('Gagal mengirim kode verifikasi: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Kode belum dapat dikirim. Periksa konfigurasi SMTP lalu coba lagi.']);
    exit;
}

$_SESSION['reset_login'] = [
    'user_id' => (int) $user['id_user'],
    'nama' => $user['nama'],
    'peran' => $user['role'],
    'sesi_jaga' => $user['sesi_jaga'],
    'kode_hash' => password_hash($kode, PASSWORD_DEFAULT),
    'expires_at' => time() + 600,
    'attempts' => 0,
];
echo json_encode(['ok' => true, 'message' => 'Kode verifikasi telah dikirim jika email terdaftar dan aktif.']);
