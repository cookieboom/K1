<?php
// Uji regresi UMM-01/UMM-02/AKS-02: header keamanan HTTP, halaman 404, dan
// aturan .htaccess untuk berkas internal. Jalankan: php tests/keamanan_http_test.php

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$root = dirname(__DIR__);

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

function minta(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
    ]);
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

function punya_header(array $respons, string $nama, string $isi): bool
{
    foreach (preg_split('/\r?\n/', $respons['headers']) as $baris) {
        if (stripos($baris, $nama . ':') === 0 && stripos($baris, $isi) !== false) {
            return true;
        }
    }
    return false;
}

try {
    $base = "http://127.0.0.1:$port";
    $login = null;
    for ($i = 0; $i < 40; $i++) {
        // Sebelum server siap, curl_exec gagal dan minta() melempar exception;
        // tangkap di sini agar loop tetap mencoba sampai batas waktu.
        try {
            $login = minta($base . '/auth/login.php');
            if (($login['status'] ?? 0) === 200) {
                break;
            }
        } catch (Throwable $e) {
            $login = null;
        }
        usleep(200000);
    }
    cek(($login['status'] ?? 0) === 200, 'Server uji tidak siap.');

    // 1. Header keamanan dasar pada halaman aplikasi.
    foreach (['login' => $login, '404' => minta($base . '/404.php')] as $nama => $respons) {
        cek(punya_header($respons, 'X-Frame-Options', 'SAMEORIGIN'), "X-Frame-Options tidak ada/keliru pada $nama.");
        cek(punya_header($respons, 'X-Content-Type-Options', 'nosniff'), "X-Content-Type-Options tidak ada/keliru pada $nama.");
        cek(punya_header($respons, 'Referrer-Policy', 'strict-origin-when-cross-origin'), "Referrer-Policy tidak ada/keliru pada $nama.");
        cek(punya_header($respons, 'Content-Security-Policy', "frame-ancestors 'self'"), "CSP frame-ancestors tidak ada pada $nama.");
    }

    // 2. 404.php benar-benar berstatus 404 dan dirender tanpa galat PHP.
    $hilang = minta($base . '/404.php');
    cek($hilang['status'] === 404, '404.php mengembalikan status ' . $hilang['status'] . ', bukan 404.');
    cek(str_contains($hilang['body'], 'Halaman tidak ditemukan'), 'Halaman 404 tidak merender judul galat.');
    foreach (['Fatal error', 'Warning:', 'Notice:', 'Deprecated:'] as $galat) {
        cek(!str_contains($hilang['body'], $galat), "404.php memuat teks galat PHP: $galat");
    }

    // 3. .htaccess memblokir direktori dan ekstensi sensitif.
    $htaccess = (string) file_get_contents($root . '/.htaccess');
    cek(str_contains($htaccess, 'Options -Indexes'), '.htaccess tidak mematikan directory listing.');
    cek(str_contains($htaccess, 'RewriteRule ^(sql|includes|tests|\\.git)(/|$) - [F,L]'), '.htaccess tidak memblokir direktori sql/includes/tests/.git.');
    cek(str_contains($htaccess, 'sql|md|log|env|example'), '.htaccess tidak memblokir ekstensi .sql/.md/.log/.env/.example.');
    cek(str_contains($htaccess, 'ErrorDocument 404 /404.php'), '.htaccess tidak mengarahkan 404 ke 404.php.');
} finally {
    foreach ($pipa as $p) {
        @fclose($p);
    }
    proc_terminate($server);
    proc_close($server);
}

echo "OK: header keamanan, 404, dan .htaccess\n";