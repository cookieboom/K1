<?php
// Pencatatan transaksi stok. Satu pemanggilan catat_transaksi() = satu DB
// transaction: pembaruan produk dan baris mutasi_stok tidak boleh terpisah.
require_once __DIR__ . '/koneksi.php';

function nomor_transaksi(string $jenis): string
{
    global $pdo;

    [$prefix, $seq] = $jenis === 'masuk' ? ['BM', 'bm_seq'] : ['BK', 'bk_seq'];
    $urut = (int) $pdo->query("SELECT nextval('$seq')")->fetchColumn();

    return $prefix . '-' . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
}

function alasan_mutasi($nilai): ?string
{
    if ($nilai === null || $nilai === '') {
        return null;
    }

    $kunci = strtolower((string) $nilai);
    if (!in_array($kunci, ['terjual', 'rusak', 'kedaluwarsa'], true)) {
        throw new RuntimeException('Alasan barang keluar tidak dikenal.');
    }

    return $kunci;
}

// Mengambil kiriman tabel mutasi dari form. id_produk[] dan jumlah[] harus
// sejajar; alasan[] opsional (hanya dipakai barang keluar).
function baris_dari_post(): array
{
    $ids = $_POST['id_produk'] ?? [];
    $jumlah = $_POST['jumlah'] ?? [];
    $alasan = $_POST['alasan'] ?? [];

    if (!is_array($ids) || !is_array($jumlah) || count($ids) !== count($jumlah)) {
        throw new RuntimeException('Data barang tidak valid. Muat ulang halaman.');
    }

    $baris = [];
    foreach (array_values($ids) as $i => $id) {
        $baris[] = [
            'id_produk' => (int) $id,
            'jumlah' => (int) ($jumlah[$i] ?? 0),
            'alasan' => is_array($alasan) ? ($alasan[$i] ?? null) : null,
        ];
    }

    return $baris;
}

// $kepala: jenis (masuk|keluar), tanggal (Y-m-d), id_user, id_pemasok (masuk).
// Mengembalikan ringkasan: nomor, produk, unit.
function catat_transaksi(array $kepala, array $baris): array
{
    global $pdo;

    $masuk = ($kepala['jenis'] ?? '') === 'masuk';

    // Baris tanpa jumlah dilewati; id produk ganda digabung jadi satu mutasi.
    $gabung = [];
    $alasan = [];
    foreach ($baris as $b) {
        $id = (int) ($b['id_produk'] ?? 0);
        $jumlah = (int) ($b['jumlah'] ?? 0);
        if ($id <= 0 || $jumlah <= 0) {
            continue;
        }
        $gabung[$id] = ($gabung[$id] ?? 0) + $jumlah;
        $alasan[$id] = $alasan[$id] ?? alasan_mutasi($b['alasan'] ?? null);
    }

    if (!$gabung) {
        throw new RuntimeException('Isi jumlah minimal satu barang.');
    }

    $pdo->beginTransaction();

    try {
        $ids = array_keys($gabung);
        $tanda = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id_produk, nama_produk, stok FROM produk WHERE id_produk IN ($tanda) FOR UPDATE");
        $stmt->execute($ids);
        $produk = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id_produk');

        foreach ($ids as $id) {
            if (!isset($produk[$id])) {
                throw new RuntimeException('Produk tidak ditemukan. Muat ulang halaman.');
            }
        }

        if (!$masuk) {
            foreach ($gabung as $id => $jumlah) {
                $stok = (int) $produk[$id]['stok'];
                if ($jumlah > $stok) {
                    throw new RuntimeException('Jumlah keluar melebihi stok ' . $produk[$id]['nama_produk'] . ' (' . $stok . ' tersisa).');
                }
            }
        }

        $nomor = nomor_transaksi($masuk ? 'masuk' : 'keluar');
        $tanggal = $kepala['tanggal'] . ' ' . date('H:i:s');

        $ubah = $pdo->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ?');
        $catat = $pdo->prepare(
            'INSERT INTO mutasi_stok
                (id_produk, id_user, id_pemasok, no_transaksi, jenis, alasan, jumlah, stok_sebelum, stok_sesudah, tanggal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($gabung as $id => $jumlah) {
            $sebelum = (int) $produk[$id]['stok'];
            $sesudah = $masuk ? $sebelum + $jumlah : $sebelum - $jumlah;

            $ubah->execute([$masuk ? $jumlah : -$jumlah, $id]);
            $catat->execute([
                $id,
                (int) $kepala['id_user'],
                $masuk ? ($kepala['id_pemasok'] ?? null) : null,
                $nomor,
                $masuk ? 'masuk' : 'keluar',
                $masuk ? null : $alasan[$id],
                $jumlah,
                $sebelum,
                $sesudah,
                $tanggal,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal menyimpan mutasi: ' . $e->getMessage());
        throw $e instanceof RuntimeException ? $e : new RuntimeException('Gagal menyimpan transaksi. Coba lagi.');
    }

    return ['nomor' => $nomor, 'produk' => count($gabung), 'unit' => array_sum($gabung)];
}
