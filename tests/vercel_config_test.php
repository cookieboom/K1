<?php
// Uji konfigurasi deploy Vercel: front controller, vercel.json, .vercelignore,
// dan deteksi HTTPS. Jalankan: php tests/vercel_config_test.php (tanpa DB/network).
require_once __DIR__ . '/../includes/session.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$root = dirname(__DIR__);

// 1. JSON valid, satu fungsi PHP (api/index.php), aset tetap statis.
$mentah = @file_get_contents($root . '/vercel.json');
cek($mentah !== false, 'vercel.json tidak ditemukan.');
$cfg = json_decode($mentah, true);
cek(is_array($cfg), 'vercel.json bukan JSON valid: ' . json_last_error_msg());
cek(!isset($cfg['functions']), 'functions tidak boleh digabung dengan builds.');

$builds = $cfg['builds'] ?? [];
cek(is_array($builds) && $builds !== [], 'builds kosong.');
$buildPhp = array_values(array_filter($builds, static fn(array $b): bool => str_starts_with((string) ($b['use'] ?? ''), 'vercel-php@')));
cek(count($buildPhp) === 1, 'Harus ada tepat 1 build PHP (limit Hobby 12 fungsi).');
cek(($buildPhp[0]['src'] ?? '') === 'api/index.php', 'Build PHP harus api/index.php: ' . (string) ($buildPhp[0]['src'] ?? ''));
cek(str_starts_with((string) ($buildPhp[0]['use'] ?? ''), 'vercel-php@0.7.'), 'Runtime bukan vercel-php 0.7.x.');
$buildStatis = array_values(array_filter($builds, static fn(array $b): bool => ($b['use'] ?? '') === '@vercel/static'));
cek(count($buildStatis) === 1 && ($buildStatis[0]['src'] ?? '') === 'assets/**', 'Aset statis harus satu build @vercel/static untuk assets/**.');

// Bundle lambda tetap memuat includes/vendor, tetapi bukan rahasia/berkas uji.
$abaikanBuild = implode("\n", (array) ($buildPhp[0]['config']['excludeFiles'] ?? []));
foreach (['.env', 'tests/', 'sql/', '.git/', 'mailer_config.local.php'] as $pola) {
    cek(str_contains($abaikanBuild, $pola), "excludeFiles build PHP tidak memuat $pola.");
}

// 2. Rute: 403 paling atas, filesystem untuk aset, catch-all terakhir ke front controller.
$rute = $cfg['routes'] ?? [];
cek(is_array($rute) && $rute !== [], 'routes kosong.');
cek(($cfg['regions'] ?? null) === ['sin1'], 'regions harus ["sin1"] agar satu wilayah dengan Supabase ap-southeast-1.');
cek((int) ($rute[0]['status'] ?? 0) === 403, 'Rute pertama harus 403.');
cek(str_contains((string) ($rute[0]['src'] ?? ''), 'api'), 'Rute 403 pertama harus memblokir /api.');

$indeksFilesystem = null;
$blokir = [];
foreach ($rute as $i => $r) {
    if (($r['handle'] ?? '') === 'filesystem') {
        $indeksFilesystem = $i;
        break;
    }
    if (isset($r['src'], $r['status']) && (int) $r['status'] === 403) {
        $blokir[] = (string) $r['src'];
    }
}
cek($indeksFilesystem !== null, 'Route "handle": "filesystem" tidak ada.');

// Vercel meng-compile src dengan RegExp JavaScript (tanpa inline flag (?i)).
foreach ($rute as $r) {
    if (!isset($r['src'])) {
        continue;
    }
    cek(!preg_match('/\(\?[a-zA-Z-]+\)/', (string) $r['src']), 'Pola src memakai inline flag yang ditolak Vercel: ' . $r['src']);
    cek(@preg_match('#^' . str_replace('#', '\\#', (string) $r['src']) . '#', '') !== false, 'Pola src bukan regex valid: ' . $r['src']);
}

