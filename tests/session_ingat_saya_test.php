<?php
// Uji regresi AUT-20: durasi cookie sesi "Ingat saya".
// Login tanpa centang harus tetap cookie sesi biasa (lifetime 0) walau sudah
// ada cookie sesi sementara dari halaman login; dengan centang baru 30 hari.

require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/login_limit.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$root = dirname(__DIR__);

// Port kosong: ikat lalu lepas agar server uji tidak bentrok.
$soket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
cek($soket !== false, 'Gagal mencari port kosong: ' . $errstr);
$alamat = (string) stream_socket_get_name($soket, false);
fclose($soket);
$port = (int) substr($alamat, strrpos($alamat, ':') + 1);

$server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root], [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
], $pipa, $root);
cek(is_resource($server), 'Server uji gagal dijalankan.');

// Header respons dipisah dari body agar Set-Cookie bisa diperiksa.
function minta(string $url, string $jar, ?array $post = null): array
{
    $ch = curl_init($url);
    $opsi = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_COOKIEJAR => $jar,
    ];
    if ($post !== null) {
        $opsi[CURLOPT_POST] = true;
        $opsi[CURLOPT_POSTFIELDS] = http_build_query($post);
    }
    curl_setopt_array($ch, $opsi);
    $mentah = curl_exec($ch);
    cek(is_string($mentah), 'Permintaan HTTP gagal: ' . curl_error($ch));
    $ukuran = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $hasil = [
        'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
        'headers' => substr($mentah, 0, $ukuran),
        'body' => substr($mentah, $ukuran),
    ];
    curl_close($ch);
    return $hasil;
}

// Semua Set-Cookie untuk cookie sesi pada satu respons.
function cookie_sesi(array $respons): array
{
    $hasil = [];
    foreach (preg_split('/\r?\n/', $respons['headers']) as $baris) {
        if (stripos($baris, 'Set-Cookie:') === 0 && str_contains($baris, 'PHPSESSID=')) {
            $hasil[] = $baris;
        }
    }
    return $hasil;
}

function persisten(string $cookie): bool
{
    return preg_match('/(?:max-age|expires)=/i', $cookie) === 1;
}

function login(string $base, string $jar, string $username, bool $ingat): array
{
    $halaman = minta($base . '/auth/login.php', $jar);
    cek($halaman['status'] === 200, 'Halaman login tidak terbuka.');
    cek(preg_match('/name="csrf_token" value="([^"]+)"/', $halaman['body'], $cocok) === 1, 'Token CSRF tidak ditemukan.');
    $data = ['csrf_token' => $cocok[1], 'username' => $username, 'password' => 'rahasia123'];
    if ($ingat) {
        $data['ingat'] = '1';
    }
    $respons = minta($base . '/auth/proses_login.php', $jar, $data);
    cek($respons['status'] === 302, 'Login tidak dialihkan: status ' . $respons['status']);
    return $respons;
}

$username = 'uji_ingat_' . bin2hex(random_bytes(4));
$stmt = $pdo->prepare(
    "INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
     VALUES ('Uji Ingat Saya', ?, ?, 'penjaga', 'pagi', TRUE) RETURNING id_user"
);
$stmt->execute([$username, password_hash('rahasia123', PASSWORD_DEFAULT)]);

$base = "http://127.0.0.1:$port";
$jarA = tempnam(sys_get_temp_dir(), 'jar_a_');
$jarB = tempnam(sys_get_temp_dir(), 'jar_b_');
@unlink($jarA); // biarkan curl membuat berkas jar baru
@unlink($jarB);

try {
    $siap = false;
    for ($i = 0; $i < 40; $i++) {
        $probe = @minta($base . '/auth/login.php', $jarA);
        if (($probe['status'] ?? 0) === 200) {
            $siap = true;
            break;
        }
        usleep(200000);
    }
    cek($siap, 'Server uji tidak siap.');
    @unlink($jarA);

    // 1. Login tanpa "Ingat saya" walau sudah ada cookie sesi dari halaman
    //    login: cookie harus tetap session cookie (tanpa Max-Age/Expires).
    $masuk = login($base, $jarA, $username, false);
    $cookie = cookie_sesi($masuk);
    cek($cookie !== [], 'Login tanpa "Ingat saya" tidak mengirim cookie sesi.');
    foreach ($cookie as $baris) {
        cek(!persisten($baris), 'Cookie sesi login tanpa "Ingat saya" menjadi persisten: ' . $baris);
    }

    // 2. Request berikutnya tetap session cookie (tidak naik jadi 30 hari).
    $lanjut = minta($base . '/admin/cek_harga.php', $jarA);
    cek($lanjut['status'] === 200, 'Sesi tanpa "Ingat saya" tidak valid setelah login.');
    foreach (cookie_sesi($lanjut) as $baris) {
        cek(!persisten($baris), 'Request berikutnya tanpa "Ingat saya" menerbitkan cookie persisten: ' . $baris);
    }

    // 3. Login dengan "Ingat saya": cookie 30 hari dan tetap persisten pada
    //    request berikutnya (sliding expiration memperbarui Max-Age).
    $masuk = login($base, $jarB, $username, true);
    $cookie = cookie_sesi($masuk);
    cek($cookie !== [], 'Login dengan "Ingat saya" tidak mengirim cookie sesi.');
    cek(str_contains(strtolower(end($cookie)), 'max-age=2592000'), 'Cookie "Ingat saya" bukan 30 hari: ' . end($cookie));

    $lanjut = minta($base . '/admin/cek_harga.php', $jarB);
    cek($lanjut['status'] === 200, 'Sesi "Ingat saya" tidak valid setelah login.');
    $cookie = cookie_sesi($lanjut);
    cek($cookie !== [], 'Request berikutnya tidak memperbarui cookie "Ingat saya".');
    cek(str_contains(strtolower(end($cookie)), 'max-age=2592000'), 'Cookie "Ingat saya" tidak bertahan 30 hari: ' . end($cookie));
} finally {
    $pdo->prepare('DELETE FROM users WHERE username = ?')->execute([$username]);
    login_limit_reset(login_limit_kunci($username, '127.0.0.1'));
    @unlink($jarA);
    @unlink($jarB);
    foreach ($pipa as $p) {
        @fclose($p);
    }
    proc_terminate($server);
    proc_close($server);
}

echo "OK: durasi cookie \"Ingat saya\"\n";