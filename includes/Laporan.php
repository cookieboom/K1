<?php
// Laporan persediaan & riwayat mutasi (PRD 5.10). Sistem ini murni inventaris:
// tidak ada tabel penjualan, jadi semua angka dihitung dari mutasi_stok
// (jenis: 'masuk' | 'keluar' | 'opname') digabung dengan produk, users, pemasok.
require_once __DIR__ . '/koneksi.php';

const JENIS_MUTASI = ['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar', 'opname' => 'Stock opname'];
const PER_HALAMAN = 15;

function tanggal_valid($nilai): ?string
{
    $nilai = is_string($nilai) ? trim($nilai) : '';
    $d = DateTime::createFromFormat('!Y-m-d', $nilai);
    return ($d && $d->format('Y-m-d') === $nilai) ? $nilai : null;
}

// Menormalkan filter dari $_GET (RPT-1): periode, jenis, kategori, petugas.
function filter_laporan(array $src): array
{
    $dari = tanggal_valid($src['dari'] ?? '') ?? date('Y-m-01');
    $sampai = tanggal_valid($src['sampai'] ?? '') ?? date('Y-m-d');
    if ($dari > $sampai) {
        [$dari, $sampai] = [$sampai, $dari];
    }

    $jenis = is_string($src['jenis'] ?? null) ? $src['jenis'] : '';

    return [
        'dari' => $dari,
        'sampai' => $sampai,
        'jenis' => isset(JENIS_MUTASI[$jenis]) ? $jenis : '',
        'kategori' => max(0, (int) ($src['kategori'] ?? 0)),
        'petugas' => max(0, (int) ($src['petugas'] ?? 0)),
    ];
}

// Batas waktu: [awal periode 00:00, hari setelah akhir periode 00:00).
function batas_waktu(array $f): array
{
    return [
        $f['dari'] . ' 00:00:00',
        date('Y-m-d', strtotime($f['sampai'] . ' +1 day')) . ' 00:00:00',
    ];
}

// WHERE untuk mutasi_stok m JOIN produk pr. $lengkap = true menambahkan filter
// jenis dan petugas (dipakai tabel riwayat); rekap hanya memakai periode dan
// kategori supaya rumus Stok awal + Masuk - Keluar ± Opname = Stok akhir (RPT-5)
// tetap berlaku utuh.
function where_mutasi(array $f, bool $lengkap): array
{
    [$awal, $akhir] = batas_waktu($f);
    $where = ['m.tanggal >= CAST(:awal AS timestamp)', 'm.tanggal < CAST(:akhir AS timestamp)'];
    $param = [':awal' => $awal, ':akhir' => $akhir];

    if ($f['kategori'] > 0) {
        $where[] = 'pr.id_kategori = :kategori';
        $param[':kategori'] = $f['kategori'];
    }
    if ($lengkap && $f['jenis'] !== '') {
        $where[] = 'm.jenis = :jenis';
        $param[':jenis'] = $f['jenis'];
    }
    if ($lengkap && $f['petugas'] > 0) {
        $where[] = 'm.id_user = :petugas';
        $param[':petugas'] = $f['petugas'];
    }

    return [implode(' AND ', $where), $param];
}

function ambil_petugas(): array
{
    global $pdo;
    return $pdo->query('SELECT id_user, nama FROM users ORDER BY nama')->fetchAll(PDO::FETCH_ASSOC);
}

// Total stok semua produk (terfilter kategori) pada saat $waktu: stok_sesudah
// mutasi terakhir sebelum $waktu; bila produk belum pernah bergerak sebelum itu,
// stok_sebelum mutasi pertama sesudahnya; bila tidak pernah bergerak, stok kini.
function total_stok_pada(string $waktu, int $kategori): int
{
    global $pdo;

    $sql = "SELECT COALESCE(SUM(COALESCE(
                (SELECT m.stok_sesudah FROM mutasi_stok m
                  WHERE m.id_produk = p.id_produk AND m.tanggal < CAST(:t1 AS timestamp)
                  ORDER BY m.tanggal DESC, m.id_mutasi DESC LIMIT 1),
                (SELECT m.stok_sebelum FROM mutasi_stok m
                  WHERE m.id_produk = p.id_produk AND m.tanggal >= CAST(:t2 AS timestamp)
                  ORDER BY m.tanggal, m.id_mutasi LIMIT 1),
                p.stok)), 0)
              FROM produk p";
    $param = [':t1' => $waktu, ':t2' => $waktu];
    if ($kategori > 0) {
        $sql .= ' WHERE p.id_kategori = :kategori';
        $param[':kategori'] = $kategori;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    return (int) $stmt->fetchColumn();
}

