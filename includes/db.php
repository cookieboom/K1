<?php
// Pembuat koneksi PDO bersama untuk koneksi.php dan handler sesi.
// Koneksi "lembut" dipakai session.php: bila DB belum siap, pemanggil boleh
// jatuh ke handler sesi bawaan PHP tanpa menghentikan halaman (mis. 404).
require_once __DIR__ . '/env.php';

// Zona waktu PHP dan sesi PostgreSQL harus sama, sebab tanggal default form,
// rentang laporan (date() PHP) dan CURRENT_DATE/NOW() (database) dipakai
// bergantian untuk "hari ini".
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

function db_dsn(): string
{
    $host = (string) env('DB_HOST', '127.0.0.1');
    $port = (string) env('DB_PORT', '5432');
    $db = (string) env('DB_NAME', 'sembako_a1');
    $sslmode = (string) env('DB_SSLMODE', 'prefer');
    if (!in_array($sslmode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
        $sslmode = 'prefer';
    }
    return "pgsql:host=$host;port=$port;dbname=$db;sslmode=$sslmode";
}

function db_pdo(bool $lembut = false): ?PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $user = (string) env('DB_USER', 'postgres');
    $pass = (string) env('DB_PASS', '12345678');

    foreach ([true, false] as $persisten) {
        try {
            $pdo = new PDO(db_dsn(), $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Wajib false agar prepared statement dikirim ke server — kompatibel
                // dengan Supavisor/PgBouncer transaction pooler Supabase (port 6543).
                PDO::ATTR_EMULATE_PREPARES => false,
                // Pakai ulang koneksi TCP+SSL selama kontainer Vercel masih warm.
                PDO::ATTR_PERSISTENT => $persisten,
            ]);
            $pdo->prepare('SELECT set_config(?, ?, false)')->execute(['TimeZone', ZONA_WAKTU]);
            return $pdo;
        } catch (PDOException $e) {
            $pdo = null;
            error_log('Koneksi database gagal' . ($persisten ? ' (persisten)' : '') . ': ' . $e->getMessage());
        }
    }
    if (!$lembut) {
        http_response_code(500);
        die('Maaf, layanan sedang tidak tersedia. Silakan coba lagi nanti.');
    }
    return null;
}