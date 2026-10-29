<?php
// includes/user_functions.php
require_once __DIR__ . '/koneksi.php';

/**
 * Mengambil semua data pengguna
 */
function get_all_users($pdo) {
    $stmt = $pdo->prepare("SELECT id, username, nama_lengkap, peran, created_at FROM users ORDER BY id DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Tambah pengguna baru
 */
function create_user($pdo, $data) {
    // Cek ketersediaan username
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
    $checkStmt->execute([':username' => trim($data['username'])]);
    if ($checkStmt->fetch()) {
        return ['status' => false, 'message' => 'Username sudah digunakan!'];
    }

    $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
    
    $sql = "INSERT INTO users (username, password, nama_lengkap, peran) 
            VALUES (:username, :password, :nama_lengkap, :peran)";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        ':username'     => trim($data['username']),
        ':password'     => $hashedPassword,
        ':nama_lengkap' => trim($data['nama_lengkap']),
        ':peran'        => $data['peran'] ?? 'kasir'
    ]);

    return ['status' => $result, 'message' => $result ? 'Pengguna berhasil ditambahkan!' : 'Gagal menambahkan pengguna.'];
}

/**
 * Update data pengguna (Nama & Peran)
 */
function update_user($pdo, $id, $data) {
    $sql = "UPDATE users SET nama_lengkap = :nama_lengkap, peran = :peran WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':id'           => $id,
        ':nama_lengkap' => trim($data['nama_lengkap']),
        ':peran'        => $data['peran']
    ]);
}

/**
 * Reset / Ganti Password Pengguna
 */
function update_user_password($pdo, $id, $new_password) {
    $hashedPassword = password_hash($new_password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
    return $stmt->execute([
        ':id'       => $id,
        ':password' => $hashedPassword
    ]);
}

/**
 * Hapus pengguna
 */
function delete_user($pdo, $id, $current_user_id) {
    // Mencegah menghapus akun diri sendiri yang sedang login
    if ($id == $current_user_id) {
        return ['status' => false, 'message' => 'Anda tidak bisa menghapus akun Anda sendiri!'];
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $result = $stmt->execute([':id' => $id]);
    
    return ['status' => $result, 'message' => $result ? 'Pengguna berhasil dihapus!' : 'Gagal menghapus pengguna.'];
}