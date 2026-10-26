<?php
$host = "localhost";
$port = "5432";
$db   = "sembako_a1";
$user = "postgres";
$pass = "12345678";
// Ubah sesuai konfigurasi database PostgreSQL Anda

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Koneksi database gagal: " . $e->getMessage());
    http_response_code(500);
    die("Maaf, layanan sedang tidak tersedia. Silakan coba lagi nanti.");
}