function rute_cocok(string $src, string $path): bool
{
    $pola = '#^' . str_replace('#', '\\#', $src) . (str_ends_with($src, '$') ? '' : '$') . '#';
    return (bool) preg_match($pola, $path);
}

foreach (['/api/index.php', '/sql/01_schema.sql', '/includes/session.php', '/tests/opname_test.php', '/.git/config', '/vendor/autoload.php', '/README.md', '/.env', '/.env.local', '/catatan.log', '/arsip/data.sql'] as $path) {
    $kena = false;
    foreach ($blokir as $src) {
        if (rute_cocok($src, $path)) {
            $kena = true;
            break;
        }
    }
    cek($kena, "Akses $path tidak diblokir 403.");
}
foreach (['/index.php', '/404.php', '/auth/login.php', '/admin/index.php', '/assets/css/style.css', '/assets/js/app.js'] as $path) {
    foreach ($blokir as $src) {
        cek(!rute_cocok($src, $path), "Halaman/aset publik $path ikut diblokir oleh $src.");
    }
}

$cariRute = static function (string $path) use ($rute, $indeksFilesystem): ?array {
    foreach (array_slice($rute, 0, $indeksFilesystem) as $r) {
        if (isset($r['src'], $r['dest']) && rute_cocok((string) $r['src'], $path)) {
            return $r;
        }
    }
    return null;
};
$ruteRoot = $cariRute('/');
cek($ruteRoot !== null && ($ruteRoot['dest'] ?? '') === '/api/index.php?_rute=/', 'URL / tidak dipetakan ke front controller.');
foreach (['/index.php', '/404.php'] as $path) {
    $r = $cariRute($path);
    cek($r !== null && ($r['dest'] ?? '') === '/api/index.php?_rute=' . $path, "$path tidak dipetakan ke front controller.");
}
foreach (['/auth/login.php', '/auth/proses_login.php', '/admin/index.php', '/admin/cek_harga.php'] as $path) {
    $r = $cariRute($path);
    cek($r !== null && ($r['dest'] ?? '') === '/api/index.php?_rute=/$1/$2', "$path tidak dipetakan ke front controller.");
}
$terakhir = $rute[count($rute) - 1] ?? [];
cek(($terakhir['src'] ?? '') === '/(.*)', 'Rute terakhir bukan catch-all.');
cek(($terakhir['dest'] ?? '') === '/api/index.php?_rute=/$1', 'Catch-all tidak mengarah ke front controller.');
cek($indeksFilesystem < count($rute) - 1, 'Catch-all harus setelah handle filesystem.');

// 2b. favicon.ico tidak boleh membangunkan PHP/DB; aset hilang 404 di CDN.
$indeksFavicon = null;
$ruteFavicon = [];
foreach ($rute as $i => $r) {
    if (isset($r['src']) && rute_cocok((string) $r['src'], '/favicon.ico')) {
        $indeksFavicon = $i;
        $ruteFavicon = $r;
        break;
    }
}
cek($indeksFavicon !== null && $indeksFavicon < $indeksFilesystem, 'Rute /favicon.ico harus ada sebelum handle filesystem.');
cek((int) ($ruteFavicon['status'] ?? 0) === 204, 'Rute /favicon.ico harus membalas 204.');
cek((string) ($ruteFavicon['headers']['Cache-Control'] ?? '') === 'public, max-age=86400', 'Rute /favicon.ico harus mengirim Cache-Control harian.');
cek(!isset($ruteFavicon['dest']), 'Rute /favicon.ico tidak boleh diarahkan ke fungsi PHP.');

