<?php
// Data pemasok. Kolom mengikuti sql/01_schema.sql:
//   pemasok(id_pemasok, nama_pemasok, nama_kontak, no_telp, alamat)
// Riwayat pasokan tidak punya tabel sendiri: diambil dari mutasi_stok
// dengan jenis = 'masuk' dan id_pemasok terisi.
require_once __DIR__ . '/koneksi.php';

// Daftar kartu pemasok (SUP-1), opsional dicari lewat nama pemasok / nama kontak.
function ambil_daftar_pemasok(string $kata = ''): array
{
    global $pdo;

    $sql = "SELECT ps.id_pemasok, ps.nama_pemasok, ps.nama_kontak, ps.no_telp, ps.alamat,
                   (SELECT MAX(m.tanggal)
                      FROM mutasi_stok m
                     WHERE m.id_pemasok = ps.id_pemasok AND m.jenis = 'masuk') AS terakhir_kirim,
                   (SELECT COUNT(DISTINCT m.no_transaksi)
                      FROM mutasi_stok m
                     WHERE m.id_pemasok = ps.id_pemasok AND m.jenis = 'masuk'
                       AND m.tanggal >= date_trunc('month', CURRENT_DATE)) AS transaksi_bulan_ini,
                   (SELECT COUNT(DISTINCT m.no_transaksi)
                      FROM mutasi_stok m
                     WHERE m.id_pemasok = ps.id_pemasok AND m.jenis = 'masuk') AS total_transaksi,
                   (SELECT string_agg(DISTINCT k.nama_kategori, ', ' ORDER BY k.nama_kategori)
                      FROM mutasi_stok m
                      JOIN produk pr ON pr.id_produk = m.id_produk
                      JOIN kategori k ON k.id_kategori = pr.id_kategori
                     WHERE m.id_pemasok = ps.id_pemasok AND m.jenis = 'masuk') AS kategori_pasokan
              FROM pemasok ps";

    $param = [];
    if ($kata !== '') {
        $sql .= ' WHERE ps.nama_pemasok ILIKE :k1 OR ps.nama_kontak ILIKE :k2';
        $like = '%' . addcslashes($kata, '%_\\') . '%';
        $param = [':k1' => $like, ':k2' => $like];
    }
    $sql .= ' ORDER BY ps.nama_pemasok';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ambil_pemasok_id(int $id): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT id_pemasok, nama_pemasok, nama_kontak, no_telp, alamat
           FROM pemasok WHERE id_pemasok = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Produk yang dipasok bulan ini (SUP-2), dijumlah per produk.
function pasokan_bulan_ini(int $id_pemasok): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT pr.nama_produk, pr.satuan, SUM(m.jumlah) AS total
           FROM mutasi_stok m
           JOIN produk pr ON pr.id_produk = m.id_produk
          WHERE m.id_pemasok = ? AND m.jenis = 'masuk'
            AND m.tanggal >= date_trunc('month', CURRENT_DATE)
          GROUP BY pr.id_produk, pr.nama_produk, pr.satuan
          ORDER BY total DESC, pr.nama_produk"
    );
    $stmt->execute([$id_pemasok]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Riwayat pasokan per nomor BM (SUP-2): tanggal, ragam produk, total unit.
function riwayat_pasokan(int $id_pemasok, int $batas = 20): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT m.no_transaksi, MIN(m.tanggal) AS tanggal,
                COUNT(DISTINCT m.id_produk) AS ragam_produk,
                SUM(m.jumlah) AS total_unit
           FROM mutasi_stok m
          WHERE m.id_pemasok = :id AND m.jenis = 'masuk'
          GROUP BY m.no_transaksi
          ORDER BY MIN(m.tanggal) DESC, m.no_transaksi DESC
          LIMIT :batas"
    );
    $stmt->bindValue(':id', $id_pemasok, PDO::PARAM_INT);
    $stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function pemasok_punya_riwayat(int $id_pemasok): bool
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT EXISTS (SELECT 1 FROM mutasi_stok WHERE id_pemasok = ?)');
    $stmt->execute([$id_pemasok]);
    return (bool) $stmt->fetchColumn();
}

