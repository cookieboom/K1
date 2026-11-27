<?php
// Uji hapus_pemasok(): pemasok tanpa riwayat terhapus, pemasok ber-riwayat
// ditolak. Semua data uji dibersihkan lagi di blok finally.
require_once __DIR__ . '/../includes/query.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$suffix = strtoupper(bin2hex(random_bytes(3)));
$id_kosong = tambah_pemasok('Pemasok uji ' . $suffix, null, null, null);
$id_riwayat = tambah_pemasok('Pemasok uji riwayat ' . $suffix, null, null, null);
$id_produk = null;

try {
    cek($id_kosong > 0 && $id_riwayat > 0, 'Gagal membuat pemasok uji.');

    [$ok, $pesan] = hapus_pemasok($id_kosong);
    cek($ok, 'Pemasok tanpa riwayat harus terhapus: ' . $pesan);
    cek(str_contains($pesan, 'dihapus'), 'Pesan sukses tidak sesuai: ' . $pesan);
    cek(ambil_pemasok_id($id_kosong) === null, 'Baris pemasok kosong masih ada.');

    // Riwayat pasokan: satu baris 'masuk' yang merujuk pemasok uji.
    $kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
    $user = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
    cek($kategori > 0 && $user > 0, 'Butuh minimal satu kategori dan akun pemilik.');

    $stmt = $pdo->prepare(
        'INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, stok, stok_minimum)
         VALUES (?, ?, ?, ?, 0, 0) RETURNING id_produk'
    );
    $stmt->execute([$kategori, 'TST-PMS-' . $suffix, 'Produk uji pemasok', 'Pcs']);
    $id_produk = (int) $stmt->fetchColumn();

    $pdo->prepare(
        "INSERT INTO mutasi_stok
            (id_produk, id_user, id_pemasok, no_transaksi, jenis, jumlah,
             stok_sebelum, stok_sesudah, tanggal)
         VALUES (?, ?, ?, ?, 'masuk', 1, 0, 1, NOW())"
    )->execute([$id_produk, $user, $id_riwayat, 'BM-TST-' . $suffix]);

    [$ok, $pesan] = hapus_pemasok($id_riwayat);
    cek(!$ok, 'Pemasok ber-riwayat tidak boleh terhapus.');
    cek(str_contains($pesan, 'riwayat pasokan'), 'Pesan penolakan tidak ramah: ' . $pesan);
    cek(ambil_pemasok_id($id_riwayat) !== null, 'Baris pemasok ber-riwayat ikut hilang.');

    [$ok, $pesan] = hapus_pemasok(0);
    cek(!$ok && $pesan === 'Pemasok tidak ditemukan.', 'ID tidak valid harus ditolak: ' . $pesan);

    echo "OK: hapus pemasok\n";
} finally {
    if ($id_produk) {
        $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$id_produk]);
        $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$id_produk]);
    }
    $pdo->prepare('DELETE FROM pemasok WHERE id_pemasok IN (?, ?)')->execute([$id_kosong, $id_riwayat]);
}