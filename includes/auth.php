<?php
// Include di baris pertama setiap halaman admin: memastikan sesi aktif dan
// pengguna sudah login. Untuk halaman khusus pemilik, panggil wajib_peran().
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/akses.php';

// Permintaan potongan/AJAX tidak boleh menerima halaman HTML login di tengah
// tabel; balas dengan 401 JSON agar app.js melakukan navigasi penuh.
$permintaan_potongan = (($_GET['potongan'] ?? '') !== '')
    || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

// Putuskan sesi, hapus cookie, lalu redirect (atau 401 JSON untuk AJAX).
function akhiri_sesi(string $pesan, bool $potongan): void
{
    global $base;

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    // Sesi baru singkat hanya untuk menitipkan pesan flash ke halaman login.
    session_start();
    session_regenerate_id(true);
    $_SESSION['flash'] = $pesan;

    if ($potongan) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $pesan, 'redirect' => $base . 'auth/login.php']);
        exit;
    }

    http_response_code(302);
    header('Location: ' . $base . 'auth/login.php');
    exit;
}

mulai_sesi();

if (empty($_SESSION['user_id']) && $permintaan_potongan) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Sesi Anda telah berakhir. Silakan login ulang.', 'redirect' => $base . 'auth/login.php']);
    exit;
}

wajib_login();

// Verifikasi status akun pada setiap request: akun yang dinonaktifkan atau
// dihapus saat sesinya masih berjalan langsung diputus.
require_once __DIR__ . '/koneksi.php';
try {
    $stmt = $pdo->prepare('SELECT is_aktif, role AS peran FROM users WHERE id_user = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $akun = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Gagal memeriksa status akun: ' . $e->getMessage());
    akhiri_sesi('Terjadi kesalahan pada basis data. Silakan login ulang.', $permintaan_potongan);
}

if (!$akun || !filter_var($akun['is_aktif'], FILTER_VALIDATE_BOOLEAN)) {
    akhiri_sesi('Akun Anda telah dinonaktifkan. Hubungi pemilik toko.', $permintaan_potongan);
}

// Sinkronkan peran bila pemilik mengubahnya saat sesi berjalan.
if ($akun['peran'] !== ($_SESSION['peran'] ?? null)) {
    $_SESSION['peran'] = $akun['peran'];
}