// Kartu rekapitulasi (RPT-2) + pemeriksaan integritas (RPT-5).
function rekap_laporan(array $f): array
{
    global $pdo;

    [$where, $param] = where_mutasi($f, false);
    $stmt = $pdo->prepare(
        "SELECT
            COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'masuk'), 0) AS masuk_unit,
            COUNT(DISTINCT m.no_transaksi) FILTER (WHERE m.jenis = 'masuk') AS masuk_transaksi,
            COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'keluar'), 0) AS keluar_unit,
            COUNT(DISTINCT m.no_transaksi) FILTER (WHERE m.jenis = 'keluar') AS keluar_transaksi,
            COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'keluar' AND m.alasan = 'terjual'), 0) AS terjual,
            COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'keluar' AND m.alasan = 'rusak'), 0) AS rusak,
            COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'keluar' AND m.alasan = 'kedaluwarsa'), 0) AS kedaluwarsa,
            COALESCE(SUM(m.stok_sesudah - m.stok_sebelum) FILTER (WHERE m.jenis = 'opname'), 0) AS opname_selisih,
            COUNT(DISTINCT m.no_transaksi) FILTER (WHERE m.jenis = 'opname') AS opname_transaksi
           FROM mutasi_stok m
           JOIN produk pr ON pr.id_produk = m.id_produk
          WHERE $where"
    );
    $stmt->execute($param);
    $r = array_map('intval', $stmt->fetch(PDO::FETCH_ASSOC));

    [$awal, $akhir] = batas_waktu($f);
    $r['stok_awal'] = total_stok_pada($awal, $f['kategori']);
    $r['stok_akhir'] = total_stok_pada($akhir, $f['kategori']);
    $r['keluar_tanpa_alasan'] = $r['keluar_unit'] - $r['terjual'] - $r['rusak'] - $r['kedaluwarsa'];

    // Selisih 0 = angka cocok. Tidak 0 berarti ada stok yang berubah di luar
    // catatan mutasi (mis. produk diubah langsung) atau transaksi bertanggal mundur.
    $r['selisih'] = $r['stok_akhir'] - ($r['stok_awal'] + $r['masuk_unit'] - $r['keluar_unit'] + $r['opname_selisih']);

    return $r;
}

function hitung_riwayat(array $f): int
{
    global $pdo;
    [$where, $param] = where_mutasi($f, true);
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM mutasi_stok m JOIN produk pr ON pr.id_produk = m.id_produk WHERE $where"
    );
    $stmt->execute($param);
    return (int) $stmt->fetchColumn();
}

// Tabel riwayat mutasi (RPT-3). $batas/$mulai null = semua baris (untuk unduhan).
function ambil_riwayat(array $f, ?int $batas = null, int $mulai = 0): array
{
    global $pdo;

    [$where, $param] = where_mutasi($f, true);
    $sql = "SELECT m.id_mutasi, m.tanggal, m.no_transaksi, m.jenis, m.alasan, m.jumlah,
                   m.stok_sebelum, m.stok_sesudah, m.keterangan,
                   pr.nama_produk, pr.satuan, u.nama AS petugas, ps.nama_pemasok
              FROM mutasi_stok m
              JOIN produk pr ON pr.id_produk = m.id_produk
              JOIN users u ON u.id_user = m.id_user
         LEFT JOIN pemasok ps ON ps.id_pemasok = m.id_pemasok
             WHERE $where
          ORDER BY m.tanggal DESC, m.id_mutasi DESC";
    if ($batas !== null) {
        $sql .= ' LIMIT :batas OFFSET :mulai';
    }

    $stmt = $pdo->prepare($sql);
    foreach ($param as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($batas !== null) {
        $stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
        $stmt->bindValue(':mulai', $mulai, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Kolom "Keterangan": alasan untuk barang keluar, nama pemasok untuk barang masuk.
function keterangan_mutasi(array $m): string
{
    if ($m['jenis'] === 'masuk') {
        return (string) ($m['nama_pemasok'] ?? '-');
    }
    if ($m['jenis'] === 'keluar') {
        return $m['alasan'] ? ucfirst((string) $m['alasan']) : '-';
    }
    return (string) ($m['keterangan'] ?? '') !== '' ? (string) $m['keterangan'] : 'Penyesuaian stok';
}

// Perubahan stok bertanda. Untuk opname dihitung dari stok sebelum/sesudah,
// bukan dari kolom jumlah.
function perubahan_stok(array $m): int
{
    if ($m['jenis'] === 'masuk') {
        return (int) $m['jumlah'];
    }
    if ($m['jenis'] === 'keluar') {
        return -(int) $m['jumlah'];
    }
    return (int) $m['stok_sesudah'] - (int) $m['stok_sebelum'];
}

function format_perubahan(int $n): string
{
    return ($n > 0 ? '+' : '') . $n;
}
