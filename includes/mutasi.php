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

// Validasi ketat tanggal kedaluwarsa batch. Kosong/absen = tanpa kedaluwarsa.
function tanggal_expired($nilai): ?string
{
    if ($nilai === null) {
        return null;
    }
    if (!is_scalar($nilai)) {
        throw new RuntimeException('Tanggal kedaluwarsa tidak valid.');
    }

    $tanggal = trim((string) $nilai);
    if ($tanggal === '') {
        return null;
    }

    $t = DateTime::createFromFormat('!Y-m-d', $tanggal);
    if (!$t || $t->format('Y-m-d') !== $tanggal) {
        throw new RuntimeException('Tanggal kedaluwarsa "' . $tanggal . '" tidak valid. Gunakan format tahun-bulan-hari.');
    }

    return $tanggal;
}

// Mengambil kiriman tabel mutasi dari form. id_produk[] dan jumlah[] harus
// sejajar; alasan[] dan kedaluwarsa[] opsional (masing-masing untuk barang
// keluar dan barang masuk).
function baris_dari_post(): array
{
    $ids = $_POST['id_produk'] ?? [];
    $jumlah = $_POST['jumlah'] ?? [];
    $alasan = $_POST['alasan'] ?? [];
    $kedaluwarsa = $_POST['kedaluwarsa'] ?? [];

    if (!is_array($ids) || !is_array($jumlah) || count($ids) !== count($jumlah)) {
        throw new RuntimeException('Data barang tidak valid. Muat ulang halaman.');
    }
    // Form barang keluar tidak mengirim kedaluwarsa[]; bila dikirim harus sejajar.
    if ($kedaluwarsa !== [] && (!is_array($kedaluwarsa) || count($kedaluwarsa) !== count($ids))) {
        throw new RuntimeException('Data kedaluwarsa tidak valid. Muat ulang halaman.');
    }

    $baris = [];
    foreach (array_values($ids) as $i => $id) {
        $baris[] = [
            'id_produk' => (int) $id,
            'jumlah' => (int) ($jumlah[$i] ?? 0),
            'alasan' => is_array($alasan) ? ($alasan[$i] ?? null) : null,
            'kedaluwarsa' => is_array($kedaluwarsa) ? ($kedaluwarsa[$i] ?? '') : '',
        ];
    }

    return $baris;
}

// FEFO: potong sisa_batch dari batch masuk yang paling dekat/lewat
// kedaluwarsa lebih dulu. Stok lama tanpa batch tidak ikut dipotong.
function kurangi_batch_fefo(int $id_produk, int $jumlah): void
{
    global $pdo;
    if ($jumlah <= 0) {
        return;
    }

    $stmt = $pdo->prepare(
        "SELECT id_mutasi, sisa_batch
           FROM mutasi_stok
          WHERE id_produk = ? AND jenis = 'masuk' AND sisa_batch > 0
       ORDER BY tanggal_expired ASC NULLS LAST, tanggal ASC, id_mutasi ASC
             FOR UPDATE"
    );
    $stmt->execute([$id_produk]);
    $batch = $stmt->fetchAll();

    $ubah = $pdo->prepare('UPDATE mutasi_stok SET sisa_batch = sisa_batch - ? WHERE id_mutasi = ?');
    $sisa = $jumlah;
    foreach ($batch as $b) {
        if ($sisa <= 0) {
            break;
        }
        $ambil = min($sisa, (int) $b['sisa_batch']);
        $ubah->execute([$ambil, (int) $b['id_mutasi']]);
        $sisa -= $ambil;
    }
}

