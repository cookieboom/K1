<?php
// Uji konfigurasi deploy Vercel: vercel.json, .vercelignore, dan deteksi HTTPS.
// Jalankan: php tests/vercel_config_test.php (tidak butuh DB/network).
require_once __DIR__ . '/../includes/session.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$root = dirname(__DIR__);

// 1. JSON valid dan tidak mencampur functions dengan builds.
$mentah = @file_get_contents($root . '/vercel.json');
cek($mentah !== false, 'vercel.json tidak ditemukan.');
$cfg = json_decode($mentah, true);
cek(is_array($cfg), 'vercel.json bukan JSON valid: ' . json_last_error_msg());
cek(!isset($cfg['builds']), 'builds tidak boleh digabung dengan functions.');

// 2. Endpoint PHP publik memakai runtime vercel-php; berkas internal tidak.
$fungsi = $cfg['functions'] ?? [];
cek(is_array($fungsi) && $fungsi !== [], 'functions kosong.');

function glob_cocok(string $glob, string $path): bool
{
    $pola = '#^' . str_replace('\\*', '.*', preg_quote($glob, '#')) . '$#';
    return (bool) preg_match($pola, $path);
}

$runtime = static function (string $path) use ($fungsi): ?string {
    foreach ($fungsi as $glob => $def) {
        if (glob_cocok($glob, $path)) {
            return (string) ($def['runtime'] ?? '');
        }
    }
    return null;
};

foreach (['index.php', '404.php', 'auth/login.php', 'auth/logout.php', 'admin/index.php'] as $path) {
    $rt = $runtime($path);
    cek($rt !== null, "Endpoint publik $path belum terdaftar di functions.");
    cek(str_starts_with((string) $rt, 'vercel-php@0.7.'), "Runtime $path bukan vercel-php 0.7.x: " . (string) $rt);
}
foreach (['includes/session.php', 'includes/query.php', 'tests/opname_test.php', 'vendor/autoload.php'] as $path) {
    cek($runtime($path) === null, "Berkas internal $path tidak boleh menjadi endpoint PHP.");
}
foreach (['admin', 'auth'] as $dir) {
    foreach (glob($root . '/' . $dir . '/*.php') ?: [] as $berkas) {
        $rel = str_replace('\\', '/', substr($berkas, strlen($root) + 1));
        cek($runtime($rel) !== null, "PHP publik $rel belum terdaftar di functions.");
    }
}

// 3. Rute blokir 403 dan fallback 404.php.
$rute = $cfg['routes'] ?? [];
cek(is_array($rute) && $rute !== [], 'routes kosong.');

$blokir = [];
$indeksFilesystem = null;
foreach ($rute as $i => $r) {
    if (($r['handle'] ?? '') === 'filesystem') {
        $indeksFilesystem = $i;
        break;
    }
    if (isset($r['src'], $r['status']) && (int) $r['status'] === 403) {
        $blokir[] = $r['src'];
    }
}
cek($indeksFilesystem !== null, 'Route "handle": "filesystem" tidak ada.');

function rute_cocok(string $src, string $path): bool
{
    $pola = '#^' . str_replace('#', '\\#', $src) . (str_ends_with($src, '$') ? '' : '$') . '#';
    return (bool) preg_match($pola, $path);
}

foreach (['/sql/01_schema.sql', '/includes/session.php', '/tests/opname_test.php', '/.git/config', '/vendor/autoload.php', '/README.md', '/.env', '/.env.local', '/UPPER.SQL', '/catatan.log'] as $path) {
    $kena = false;
    foreach ($blokir as $src) {
        if (rute_cocok($src, $path)) {
            $kena = true;
            break;
        }
    }
    cek($kena, "Akses $path tidak diblokir 403.");
}
foreach (['/index.php', '/404.php', '/assets/css/style.css', '/assets/js/app.js'] as $path) {
    foreach ($blokir as $src) {
        cek(!rute_cocok($src, $path), "Aset publik $path ikut diblokir oleh $src.");
    }
}

$terakhir = $rute[count($rute) - 1] ?? [];
cek(($terakhir['src'] ?? '') === '/(.*)', 'Rute terakhir bukan catch-all.');
cek(($terakhir['dest'] ?? '') === '/404.php', 'Catch-all tidak mengarah ke /404.php.');
cek((int) ($terakhir['status'] ?? 0) === 404, 'Catch-all tidak memakai status 404.');
cek($indeksFilesystem < count($rute) - 1, 'Fallback 404 harus setelah handle filesystem.');

// Endpoint PHP publik dipetakan eksplisit agar benar-benar dieksekusi,
// bukan disajikan sebagai teks statis.
$cari_rute = static function (string $path) use ($rute, $indeksFilesystem): ?array {
    foreach (array_slice($rute, 0, $indeksFilesystem) as $r) {
        if (isset($r['src'], $r['dest']) && rute_cocok($r['src'], $path)) {
            return $r;
        }
    }
    return null;
};
$ruteRoot = $cari_rute('/');
cek($ruteRoot !== null && ($ruteRoot['dest'] ?? '') === '/index.php', 'URL / tidak dipetakan ke /index.php.');
foreach (['/index.php', '/404.php'] as $path) {
    $r = $cari_rute($path);
    cek($r !== null && $r['dest'] === $path, "Endpoint $path tidak dipetakan eksplisit.");
}
foreach (['/auth/login.php', '/auth/proses_login.php', '/admin/index.php', '/admin/cek_harga.php'] as $path) {
    $r = $cari_rute($path);
    cek($r !== null && $r['dest'] === '/$1/$2', "Endpoint $path tidak dipetakan ke /" . '$1/$2' . ".");
}

// 4. Header keamanan lapisan CDN.
$header = [];
foreach ($cfg['headers'] ?? [] as $h) {
    if (($h['source'] ?? '') === '/(.*)') {
        foreach ($h['headers'] ?? [] as $satu) {
            $header[$satu['key']] = $satu['value'];
        }
    }
}
$wajib = [
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
];
foreach ($wajib as $kunci => $nilai) {
    cek(($header[$kunci] ?? '') === $nilai, "Header $kunci tidak sesuai di vercel.json.");
}

// 5. .vercelignore menyembunyikan berkas yang tidak perlu di runtime.
$abaikan = @file_get_contents($root . '/.vercelignore');
cek($abaikan !== false, '.vercelignore tidak ditemukan.');
foreach (['.env', '.git', 'tests/', '*.md'] as $pola) {
    cek(str_contains($abaikan, $pola), ".vercelignore tidak memuat pola $pola.");
}

// 6. Deteksi HTTPS untuk flag cookie "secure".
unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
cek(!sesi_https(), 'HTTP biasa tidak boleh dianggap HTTPS.');
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
cek(sesi_https(), 'x-forwarded-proto=https dari proxy Vercel harus dianggap HTTPS.');
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
cek(!sesi_https(), 'x-forwarded-proto=http tidak boleh dianggap HTTPS.');
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$_SERVER['HTTPS'] = 'on';
cek(sesi_https(), 'HTTPS=on (Apache) harus dianggap HTTPS.');
$_SERVER['HTTPS'] = 'off';
cek(!sesi_https(), 'HTTPS=off tidak boleh dianggap HTTPS.');

echo "OK: konfigurasi Vercel, blokir 403, fallback 404, dan cookie secure HTTPS\n";