<?php
// Uji regresi AUT-10: rate limiting login per kombinasi username + IP.
// Setelah 5 kegagalan berturut-turut, password benar pun ditolak sampai kunci
// habis; login sukses sebelum batas mereset penghitung.

// Mode anak: satu request POST ke handler login nyata (handler selalu exit).
if (($argv[1] ?? '') === 'login') {
    require_once __DIR__ . '/../includes/session.php';
    session_id($argv[2]);
    mulai_sesi();

    $berkas = $argv[3];
    register_shutdown_function(static function () use ($berkas): void {
        $body = '';
        while (ob_get_level() > 0) {
            $body = ob_get_clean() . $body;
        }
        file_put_contents($berkas, json_encode([
            'status' => http_response_code(),
            'user_id' => $_SESSION['user_id'] ?? null,
            'flash' => $_SESSION['flash'] ?? null,
            'body' => $body,
        ]));
    });

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR'] = $argv[6];
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../auth/proses_login.php';
    $_SESSION['csrf_token'] = 'uji';
    $_POST = ['csrf_token' => 'uji', 'username' => $argv[4], 'password' => $argv[5]];

    ob_start();
    require_once __DIR__ . '/../auth/proses_login.php';
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/login_limit.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function jalankan_login(string $username, string $password, string $ip): array
{
    $berkas = tempnam(sys_get_temp_dir(), 'login_uji_');
    $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
        . ' login ' . escapeshellarg(bin2hex(random_bytes(13)))
        . ' ' . escapeshellarg($berkas)
        . ' ' . escapeshellarg($username) . ' ' . escapeshellarg($password)
        . ' ' . escapeshellarg($ip);
    $keluaran = (string) shell_exec($perintah);
    $isi = is_file($berkas) ? (string) file_get_contents($berkas) : '';
    @unlink($berkas);

    $hasil = json_decode($isi, true);
    cek(is_array($hasil), 'Proses login gagal. Output: ' . $isi . ' | stdout: ' . $keluaran);
    return $hasil;
}

function cek_pesan_kunci(array $hasil, string $konteks): void
{
    cek(($hasil['user_id'] ?? null) === null, "$konteks: login tidak boleh berhasil.");
    cek(
        is_string($hasil['flash'] ?? null)
        && str_contains($hasil['flash'], 'Terlalu banyak percobaan login gagal')
        && preg_match('/Coba lagi dalam \d+ menit\./', $hasil['flash']) === 1,
        "$konteks: pesan kunci tidak sesuai (" . ($hasil['flash'] ?? 'null') . ').'
    );
}

$username = 'uji_limit_' . bin2hex(random_bytes(4));
$stmt = $pdo->prepare(
    "INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
     VALUES ('Uji Rate Limit', ?, ?, 'penjaga', 'pagi', TRUE) RETURNING id_user"
);
$stmt->execute([$username, password_hash('rahasia123', PASSWORD_DEFAULT)]);
$id = (int) $stmt->fetchColumn();

$ip1 = '203.0.113.10';
$ip2 = '203.0.113.11';
$kunci1 = login_limit_kunci($username, $ip1);
$kunci2 = login_limit_kunci($username, $ip2);

try {
    // 1. Lima kegagalan berturut-turut: kegagalan ke-5 sudah mengaktifkan kunci.
    login_limit_reset($kunci1);
    for ($i = 1; $i <= 5; $i++) {
        $hasil = jalankan_login($username, 'password-salah', $ip1);
        cek(($hasil['user_id'] ?? null) === null, "Kegagalan ke-$i tidak boleh login.");
        if ($i < 5) {
            cek(str_contains((string) ($hasil['flash'] ?? ''), 'Username atau password salah.'), "Kegagalan ke-$i tidak memakai pesan galat umum.");
        } else {
            cek_pesan_kunci($hasil, 'Kegagalan ke-5');
        }
    }
    cek(login_limit_sisa($kunci1, time()) > 0, 'Penghitung harus terkunci setelah 5 kegagalan.');

    // 2. Percobaan ke-6 dengan password benar tetap ditolak selama kunci aktif.
    $benar = jalankan_login($username, 'rahasia123', $ip1);
    cek_pesan_kunci($benar, 'Percobaan ke-6 dengan password benar');

    // 3. Login sukses sebelum batas mereset penghitung untuk kunci tersebut.
    login_limit_reset($kunci2);
    for ($i = 1; $i <= 2; $i++) {
        $hasil = jalankan_login($username, 'password-salah', $ip2);
        cek(str_contains((string) ($hasil['flash'] ?? ''), 'Username atau password salah.'), "Percobaan awal ke-$i pada IP kedua tidak memakai pesan galat umum.");
    }
    $ok = jalankan_login($username, 'rahasia123', $ip2);
    cek(($ok['user_id'] ?? null) === $id, 'Login benar sebelum batas harus berhasil.');
    cek(($ok['flash'] ?? null) === null, 'Login sukses tidak boleh menyisakan flash galat.');

    for ($i = 1; $i <= 3; $i++) {
        $hasil = jalankan_login($username, 'password-salah', $ip2);
        cek(str_contains((string) ($hasil['flash'] ?? ''), 'Username atau password salah.'), "Kegagalan pasca-sukses ke-$i menandakan penghitung tidak direset.");
    }
    cek(login_limit_sisa($kunci2, time()) === 0, 'Penghitung gagal harus reset setelah login sukses.');
} finally {
    $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id]);
    login_limit_reset($kunci1);
    login_limit_reset($kunci2);
    $berkas = login_limit_file();
    if (is_file($berkas) && trim((string) file_get_contents($berkas)) === '{}') {
        @unlink($berkas);
    }
}

echo "OK: rate limit login\n";