<?php
// includes/laporan_functions.php
require_once __DIR__ . '/koneksi.php';

/**
 * Mengambil ringkasan total pendapatan, total transaksi, dan total barang terjual
 */
function get_ringkasan_laporan($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                COUNT(id) AS total_transaksi,
                COALESCE(SUM(total_harga), 0) AS total_pendapatan,
                COALESCE(SUM(total_item), 0) AS total_item_terjual
            FROM penjualan 
            WHERE DATE(created_at) BETWEEN :start_date AND :end_date";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':start_date' => $start_date,
        ':end_date'   => $end_date
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Mengambil daftar detail transaksi harian
 */
function get_detail_laporan($pdo, $start_date, $end_date) {
    $sql = "SELECT p.*, u.nama_lengkap AS nama_kasir 
            FROM penjualan p
            LEFT JOIN users u ON p.user_id = u.id
            WHERE DATE(p.created_at) BETWEEN :start_date AND :end_date
            ORDER BY p.created_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':start_date' => $start_date,
        ':end_date'   => $end_date
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Mengambil data pendapatan harian untuk Grafik / Chart
 */
function get_grafik_pendapatan($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                DATE(created_at) AS tanggal,
                SUM(total_harga) AS total
            FROM penjualan
            WHERE DATE(created_at) BETWEEN :start_date AND :end_date
            GROUP BY DATE(created_at)
            ORDER BY tanggal ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':start_date' => $start_date,
        ':end_date'   => $end_date
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}