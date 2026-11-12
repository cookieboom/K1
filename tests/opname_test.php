<?php
// Cek integrasi catat_opname() pada DB lokal. Produk uji selalu dibersihkan;
// sequence SO dikembalikan hanya bila sebelumnya belum pernah dipakai.
require_once __DIR__ . '/../includes/mutasi.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function baca_so_seq(PDO $pdo): array
{
    $r = $pdo->query('SELECT last_value, is_called FROM so_seq')->fetch();
    return [(int) $r['last_value'], (bool) $r['is_called']];
}

$kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
$user = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
cek($kategori > 0 && $user > 0, 'Butuh minimal satu kategori dan akun pemilik.');

$kode = 'TST-' . strtoupper(bin2hex(random_bytes(3)));
$stmt = $pdo->prepare(
    'INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, stok, stok_minimum)
     VALUES (?, ?, ?, ?, 5, 0) RETURNING id_produk'
);
$stmt->execute([$kategori, $kode, 'Produk uji opname', 'Pcs']);
$id = (int) $stmt->fetchColumn();
[$seqSebelum, $seqDipakai] = baca_so_seq($pdo);

try {
    $hasil = catat_opname(
        ['tanggal' => date('Y-m-d'), 'id_user' => $user],
        [['id_produk' => $id, 'stok_fisik' => '8', 'keterangan' => 'Uji otomatis']]
    );
    cek($hasil['nomor'] !== null && str_starts_with($hasil['nomor'], 'SO-'), 'Nomor SO tidak terbentuk.');
    cek($hasil['produk'] === 1 && $hasil['selisih'] === 3, 'Ringkasan opname salah.');

    $stok = (int) $pdo->query('SELECT stok FROM produk WHERE id_produk = ' . $id)->fetchColumn();
    cek($stok === 8, 'Stok produk tidak menjadi 8.');

    $mutasi = $pdo->query(
        "SELECT no_transaksi, jenis, alasan, jumlah, stok_sebelum, stok_sesudah, keterangan
           FROM mutasi_stok WHERE id_produk = $id"
    )->fetchAll();
    cek(count($mutasi) === 1, 'Jumlah baris mutasi salah.');
    cek($mutasi[0]['no_transaksi'] === $hasil['nomor'], 'Nomor mutasi tidak sama dengan SO.');
    cek($mutasi[0]['jenis'] === 'opname' && $mutasi[0]['alasan'] === 'stock opname', 'Jenis/alasan mutasi salah.');
    cek((int) $mutasi[0]['jumlah'] === 3, 'Jumlah mutasi harus +3.');
    cek((int) $mutasi[0]['stok_sebelum'] === 5 && (int) $mutasi[0]['stok_sesudah'] === 8, 'Riwayat stok salah.');
    cek($mutasi[0]['keterangan'] === 'Uji otomatis', 'Catatan mutasi tidak tersimpan.');

    $sama = catat_opname(
        ['tanggal' => date('Y-m-d'), 'id_user' => $user],
        [['id_produk' => $id, 'stok_fisik' => '8', 'keterangan' => '']]
    );
    cek($sama['nomor'] === null && $sama['produk'] === 0, 'Opname tanpa selisih tidak boleh menulis mutasi.');

    $tanpaCatatan = false;
    try {
        catat_opname(
            ['tanggal' => date('Y-m-d'), 'id_user' => $user],
            [['id_produk' => $id, 'stok_fisik' => '9', 'keterangan' => '']]
        );
    } catch (RuntimeException $e) {
        $tanpaCatatan = str_contains($e->getMessage(), 'Catatan wajib diisi');
    }
    cek($tanpaCatatan, 'Selisih tanpa catatan harus ditolak.');

    $stok = (int) $pdo->query('SELECT stok FROM produk WHERE id_produk = ' . $id)->fetchColumn();
    $jumlah = (int) $pdo->query("SELECT count(*) FROM mutasi_stok WHERE id_produk = $id")->fetchColumn();
    cek($stok === 8 && $jumlah === 1, 'Penolakan tanpa catatan mengubah data.');

    echo "OK: stock opname\n";
} finally {
    $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$id]);

    [$seqSesudah, $seqCalledSesudah] = baca_so_seq($pdo);
    // nextval pertama pada sequence yang belum terpakai tidak menaikkan
    // last_value; kembalikan ke keadaan belum terpakai.
    if (!$seqDipakai && $seqCalledSesudah && $seqSesudah === $seqSebelum) {
        $pdo->query("SELECT setval('so_seq', $seqSebelum, false)")->fetchColumn();
    }
}
