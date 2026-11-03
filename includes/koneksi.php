<?php
// Zona waktu PHP dan sesi PostgreSQL harus sama, sebab tanggal default form,
// rentang laporan (date() PHP) dan CURRENT_DATE/NOW() (database) dipakai
// bergantian untuk "hari ini". Tanpa ini PHP jatuh ke UTC sementara
// PostgreSQL memakai zona server (+07), sehingga 00.00–07.00 WIB "hari ini"
// terbaca sebagai kemarin.
const ZONA_WAKTU = 'Asia/Jakarta';
date_default_timezone_set(ZONA_WAKTU);

$host = "localhost";
$port = "5432";
$db   = "sembako_a1";
$user = "postgres";
$pass = "12345678";
// Ubah sesuai konfigurasi database PostgreSQL Anda

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Samakan zona sesi database dengan PHP agar tanggal & jam konsisten.
    $pdo->exec("SET TIME ZONE '" . ZONA_WAKTU . "'");
} catch (PDOException $e) {
    error_log("Koneksi database gagal: " . $e->getMessage());
    http_response_code(500);
    die("Maaf, layanan sedang tidak tersedia. Silakan coba lagi nanti.");
}
