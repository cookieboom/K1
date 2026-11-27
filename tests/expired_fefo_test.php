<?php
// Uji integrasi batch kedaluwarsa (FEFO) pada DB lokal:
// (1) barang masuk dua batch beda tanggal, (2) barang keluar memotong batch
// paling awal kedaluwarsa lebih dulu, (3) pantauan expired hilang saat
// sisa_batch = 0. Produk uji selalu dibersihkan di akhir.
require_once __DIR__ . '/../includes/mutasi.php';
require_once __DIR__ . '/../includes/query.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
$user = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
cek($kategori > 0 && $user > 0, 'Butuh minimal satu kategori dan akun pemilik.');

$kode = 'TST-' . strtoupper(bin2hex(random_bytes(3)));
$stmt = $pdo->prepare(
    'INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, stok)
     VALUES (?, ?, ?, ?, 0) RETURNING id_produk'
);
$stmt->execute([$kategori, $kode, 'Produk uji expired', 'Pcs']);
$id = (int) $stmt->fetchColumn();

$expLama = date('Y-m-d', strtotime('-5 days'));
$expBaru = date('Y-m-d', strtotime('+10 days'));
$kepala = ['jenis' => 'masuk', 'tanggal' => date('Y-m-d'), 'id_user' => $user, 'id_pemasok' => null];

try {
    // Batch berkedaluwarsa lebih lama sengaja dikirim belakangan: FEFO harus
    // mengurutkan berdasarkan tanggal, bukan urutan input.
    $hasil = catat_transaksi($kepala, [
        ['id_produk' => $id, 'jumlah' => 6, 'kedaluwarsa' => $expBaru],
        ['id_produk' => $id, 'jumlah' => 4, 'kedaluwarsa' => $expLama],
    ]);
    cek($hasil['produk'] === 1 && $hasil['unit'] === 10, 'Ringkasan masuk dua batch salah.');

    $masuk = $pdo->query(
        "SELECT id_mutasi, jumlah, sisa_batch, tanggal_expired
           FROM mutasi_stok WHERE id_produk = $id AND jenis = 'masuk'
       ORDER BY tanggal_expired"
    )->fetchAll();
    cek(count($masuk) === 2, 'Dua tanggal kedaluwarsa harus jadi dua baris mutasi.');
    cek($masuk[0]['tanggal_expired'] === $expLama && (int) $masuk[0]['sisa_batch'] === 4, 'Batch lama salah.');
    cek($masuk[1]['tanggal_expired'] === $expBaru && (int) $masuk[1]['sisa_batch'] === 6, 'Batch baru salah.');
    $batchLama = (int) $masuk[0]['id_mutasi'];
    $batchBaru = (int) $masuk[1]['id_mutasi'];

    // Tanggal tidak valid ditolak sebelum menyentuh database.
    $tolak = false;
    try {
        catat_transaksi($kepala, [['id_produk' => $id, 'jumlah' => 1, 'kedaluwarsa' => '2026-02-31']]);
    } catch (RuntimeException $e) {
        $tolak = str_contains($e->getMessage(), 'tidak valid');
    }
    cek($tolak, 'Tanggal kedaluwarsa tidak valid harus ditolak.');
    cek((int) $pdo->query("SELECT count(*) FROM mutasi_stok WHERE id_produk = $id")->fetchColumn() === 2, 'Penolakan menulis mutasi.');

    $pantau = ambil_pantauan_expired();
    $pantau = array_values(array_filter($pantau, fn($b) => (int) $b['id_produk'] === $id));
    cek(count($pantau) === 2, 'Pantauan harus melihat dua batch aktif.');
    cek((int) $pantau[0]['sudah_expired'] === 1 && (int) $pantau[0]['sisa_batch'] === 4, 'Batch expired tidak terdeteksi.');

    // Keluar 5 unit: habiskan batch expired (4) lalu ambil 1 dari batch baru.
    catat_transaksi(
        ['jenis' => 'keluar', 'tanggal' => date('Y-m-d'), 'id_user' => $user],
        [['id_produk' => $id, 'jumlah' => 5, 'alasan' => 'kedaluwarsa']]
    );
    $sisa = $pdo->query("SELECT id_mutasi, sisa_batch FROM mutasi_stok WHERE id_produk = $id AND jenis = 'masuk'")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    cek((int) $sisa[$batchLama] === 0, 'FEFO harus memotong batch expired lebih dulu sampai 0.');
    cek((int) $sisa[$batchBaru] === 5, 'FEFO memotong batch baru terlalu banyak.');

    $pantau = array_values(array_filter(ambil_pantauan_expired(), fn($b) => (int) $b['id_produk'] === $id));
    cek(count($pantau) === 1 && (int) $pantau[0]['sudah_expired'] === 0, 'Batch sisa 0 masih muncul di pantauan.');

    // Keluar 5 unit lagi: semua batch habis, pantauan bersih.
    catat_transaksi(
        ['jenis' => 'keluar', 'tanggal' => date('Y-m-d'), 'id_user' => $user],
        [['id_produk' => $id, 'jumlah' => 5, 'alasan' => 'terjual']]
    );
    $pantau = array_filter(ambil_pantauan_expired(), fn($b) => (int) $b['id_produk'] === $id);
    cek($pantau === [], 'Batch dengan sisa 0 harus hilang dari pantauan.');
    cek((int) $pdo->query("SELECT stok FROM produk WHERE id_produk = $id")->fetchColumn() === 0, 'Stok produk tidak kembali 0.');

    echo "OK: batch expired FEFO\n";
} finally {
    $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$id]);
}