<?php
// includes/supplier_functions.php
require_once __DIR__ . '/koneksi.php'; // Pastikan $pdo sudah didefinisikan

/**
 * Mengambil semua data pemasok
 */
function get_all_suppliers($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM suppliers ORDER BY id DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Mengambil 1 data pemasok berdasarkan ID
 */
function get_supplier_by_id($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Tambah data pemasok baru
 */
function create_supplier($pdo, $data) {
    $sql = "INSERT INTO suppliers (nama_pemasok, telepon, email, alamat) 
            VALUES (:nama, :telepon, :email, :alamat)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':nama'    => trim($data['nama_pemasok']),
        ':telepon' => trim($data['telepon'] ?? ''),
        ':email'   => trim($data['email'] ?? ''),
        ':alamat'  => trim($data['alamat'] ?? '')
    ]);
}

/**
 * Update data pemasok
 */
function update_supplier($pdo, $id, $data) {
    $sql = "UPDATE suppliers 
            SET nama_pemasok = :nama, telepon = :telepon, email = :email, alamat = :alamat 
            WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':id'      => $id,
        ':nama'    => trim($data['nama_pemasok']),
        ':telepon' => trim($data['telepon'] ?? ''),
        ':email'   => trim($data['email'] ?? ''),
        ':alamat'  => trim($data['alamat'] ?? '')
    ]);
}

/**
 * Hapus data pemasok
 */
function delete_supplier($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}