// $kepala: jenis (masuk|keluar), tanggal (Y-m-d), id_user, id_pemasok (masuk).
// Mengembalikan ringkasan: nomor, produk, unit.
function catat_transaksi(array $kepala, array $baris): array
{
    global $pdo;

    $masuk = ($kepala['jenis'] ?? '') === 'masuk';

    // Pertahanan kedua: tolak tanggal kalender tidak wajar sebelum ke DB.
    $tanggalNilai = $kepala['tanggal'] ?? '';
    $tanggal = is_string($tanggalNilai) ? trim($tanggalNilai) : '';
    $cekTanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);
    if (!$cekTanggal || $cekTanggal->format('Y-m-d') !== $tanggal) {
        throw new RuntimeException('Tanggal tidak valid.');
    }

    // Tanggal masa depan akan mencampur stok hari ini dengan transaksi yang
    // belum terjadi dan merusak neraca laporan (stok awal + arus ≠ stok akhir).
    if ($tanggal > date('Y-m-d')) {
        throw new RuntimeException('Tanggal transaksi tidak boleh melebihi hari ini.');
    }

    // Baris tanpa jumlah dilewati. Produk ganda digabung, kecuali barang masuk
    // dengan tanggal kedaluwarsa berbeda: tiap tanggal adalah batch tersendiri.
    $gabung = [];
    $alasan = [];
    $expired = [];
    $idProduk = [];
    foreach ($baris as $b) {
        $id = (int) ($b['id_produk'] ?? 0);
        $jumlah = (int) ($b['jumlah'] ?? 0);
        if ($id <= 0 || $jumlah <= 0) {
            continue;
        }
        $exp = $masuk ? tanggal_expired($b['kedaluwarsa'] ?? null) : null;
        $kunci = $masuk ? $id . '|' . ($exp ?? '') : (string) $id;
        $gabung[$kunci] = ($gabung[$kunci] ?? 0) + $jumlah;
        $alasan[$kunci] = $alasan[$kunci] ?? alasan_mutasi($b['alasan'] ?? null);
        $expired[$kunci] = $exp;
        $idProduk[$kunci] = $id;
    }

    if (!$gabung) {
        throw new RuntimeException('Isi jumlah minimal satu barang.');
    }

    $pdo->beginTransaction();

    try {
        $ids = array_values(array_unique($idProduk));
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
            foreach ($gabung as $kunci => $jumlah) {
                $id = $idProduk[$kunci];
                $stok = (int) $produk[$id]['stok'];
                if ($jumlah > $stok) {
                    throw new RuntimeException('Jumlah keluar melebihi stok ' . $produk[$id]['nama_produk'] . ' (' . $stok . ' tersisa).');
                }
            }
        }

        $nomor = nomor_transaksi($masuk ? 'masuk' : 'keluar');
        $tanggal = $tanggal . ' ' . date('H:i:s');

        $ubah = $pdo->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ?');
        $catat = $pdo->prepare(
            'INSERT INTO mutasi_stok
                (id_produk, id_user, id_pemasok, no_transaksi, jenis, alasan, jumlah, stok_sebelum, stok_sesudah, tanggal, tanggal_expired, sisa_batch)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($gabung as $kunci => $jumlah) {
            $id = $idProduk[$kunci];
            $sebelum = (int) $produk[$id]['stok'];
            $sesudah = $masuk ? $sebelum + $jumlah : $sebelum - $jumlah;
            $produk[$id]['stok'] = $sesudah;

            $ubah->execute([$masuk ? $jumlah : -$jumlah, $id]);
            $catat->execute([
                $id,
                (int) $kepala['id_user'],
                $masuk ? ($kepala['id_pemasok'] ?? null) : null,
                $nomor,
                $masuk ? 'masuk' : 'keluar',
                $masuk ? null : $alasan[$kunci],
                $jumlah,
                $sebelum,
                $sesudah,
                $tanggal,
                $masuk ? $expired[$kunci] : null,
                $masuk ? $jumlah : null,
            ]);

            if (!$masuk) {
                kurangi_batch_fefo($id, $jumlah);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal menyimpan mutasi: ' . $e->getMessage());
        if ($e instanceof RuntimeException && !$e instanceof PDOException) {
            throw $e;
        }
        throw new RuntimeException('Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.');
    }

    return ['nomor' => $nomor, 'produk' => count($ids), 'unit' => array_sum($gabung)];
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

    // Tanggal masa depan akan mencampur stok hari ini dengan transaksi yang
    // belum terjadi dan merusak neraca laporan (stok awal + arus ≠ stok akhir).
    if ($tanggal > date('Y-m-d')) {
        throw new RuntimeException('Tanggal transaksi tidak boleh melebihi hari ini.');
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

                // Selisih minus berarti stok berkurang: potong batch FEFO juga.
                if ($p['selisih'] < 0) {
                    kurangi_batch_fefo($p['id_produk'], -$p['selisih']);
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal menyimpan stock opname: ' . $e->getMessage());
        if ($e instanceof RuntimeException && !$e instanceof PDOException) {
            throw $e;
        }
        throw new RuntimeException('Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.');
    }

    return [
        'nomor' => $nomor,
        'produk' => count($perubahan),
        'selisih' => array_sum(array_column($perubahan, 'selisih')),
    ];
}
