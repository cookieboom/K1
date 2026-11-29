<?php
require_once __DIR__ . '/env.php';

// Zona waktu PHP dan sesi PostgreSQL harus sama, sebab tanggal default form,
// rentang laporan (date() PHP) dan CURRENT_DATE/NOW() (database) dipakai
// bergantian untuk "hari ini". Tanpa ini PHP jatuh ke UTC sementara
// PostgreSQL memakai zona server (+07), sehingga 00.00–07.00 WIB "hari ini"
// terbaca sebagai kemarin.
$zona = env('APP_TIMEZONE');
if ($zona === null || $zona === '') {
    $zona = env('ZONA_WAKTU');
}
if ($zona === null || $zona === '') {
    $zona = 'Asia/Jakarta';
}
if (!defined('ZONA_WAKTU')) {
    define('ZONA_WAKTU', $zona);
}
date_default_timezone_set(ZONA_WAKTU);

// Default aman untuk lokal; di Vercel/Supabase semuanya diisi Environment Variables.
$host = (string) env('DB_HOST', '127.0.0.1');
$port = (string) env('DB_PORT', '5432');
$db   = (string) env('DB_NAME', 'sembako_a1');
$user = (string) env('DB_USER', 'postgres');
$pass = (string) env('DB_PASS', '12345678');
$sslmode = (string) env('DB_SSLMODE', 'prefer');
if (!in_array($sslmode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
    $sslmode = 'prefer';
}

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=$sslmode";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Wajib false agar prepared statement dikirim ke server — kompatibel
        // dengan Supavisor/PgBouncer transaction pooler Supabase (port 6543).
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // Samakan zona sesi database dengan PHP agar tanggal & jam konsisten.
    $pdo->prepare('SELECT set_config(?, ?, false)')->execute(['TimeZone', ZONA_WAKTU]);
} catch (PDOException $e) {
    error_log("Koneksi database gagal: " . $e->getMessage());
    http_response_code(500);
    die("Maaf, layanan sedang tidak tersedia. Silakan coba lagi nanti.");
}