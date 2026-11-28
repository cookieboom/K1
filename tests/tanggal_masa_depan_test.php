<?php
// Uji regresi BM-06/LAP-04: transaksi bertanggal masa depan harus ditolak
// sebelum stok/mutasi_stok berubah, sedangkan tanggal kedaluwarsa tetap boleh
// di masa depan. Produk uji selalu dibersihkan di akhir.
require_once __DIR__ . '/../includes/mutasi.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function ringkas(int $id): array
{
    global $pdo;
    return [
        (int) $pdo->query("SELECT stok FROM produk WHERE id_produk = $id")->fetchColumn(),
        (int) $pdo->query("SELECT count(*) FROM mutasi_stok WHERE id_produk = $id")->fetchColumn(),
    ];
}

function tolak(callable $aksi, string $konteks): void
{
    try {
        $aksi();
    } catch (RuntimeException $e) {
        if (str_contains($e->getMessage(), 'Tanggal transaksi tidak boleh melebihi hari ini.')) {
            return;
        }
        throw new RuntimeException("$konteks: pesan galat tidak sesuai (" . $e->getMessage() . ').');
    }
    throw new RuntimeException("$konteks: tanggal masa depan diterima.");
}

$kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
$user = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
cek($kategori > 0 && $user > 0, 'Butuh minimal satu kategori dan akun pemilik.');

$kode = 'TST-' . strtoupper(bin2hex(random_bytes(3)));
$stmt = $pdo->prepare(
    'INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, stok)
     VALUES (?, ?, ?, ?, 10) RETURNING id_produk'
);
$stmt->execute([$kategori, $kode, 'Produk uji tanggal masa depan', 'Pcs']);
$id = (int) $stmt->fetchColumn();

$hariIni = date('Y-m-d');
$kemarin = date('Y-m-d', strtotime('-1 day'));
$besok = date('Y-m-d', strtotime('+1 day'));
$tahunDepan = '2030-01-01';

try {
    foreach ([$besok, $tahunDepan] as $tanggal) {
        $masuk = ['jenis' => 'masuk', 'tanggal' => $tanggal, 'id_user' => $user, 'id_pemasok' => null];
        $keluar = ['jenis' => 'keluar', 'tanggal' => $tanggal, 'id_user' => $user];

        tolak(fn() => catat_transaksi($masuk, [
            ['id_produk' => $id, 'jumlah' => 3, 'kedaluwarsa' => '2030-06-01'],
        ]), "Masuk $tanggal");
        cek(ringkas($id) === [10, 0], "Masuk $tanggal mengubah stok/mutasi.");

        tolak(fn() => catat_transaksi($keluar, [
            ['id_produk' => $id, 'jumlah' => 1, 'alasan' => 'terjual'],
        ]), "Keluar $tanggal");
        cek(ringkas($id) === [10, 0], "Keluar $tanggal mengubah stok/mutasi.");

        tolak(fn() => catat_opname(['tanggal' => $tanggal, 'id_user' => $user], [
            ['id_produk' => $id, 'stok_fisik' => 7, 'keterangan' => 'uji'],
        ]), "Opname $tanggal");
        cek(ringkas($id) === [10, 0], "Opname $tanggal mengubah stok/mutasi.");
    }

    // Tanggal hari ini diterima; kedaluwarsa masa depan tetap sah.
    $hasil = catat_transaksi(
        ['jenis' => 'masuk', 'tanggal' => $hariIni, 'id_user' => $user, 'id_pemasok' => null],
        [['id_produk' => $id, 'jumlah' => 2, 'kedaluwarsa' => '2030-12-31']]
    );
    cek($hasil['unit'] === 2, 'Masuk hari ini ditolak padahal seharusnya diterima.');
    $baris = $pdo->query(
        "SELECT tanggal, tanggal_expired FROM mutasi_stok WHERE id_produk = $id AND jenis = 'masuk'"
    )->fetch(PDO::FETCH_ASSOC);
    cek(str_starts_with((string) $baris['tanggal'], $hariIni), 'Tanggal masuk hari ini tidak tersimpan.');
    cek($baris['tanggal_expired'] === '2030-12-31', 'Kedaluwarsa masa depan ikut ditolak/diubah.');
    cek(ringkas($id) === [12, 1], 'Masuk hari ini tidak menambah stok/mutasi.');

    // Tanggal kemarin tetap diterima.
    catat_transaksi(
        ['jenis' => 'keluar', 'tanggal' => $kemarin, 'id_user' => $user],
        [['id_produk' => $id, 'jumlah' => 1, 'alasan' => 'terjual']]
    );
    $tanggalKeluar = (string) $pdo->query(
        "SELECT tanggal FROM mutasi_stok WHERE id_produk = $id AND jenis = 'keluar'"
    )->fetchColumn();
    cek(str_starts_with($tanggalKeluar, $kemarin), 'Tanggal keluar kemarin tidak tersimpan.');
    cek(ringkas($id) === [11, 2], 'Keluar kemarin tidak mengurangi stok.');

    // Opname hari ini tetap diterima.
    $opname = catat_opname(['tanggal' => $hariIni, 'id_user' => $user], [
        ['id_produk' => $id, 'stok_fisik' => 9, 'keterangan' => 'uji opname'],
    ]);
    cek($opname['selisih'] === -2, 'Opname hari ini tidak menghitung selisih -2.');
    cek(ringkas($id) === [9, 3], 'Opname hari ini tidak menyesuaikan stok.');
} finally {
    $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$id]);
}

echo "OK: tolak transaksi bertanggal masa depan\n";