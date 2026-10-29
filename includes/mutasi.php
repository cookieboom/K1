<?php
// Pencatatan transaksi stok. Satu pemanggilan catat_transaksi() = satu DB
// transaction: pembaruan produk dan baris mutasi_stok tidak boleh terpisah.
require_once __DIR__ . '/koneksi.php';

function nomor_transaksi(string $jenis): string
{
    global $pdo;

    $peta = [
        'masuk' => ['BM', 'bm_seq'],
        'keluar' => ['BK', 'bk_seq'],
        'opname' => ['SO', 'so_seq'],
    ];
    if (!isset($peta[$jenis])) {
        throw new RuntimeException('Jenis transaksi tidak dikenal.');
    }

    [$prefix, $seq] = $peta[$jenis];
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

// Menyimpan penyesuaian stock opname. Hanya produk dengan selisih yang
// mengubah stok dan menghasilkan baris mutasi; produk yang sudah sesuai tidak
// dicatat karena tidak ada perubahan stok. $baris berisi id_produk, stok_fisik,
// dan keterangan (wajib bila selisih).
function catat_opname(array $kepala, array $baris): array
{
    global $pdo;

    $tanggalNilai = $kepala['tanggal'] ?? '';
    $tanggal = is_string($tanggalNilai) ? trim($tanggalNilai) : '';
    $cekTanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);
    if (!$cekTanggal || $cekTanggal->format('Y-m-d') !== $tanggal) {
        throw new RuntimeException('Tanggal tidak valid.');
    }
    if ((int) ($kepala['id_user'] ?? 0) <= 0) {
        throw new RuntimeException('Petugas tidak valid. Silakan login ulang.');
    }

    $hitung = [];
    foreach ($baris as $b) {
        if (!is_array($b)) {
            continue;
        }
        $idMentah = $b['id_produk'] ?? 0;
        $nilaiMentah = $b['stok_fisik'] ?? '';
        $id = is_scalar($idMentah) ? (int) $idMentah : 0;
        $nilai = is_scalar($nilaiMentah) ? trim((string) $nilaiMentah) : '';
        if ($id <= 0 || $nilai === '') {
            continue;
        }
        if (!preg_match('/^\d+$/', $nilai) || strlen($nilai) > 10 || (int) $nilai > 2147483647) {
            throw new RuntimeException('Stok fisik harus berupa angka bulat minimal 0.');
        }

        $ketMentah = $b['keterangan'] ?? '';
        $ket = is_scalar($ketMentah) ? trim((string) $ketMentah) : '';
        $panjang = function_exists('mb_strlen') ? mb_strlen($ket) : strlen($ket);
        if ($panjang > 255) {
            throw new RuntimeException('Catatan maksimal 255 karakter.');
        }

        $hitung[$id] = ['fisik' => (int) $nilai, 'keterangan' => $ket];
    }

    if (!$hitung) {
        throw new RuntimeException('Isi minimal satu stok fisik.');
    }

    $nomor = null;
    $perubahan = [];

    $pdo->beginTransaction();

    try {
        $ids = array_keys($hitung);
        $tanda = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id_produk, nama_produk, stok FROM produk WHERE id_produk IN ($tanda) ORDER BY id_produk FOR UPDATE");
        $stmt->execute($ids);
        $produk = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id_produk');

        foreach ($hitung as $id => $b) {
            if (!isset($produk[$id])) {
                throw new RuntimeException('Produk tidak ditemukan. Muat ulang halaman.');
            }

            $sebelum = (int) $produk[$id]['stok'];
            $selisih = $b['fisik'] - $sebelum;
            if ($selisih === 0) {
                continue;
            }
            if ($b['keterangan'] === '') {
                throw new RuntimeException('Catatan wajib diisi untuk ' . $produk[$id]['nama_produk'] . ' karena stok fisik berbeda.');
            }

            $perubahan[] = [
                'id_produk' => $id,
                'sebelum' => $sebelum,
                'sesudah' => $b['fisik'],
                'selisih' => $selisih,
                'keterangan' => $b['keterangan'],
            ];
        }

        if ($perubahan) {
            $nomor = nomor_transaksi('opname');
            $waktu = $tanggal . ' ' . date('H:i:s');

            $ubah = $pdo->prepare('UPDATE produk SET stok = ? WHERE id_produk = ?');
            $catat = $pdo->prepare(
                "INSERT INTO mutasi_stok
                    (id_produk, id_user, id_pemasok, no_transaksi, jenis, alasan,
                     jumlah, stok_sebelum, stok_sesudah, tanggal, keterangan)
                 VALUES (?, ?, NULL, ?, 'opname', 'stock opname', ?, ?, ?, ?, ?)"
            );

            foreach ($perubahan as $p) {
                $ubah->execute([$p['sesudah'], $p['id_produk']]);
                $catat->execute([
                    $p['id_produk'],
                    (int) $kepala['id_user'],
                    $nomor,
                    $p['selisih'],
                    $p['sebelum'],
                    $p['sesudah'],
                    $waktu,
                    $p['keterangan'],
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal menyimpan stock opname: ' . $e->getMessage());
        throw $e instanceof RuntimeException ? $e : new RuntimeException('Gagal menyimpan stock opname. Coba lagi.');
    }

    return [
        'nomor' => $nomor,
        'produk' => count($perubahan),
        'selisih' => array_sum(array_column($perubahan, 'selisih')),
    ];
}
