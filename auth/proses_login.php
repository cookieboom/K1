<?php
require_once __DIR__ . '/../includes/session.php';
mulai_sesi(isset($_POST['ingat']));
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/koneksi.php';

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

$stmt = $pdo->prepare('SELECT id_user, nama, password, role, sesi_jaga, is_aktif FROM users WHERE username = ?');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Pesan disamakan untuk username tidak ada dan password salah, supaya tidak
// bisa dipakai menebak username mana yang terdaftar.
if (!$user || !password_verify($password, $user['password'])) {
    gagal('Username atau password salah.');
}

if (!filter_var($user['is_aktif'], FILTER_VALIDATE_BOOLEAN)) {
    gagal('Akun ini dinonaktifkan. Hubungi pemilik toko.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id_user'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['peran'] = $user['role'];
$_SESSION['sesi_jaga'] = $user['sesi_jaga'];
unset($_SESSION['flash']);

$pdo->prepare('UPDATE users SET last_login = NOW() WHERE id_user = ?')->execute([$user['id_user']]);

// Cek Harga belum ada; penjaga sementara diarahkan ke Barang Masuk.
header('Location: ' . ($user['role'] === 'pemilik' ? '../admin/index.php' : '../admin/barang_masuk.php'));
exit;
