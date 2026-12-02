<?php
require_once __DIR__ . '/db.php';

$dsn = db_dsn();
$pdo = db_pdo();

// Pastikan koneksi tetap terlihat oleh `global $pdo` di includes/query.php
// walau berkas ini dimuat dari dalam fungsi (mis. front controller Vercel).
$GLOBALS['dsn'] = $dsn;
$GLOBALS['pdo'] = $pdo;