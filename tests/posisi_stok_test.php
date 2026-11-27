<?php
// Cek integrasi: SUM posisi stok lama (DISTINCT ON) harus sama dengan versi
// baru (CROSS JOIN LATERAL LIMIT 1) untuk semua batas tanggal & kategori.
require_once __DIR__ . '/../includes/koneksi.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$sqlLama = fn(bool $kat) => 'SELECT COALESCE(SUM(t.stok_sesudah), 0) FROM (
        SELECT DISTINCT ON (m.id_produk) m.stok_sesudah
          FROM mutasi_stok m JOIN produk pr USING (id_produk)
         WHERE m.tanggal < :batas' . ($kat ? ' AND pr.id_kategori = :kat' : '') . '
         ORDER BY m.id_produk, m.tanggal DESC, m.id_mutasi DESC) t';
$sqlBaru = fn(bool $kat) => 'SELECT COALESCE(SUM(l.stok_sesudah), 0)
      FROM produk p
      CROSS JOIN LATERAL (
           SELECT m.stok_sesudah FROM mutasi_stok m
            WHERE m.id_produk = p.id_produk AND m.tanggal < :batas
            ORDER BY m.tanggal DESC, m.id_mutasi DESC LIMIT 1) l'
    . ($kat ? ' WHERE p.id_kategori = :kat' : '');

$batas = $pdo->query('SELECT tanggal FROM mutasi_stok ORDER BY tanggal LIMIT 1 OFFSET 1')->fetchColumn();
cek($batas !== false, 'Butuh minimal dua baris mutasi_stok.');
$batasList = [$batas, date('Y-m-d', strtotime($batas . ' +1 month')), date('Y-m-d')];
$kategori = array_merge([0], $pdo->query('SELECT id_kategori FROM kategori')->fetchAll(PDO::FETCH_COLUMN));

foreach ($batasList as $b) {
    foreach ($kategori as $k) {
        $param = [':batas' => $b] + ($k ? [':kat' => $k] : []);
        $lama = $pdo->prepare($sqlLama((bool) $k));
        $lama->execute($param);
        $baru = $pdo->prepare($sqlBaru((bool) $k));
        $baru->execute($param);
        cek((int) $lama->fetchColumn() === (int) $baru->fetchColumn(),
            "Posisi stok beda: batas=$b kategori=$k");
    }
}
echo 'OK: ' . count($batasList) * count($kategori) . " kombinasi batas/kategori sama.\n";