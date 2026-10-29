<?php
// includes/stok_opname_functions.php
require_once __DIR__ . '/koneksi.php';

/**
 * Membuat Kode Unik Stock Opname (Contoh: SOP-20261029-0001)
 */
function generate_kode_opname($pdo) {
    $today = date('Ymd');
    $prefix = "SOP-" . $today . "-";
    
    $stmt = $pdo->prepare("SELECT kode_opname FROM stok_opname WHERE kode_opname LIKE :prefix ORDER BY id DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($last) {
        $lastNum = (int) substr($last['kode_opname'], -4);
        $nextNum = sprintf('%04d', $lastNum + 1);
    } else {
        $nextNum = '0001';
    }

    return $prefix . $nextNum;
}

/**
 * Mengambil semua riwayat transaksi Stock Opname
 */
function get_all_stok_opname($pdo) {
    $sql = "SELECT so.*, u.nama_lengkap AS nama_petugas, 
                   COUNT(sod.id) AS total_item
            FROM stok_opname so
            LEFT JOIN users u ON so.user_id = u.id
            LEFT JOIN stok_opname_detail sod ON so.id = sod.stok_opname_id
            GROUP BY so.id
            ORDER BY so.created_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Mengambil detail 1 Stock Opname beserta item barangnya
 */
function get_stok_opname_by_id($pdo, $id) {
    // 1. Get Header
    $stmtHeader = $pdo->prepare("SELECT so.*, u.nama_lengkap AS nama_petugas 
                                 FROM stok_opname so 
                                 LEFT JOIN users u ON so.user_id = u.id 
                                 WHERE so.id = :id");
    $stmtHeader->execute([':id' => $id]);
    $header = $stmtHeader->fetch(PDO::FETCH_ASSOC);

    if (!$header) return null;

    // 2. Get Details
    $stmtDetail = $pdo->prepare("SELECT sod.*, p.nama_produk, p.kode_produk, p.satuan 
                                 FROM stok_opname_detail sod 
                                 JOIN produk p ON sod.produk_id = p.id 
                                 WHERE sod.stok_opname_id = :id");
    $stmtDetail->execute([':id' => $id]);
    $header['items'] = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

    return $header;
}

/**
 * Proses Simpan Stock Opname & Update Stok Produk (Transaction Supported)
 * 
 * $items array structure:
 * [
 *   ['produk_id' => 1, 'stok_fisik' => 15, 'keterangan' => 'Barang rusak 2'],
 *   ['produk_id' => 2, 'stok_fisik' => 50, 'keterangan' => 'Sesuai']
 * ]
 */
function simpan_stok_opname($pdo, $user_id, $catatan, $items) {
    if (empty($items)) {
        return ['status' => false, 'message' => 'Tidak ada produk yang dipilih!'];
    }

    try {
        // Mulai Transaksi Database
        $pdo->beginTransaction();

        $kode_opname = generate_kode_opname($pdo);

        // 1. Insert Header
        $sqlHeader = "INSERT INTO stok_opname (kode_opname, user_id, catatan) VALUES (:kode, :user_id, :catatan)";
        $stmtHeader = $pdo->prepare($sqlHeader);
        $stmtHeader->execute([
            ':kode'    => $kode_opname,
            ':user_id' => $user_id,
            ':catatan' => trim($catatan ?? '')
        ]);

        $stok_opname_id = $pdo->lastInsertId();

        // Prepare query detail & update stok
        $sqlDetail = "INSERT INTO stok_opname_detail (stok_opname_id, produk_id, stok_sistem, stok_fisik, selisih, keterangan) 
                      VALUES (:so_id, :produk_id, :stok_sistem, :stok_fisik, :selisih, :keterangan)";
        $stmtDetail = $pdo->prepare($sqlDetail);

        $sqlGetStok = "SELECT stok FROM produk WHERE id = :id FOR UPDATE";
        $stmtGetStok = $pdo->prepare($sqlGetStok);

        $sqlUpdateStok = "UPDATE produk SET stok = :stok_baru WHERE id = :id";
        $stmtUpdateStok = $pdo->prepare($sqlUpdateStok);

        // 2. Loop setiap item
        foreach ($items as $item) {
            $produk_id  = (int)$item['produk_id'];
            $stok_fisik = (int)$item['stok_fisik'];
            $keterangan = trim($item['keterangan'] ?? '');

            // Ambil stok sistem terkini
            $stmtGetStok->execute([':id' => $produk_id]);
            $produk = $stmtGetStok->fetch(PDO::FETCH_ASSOC);

            if (!$produk) {
                throw new Exception("Produk dengan ID {$produk_id} tidak ditemukan.");
            }

            $stok_sistem = (int)$produk['stok'];
            $selisih     = $stok_fisik - $stok_sistem;

            // Simpan detail opname
            $stmtDetail->execute([
                ':so_id'       => $stok_opname_id,
                ':produk_id'   => $produk_id,
                ':stok_sistem' => $stok_sistem,
                ':stok_fisik'  => $stok_fisik,
                ':selisih'     => $selisih,
                ':keterangan'  => $keterangan
            ]);

            // Update stok produk di master tabel dengan nilai stok fisik
            $stmtUpdateStok->execute([
                ':stok_baru' => $stok_fisik,
                ':id'        => $produk_id
            ]);
        }

        // Commit Transaksi jika semua sukses
        $pdo->commit();

        return [
            'status'  => true, 
            'message' => 'Stock opname berhasil disimpan dan stok produk telah diperbarui!',
            'kode'    => $kode_opname
        ];

    } catch (Exception $e) {
        // Rollback semua query jika ada kesalahan
        $pdo->rollBack();
        return [
            'status'  => false, 
            'message' => 'Gagal menyimpan stock opname: ' . $e->getMessage()
        ];
    }
}