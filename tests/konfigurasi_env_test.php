<?php
// Cek loader .env, koneksi PDO (sslmode + ATTR_EMULATE_PREPARES), dan migrasi
// konfigurasi SMTP ke Environment Variables. Jalankan: php tests/konfigurasi_env_test.php
// Butuh PostgreSQL lokal yang sama dengan aplikasi (tes koneksi nyata).
require_once __DIR__ . '/../includes/env.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$tmp = (string) tempnam(sys_get_temp_dir(), 'sembako_env_');
file_put_contents($tmp, implode("\n", [
    '# komentar penuh diabaikan',
    'TANPA_KUTIP=nilai_biasa',
    'KUTIP_DUA="nilai dengan spasi # bukan komentar"',
    "KUTIP_TUNGGAL='nilai tunggal'",
    'KOMENTAR_SEBARIS=nilai # dibuang',
    'KOSONG=',
    'KOSONG_KOMENTAR=   # catatan',
    'BARIS_TANPA_SAMA_DENGAN',
    'export TIDAK_DIPAKAI=nilai',
    '',
]));

$isi = env_parse($tmp);
@unlink($tmp);

cek(($isi['TANPA_KUTIP'] ?? null) === 'nilai_biasa', 'KEY=value tanpa kutip salah.');
cek(($isi['KUTIP_DUA'] ?? null) === 'nilai dengan spasi # bukan komentar', 'Nilai kutip dua salah.');
cek(($isi['KUTIP_TUNGGAL'] ?? null) === 'nilai tunggal', 'Nilai kutip tunggal salah.');
cek(($isi['KOMENTAR_SEBARIS'] ?? null) === 'nilai', 'Komentar sebaris tidak dibuang.');
cek(($isi['KOSONG'] ?? null) === '', 'Nilai kosong salah.');
cek(($isi['KOSONG_KOMENTAR'] ?? null) === '', 'Nilai kosong dengan komentar sebaris salah.');
cek(!array_key_exists('BARIS_TANPA_SAMA_DENGAN', $isi), 'Baris tanpa = ikut terbaca.');
cek(!array_key_exists('export TIDAK_DIPAKAI', $isi), 'Baris export ikut terbaca.');

// Variabel sistem yang sudah ada tidak boleh ditimpa oleh .env.
putenv('UJI_TETAP=asli');
$tmp = (string) tempnam(sys_get_temp_dir(), 'sembako_env2_');
file_put_contents($tmp, "UJI_TETAP=baru\nUJI_BARU=dari_env\n");
env_muat($tmp);
@unlink($tmp);

cek(getenv('UJI_TETAP') === 'asli', 'env_muat menimpa variabel sistem.');
cek(getenv('UJI_BARU') === 'dari_env', 'env_muat gagal mengisi variabel baru.');
cek(($_ENV['UJI_BARU'] ?? null) === 'dari_env', 'env_muat tidak mengisi $_ENV.');

// Koneksi nyata: sslmode harus masuk ke DSN dan opsi PDO harus aman untuk pooler.
putenv('DB_SSLMODE=prefer');
require_once __DIR__ . '/../includes/koneksi.php';

cek(env('DB_SSLMODE') === 'prefer', 'DB_SSLMODE tidak terbaca dari environment.');
cek(str_contains($dsn, ';sslmode=prefer'), 'DSN tidak memuat sslmode.');
cek($pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) === false, 'ATTR_EMULATE_PREPARES harus false.');
cek($pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION, 'ATTR_ERRMODE salah.');
cek($pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE) === PDO::FETCH_ASSOC, 'ATTR_DEFAULT_FETCH_MODE salah.');

// SMTP juga harus membaca environment, bukan hanya berkas lokal.
putenv('SMTP_HOST=env-smtp.test');
putenv('SMTP_PORT=2525');
putenv('SMTP_SECURE=ssl');
putenv('SMTP_USER=env@example.test');
putenv('SMTP_PASS=rahasia-uji');
putenv('SMTP_FROM_EMAIL=kasir@example.test');
putenv('SMTP_FROM_NAME=Toko Uji');
putenv('SMTP_DEBUG=2');
require_once __DIR__ . '/../includes/mailer.php';

$smtp = konfigurasi_mailer();
cek($smtp['host'] === 'env-smtp.test', 'SMTP_HOST tidak terbaca dari environment.');
cek($smtp['port'] === 2525, 'SMTP_PORT tidak terbaca dari environment.');
cek($smtp['secure'] === 'ssl', 'SMTP_SECURE tidak terbaca dari environment.');
cek($smtp['from_email'] === 'kasir@example.test', 'SMTP_FROM_EMAIL tidak terbaca dari environment.');
cek($smtp['from_name'] === 'Toko Uji', 'SMTP_FROM_NAME tidak terbaca dari environment.');
cek($smtp['debug'] === 2, 'SMTP_DEBUG tidak terbaca dari environment.');

echo "OK: konfigurasi environment, koneksi SSL, dan SMTP\n";