// Merapikan dan memvalidasi isian form. Batas panjang = ukuran kolom di skema.
// Mengembalikan [data, pesanError]; pesanError null bila lolos.
function validasi_pemasok(array $in): array
{
    $nama = trim((string) ($in['nama_pemasok'] ?? ''));
    $kontak = trim((string) ($in['nama_kontak'] ?? ''));
    $telp = trim((string) ($in['no_telp'] ?? ''));
    $alamat = trim((string) ($in['alamat'] ?? ''));

    $data = [
        'nama_pemasok' => $nama,
        'nama_kontak' => $kontak === '' ? null : $kontak,
        'no_telp' => $telp === '' ? null : $telp,
        'alamat' => $alamat === '' ? null : $alamat,
    ];

    if ($nama === '') {
        return [$data, 'Nama pemasok wajib diisi.'];
    }
    if (mb_strlen($nama) > 255) {
        return [$data, 'Nama pemasok maksimal 255 karakter.'];
    }
    if (mb_strlen($kontak) > 255) {
        return [$data, 'Nama kontak maksimal 255 karakter.'];
    }
    if (mb_strlen($telp) > 30) {
        return [$data, 'Nomor telepon maksimal 30 karakter.'];
    }
    if ($telp !== '' && !preg_match('/^[0-9+\-\s().]+$/', $telp)) {
        return [$data, 'Nomor telepon hanya boleh berisi angka, spasi, dan tanda + - ( ).'];
    }
    if (mb_strlen($alamat) > 255) {
        return [$data, 'Alamat maksimal 255 karakter.'];
    }

    return [$data, null];
}

// Tambah (id null) atau ubah pemasok. Mengembalikan ['ok' => bool, 'pesan' => string, 'id' => ?int].
function simpan_pemasok(?int $id, array $in): array
{
    global $pdo;

    [$d, $error] = validasi_pemasok($in);
    if ($error !== null) {
        return ['ok' => false, 'pesan' => $error, 'id' => $id];
    }

    try {
        if ($id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO pemasok (nama_pemasok, nama_kontak, no_telp, alamat)
                 VALUES (?, ?, ?, ?) RETURNING id_pemasok'
            );
            $stmt->execute([$d['nama_pemasok'], $d['nama_kontak'], $d['no_telp'], $d['alamat']]);
            return ['ok' => true, 'pesan' => 'Pemasok "' . $d['nama_pemasok'] . '" ditambahkan.', 'id' => (int) $stmt->fetchColumn()];
        }

        $stmt = $pdo->prepare(
            'UPDATE pemasok SET nama_pemasok = ?, nama_kontak = ?, no_telp = ?, alamat = ?
              WHERE id_pemasok = ?'
        );
        $stmt->execute([$d['nama_pemasok'], $d['nama_kontak'], $d['no_telp'], $d['alamat'], $id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'pesan' => 'Pemasok tidak ditemukan.', 'id' => null];
        }
        return ['ok' => true, 'pesan' => 'Data pemasok diperbarui.', 'id' => $id];
    } catch (PDOException $e) {
        error_log('Gagal menyimpan pemasok: ' . $e->getMessage());
        return ['ok' => false, 'pesan' => 'Gagal menyimpan pemasok. Coba lagi.', 'id' => $id];
    }
}

// SUP-4: pemasok yang punya riwayat barang masuk tidak boleh dihapus.
// Pengecekan dan penghapusan satu pernyataan SQL, jadi tidak ada celah
// antara "cek" dan "hapus" bila ada barang masuk yang baru tercatat.
function hapus_pemasok(int $id): array
{
    global $pdo;

    try {
        $stmt = $pdo->prepare(
            'DELETE FROM pemasok
              WHERE id_pemasok = :id
                AND NOT EXISTS (SELECT 1 FROM mutasi_stok m WHERE m.id_pemasok = :id2)'
        );
        $stmt->execute([':id' => $id, ':id2' => $id]);

        if ($stmt->rowCount() === 1) {
            return ['ok' => true, 'pesan' => 'Pemasok dihapus.'];
        }

        return ambil_pemasok_id($id) === null
            ? ['ok' => false, 'pesan' => 'Pemasok tidak ditemukan.']
            : ['ok' => false, 'pesan' => 'Pemasok ini punya riwayat barang masuk, jadi tidak bisa dihapus.'];
    } catch (PDOException $e) {
        error_log('Gagal menghapus pemasok: ' . $e->getMessage());
        return ['ok' => false, 'pesan' => 'Gagal menghapus pemasok. Coba lagi.'];
    }
}
