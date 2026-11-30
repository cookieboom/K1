<?php
// Front controller tunggal untuk Vercel (1 Serverless Function). Semua halaman
// publik di-rewrite ke sini oleh `routes` di vercel.json; berkas asli tetap
// dijalankan apa adanya setelah path divalidasi ketat.
$root = dirname(__DIR__);

// Terjemahkan path publik ke berkas fisik, atau null bila di luar whitelist.
// Regex nama berkas sengaja ketat agar `..`, null byte, dan subfolder asing
// tidak pernah bisa keluar dari auth/ atau admin/.
function rute_publik(string $path, string $root): ?string
{
    $path = rawurldecode($path);
    if ($path === '' || $path[0] !== '/' || strlen($path) > 200) {
        return null;
    }
    if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '..')) {
        return null;
    }
    if ($path === '/' || $path === '/index.php') {
        return $root . '/index.php';
    }
    if ($path === '/404.php') {
        return $root . '/404.php';
    }
    if (!preg_match('#^/(auth|admin)/([A-Za-z0-9_-]+\.php)$#', $path, $m)) {
        return null;
    }
    $folder = realpath($root . '/' . $m[1]);
    $berkas = realpath($root . '/' . $m[1] . '/' . $m[2]);
    if ($folder === false || $berkas === false || !is_file($berkas)) {
        return null;
    }
    return str_starts_with($berkas, $folder . DIRECTORY_SEPARATOR) ? $berkas : null;
}

// Siapkan path publik dan $_SERVER, lalu kembalikan berkas target. Pemanggil
// wajib melakukan `require` di scope global (lihat bagian akhir berkas) agar
// variabel halaman seperti $pdo berperilaku sama dengan akses langsung.
function target_front_controller(string $root): string
{
    // `_rute` diisi routes Vercel; REQUEST_URI jadi cadangan saat PHP dijalankan
    // langsung (mis. `php -S`). Parameter internal dibuang agar tidak ikut
    // terbawa url_query()/formulir aplikasi.
    $path = is_string($_GET['_rute'] ?? null)
        ? $_GET['_rute']
        : (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    unset($_GET['_rute'], $_REQUEST['_rute']);

    $target = rute_publik($path, $root);
    if ($target === null) {
        http_response_code(404);
        $target = $root . '/404.php';
        $publik = '/404.php';
    } else {
        $publik = $path === '/' ? '/index.php' : $path;
    }

    // $base di includes/helpers.php dihitung dari dirname(SCRIPT_FILENAME),
    // jadi ketiga variabel ini wajib menunjuk path publik aslinya.
    chdir($root);
    $_SERVER['DOCUMENT_ROOT'] = $root;
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = $publik;
    $_SERVER['PHP_SELF'] = $publik;

    return $target;
}

if (!defined('FRONT_CONTROLLER_TANPA_EKSEKUSI')) {
    // require di top-level: variabel dari halaman (termasuk $pdo) masuk ke
    // scope global, bukan terkurung di dalam fungsi front controller.
    $targetFile = target_front_controller($root);
    require $targetFile;
}