<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi(isset($_POST['ingat']));
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/akses.php';
require_once __DIR__ . '/../includes/login_limit.php';

function gagal(string $pesan): void
{
    $_SESSION['flash'] = $pesan;
    header('Location: login.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: login.php');
    exit;
}

csrf_verify();

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    gagal('Username dan password wajib diisi.');
}

// Tolak sebelum query/password_verify selama masa kunci masih berlaku.
$kunci = login_limit_kunci($username, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$sisa = login_limit_sisa($kunci, time());
if ($sisa > 0) {
    gagal('Terlalu banyak percobaan login gagal. Coba lagi dalam ' . (int) ceil($sisa / 60) . ' menit.');
}

$stmt = $pdo->prepare('SELECT id_user, nama, password, role, sesi_jaga, is_aktif FROM users WHERE LOWER(username) = LOWER(?)');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Pesan disamakan untuk username tidak ada dan password salah, supaya tidak
// bisa dipakai menebak username mana yang terdaftar.
if (!$user || !password_verify($password, $user['password'])) {
    $terkunci = login_limit_gagal($kunci, time());
    if ($terkunci > 0) {
        gagal('Terlalu banyak percobaan login gagal. Coba lagi dalam ' . (int) ceil($terkunci / 60) . ' menit.');
    }
    gagal('Username atau password salah.');
}

if (!filter_var($user['is_aktif'], FILTER_VALIDATE_BOOLEAN)) {
    gagal('Akun ini dinonaktifkan. Hubungi pemilik toko.');
}

login_limit_reset($kunci);

// Flag eksplisit: login tanpa centang "Ingat saya" tidak boleh mewarisi sesi
// persisten dari percobaan sebelumnya.
if (isset($_POST['ingat'])) {
    $_SESSION['_ingat_saya'] = true;
} else {
    unset($_SESSION['_ingat_saya']);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id_user'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['peran'] = $user['role'];
$_SESSION['sesi_jaga'] = $user['sesi_jaga'];
unset($_SESSION['flash']);

$pdo->prepare('UPDATE users SET last_login = NOW() WHERE id_user = ?')->execute([$user['id_user']]);

header('Location: ' . $base . beranda($user['role']));
exit;