$indeksAset404 = null;
foreach ($rute as $i => $r) {
    if (isset($r['src'], $r['status']) && (int) $r['status'] === 404 && rute_cocok((string) $r['src'], '/assets/hilang.webp')) {
        $indeksAset404 = $i;
        break;
    }
}
cek($indeksAset404 !== null, 'Rute 404 untuk aset yang tidak ditemukan tidak ada.');
cek($indeksAset404 > $indeksFilesystem && $indeksAset404 < count($rute) - 1, 'Rute 404 aset harus setelah handle filesystem dan sebelum catch-all.');
cek(rute_cocok('/assets(/.*)?$', '/assets') && rute_cocok('/assets(/.*)?$', '/assets/hilang.webp'), 'Pola rute aset tidak menjangkau /assets dan berkas turunannya.');
cek(!rute_cocok('/assets(/.*)?$', '/assets-lama/style.css'), 'Pola rute aset terlalu luas.');

// 3. Header keamanan lapisan CDN.
$header = [];
foreach ($cfg['headers'] ?? [] as $h) {
    if (($h['source'] ?? '') === '/(.*)') {
        foreach ($h['headers'] ?? [] as $satu) {
            $header[$satu['key']] = $satu['value'];
        }
    }
}
foreach ([
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
] as $kunci => $nilai) {
    cek(($header[$kunci] ?? '') === $nilai, "Header $kunci tidak sesuai di vercel.json.");
}

// 4. .vercelignore menyembunyikan berkas non-runtime tetapi tetap memuat api/.
$abaikan = @file_get_contents($root . '/.vercelignore');
cek($abaikan !== false, '.vercelignore tidak ditemukan.');
foreach (['.env', '.git', 'tests/', 'sql/', '*.md'] as $pola) {
    cek(str_contains($abaikan, $pola), ".vercelignore tidak memuat pola $pola.");
}
foreach (preg_split('/\R/', $abaikan) as $baris) {
    $baris = trim($baris);
    cek($baris !== 'api' && $baris !== 'api/' && $baris !== '/api', '.vercelignore tidak boleh mengabaikan api/.');
}

// 5. Whitelist front controller (tanpa eksekusi aplikasi).
define('FRONT_CONTROLLER_TANPA_EKSEKUSI', true);
require $root . '/api/index.php';

$harusTerima = [
    '/' => '/index.php',
    '/index.php' => '/index.php',
    '/404.php' => '/404.php',
    '/auth/login.php' => '/auth/login.php',
    '/admin/stock_opname.php' => '/admin/stock_opname.php',
];
foreach ($harusTerima as $path => $suffix) {
    $hasil = rute_publik($path, $root);
    cek($hasil !== null && is_file($hasil), "Path sah $path ditolak front controller.");
    cek(str_replace('\\', '/', $hasil) === str_replace('\\', '/', $root . $suffix), "Path $path dipetakan ke berkas salah: $hasil");
}

$harusTolak = [
    '', '/api/index.php', '/includes/session.php', '/tests/vercel_config_test.php',
    '/vendor/autoload.php', '/README.md', '/.env', '/auth/tidak-ada.php',
    '/auth/login.PHP', '/auth/sub/login.php', '/admin/', '/AUTH/login.php',
    '/auth/../index.php', '/auth/..%2findex.php', '/auth/%2e%2e/index.php',
    '/auth/../admin/index.php', "/auth/login.php\0", '/index.php?x=1',
    '/index.php/..', '/admin//index.php',
];
foreach ($harusTolak as $path) {
    cek(rute_publik($path, $root) === null, 'Path berbahaya/tidak sah justru diterima: ' . str_replace("\0", '\0', $path));
}

// 6. Eksekusi front controller pada root tiruan: SCRIPT_NAME/FILENAME dan 404.
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fc_' . bin2hex(random_bytes(6));
mkdir($tmp . '/auth', 0777, true);
file_put_contents($tmp . '/index.php', '<?php echo "index:" . $_SERVER["SCRIPT_NAME"];');
file_put_contents($tmp . '/404.php', '<?php http_response_code(404); echo "404:" . $_SERVER["SCRIPT_NAME"];');
file_put_contents($tmp . '/auth/ok.php', '<?php echo "auth:" . $_SERVER["SCRIPT_NAME"] . "|" . basename($_SERVER["SCRIPT_FILENAME"]);');

$_GET = ['_rute' => '/auth/ok.php'];
ob_start();
$targetFile = target_front_controller($tmp);
require $targetFile;
$keluaran = (string) ob_get_clean();
cek($keluaran === 'auth:/auth/ok.php|ok.php', 'Front controller tidak menyesuaikan SCRIPT_NAME/SCRIPT_FILENAME: ' . $keluaran);
cek(!isset($_GET['_rute']), 'Parameter internal _rute tidak dibuang dari $_GET.');

http_response_code(200);
$_GET = ['_rute' => '/auth/../index.php'];
ob_start();
$targetFile = target_front_controller($tmp);
require $targetFile;
$keluaran = (string) ob_get_clean();
cek(str_contains($keluaran, '404:'), 'Traversal tidak jatuh ke 404.php: ' . $keluaran);
cek(http_response_code() === 404, 'Status traversal bukan 404.');

http_response_code(200);
$_GET = ['_rute' => '/'];
ob_start();
$targetFile = target_front_controller($tmp);
require $targetFile;
$keluaran = (string) ob_get_clean();
cek($keluaran === 'index:/index.php', 'Root tidak memetakan ke index.php: ' . $keluaran);

// 6b. Salinan api/index.php asli harus me-require di top-level: variabel yang
//     dibuat halaman (seperti $pdo) wajib terlihat lewat $GLOBALS.
mkdir($tmp . '/api', 0777, true);
copy($root . '/api/index.php', $tmp . '/api/index.php');
file_put_contents(
    $tmp . '/index.php',
    '<?php $pdo = "sentinel"; echo (isset($GLOBALS["pdo"]) && $GLOBALS["pdo"] === "sentinel") ? "GLOBAL_OK" : "LOCAL_ONLY";'
);
$kode = "\$_GET = ['_rute' => '/index.php']; require " . var_export($tmp . '/api/index.php', true) . ';';
$keluaran = trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($kode) . ' 2>&1'));
cek($keluaran === 'GLOBAL_OK', 'api/index.php me-require di dalam fungsi (variabel halaman tidak global): ' . $keluaran);

$_GET = [];
chdir($root);
$hapus = static function (string $dir) use (&$hapus): void {
    foreach (glob($dir . '/*') ?: [] as $isi) {
        is_dir($isi) ? $hapus($isi) : unlink($isi);
    }
    rmdir($dir);
};
$hapus($tmp);

// 7. koneksi.php yang dimuat di dalam fungsi tetap mengisi $GLOBALS.
$sumberKoneksi = (string) file_get_contents($root . '/includes/koneksi.php');
cek(str_contains($sumberKoneksi, '$GLOBALS[\'pdo\'] = $pdo;'), 'koneksi.php tidak mengekspor $GLOBALS[\'pdo\'].');
cek(str_contains($sumberKoneksi, '$GLOBALS[\'dsn\'] = $dsn;'), 'koneksi.php tidak mengekspor $GLOBALS[\'dsn\'].');
$pdoUji = db_pdo(true);
if ($pdoUji instanceof PDO) {
    unset($GLOBALS['pdo'], $GLOBALS['dsn']);
    (static function (): void {
        require __DIR__ . '/../includes/koneksi.php';
    })();
    cek(($GLOBALS['pdo'] ?? null) === $pdoUji, 'koneksi.php di dalam fungsi tidak mengisi $GLOBALS[\'pdo\'].');
    cek(isset($GLOBALS['dsn']), 'koneksi.php di dalam fungsi tidak mengisi $GLOBALS[\'dsn\'].');
}

// 8. Deteksi HTTPS untuk flag cookie "secure".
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

echo "OK: 1 fungsi Vercel, blokir 403, front controller whitelist/404, dan cookie secure HTTPS\n";