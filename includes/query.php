<?php
// Semua SQL halaman dikumpulkan di sini supaya tidak tersebar di view.
require_once __DIR__ . '/koneksi.php';

function ambil_produk(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT p.*, k.nama_kategori
           FROM produk p
           JOIN kategori k USING (id_kategori)
          ORDER BY p.nama_produk'
    )->fetchAll();
}

function ambil_produk_id(int $id): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT p.*, k.nama_kategori
           FROM produk p
           JOIN kategori k USING (id_kategori)
          WHERE p.id_produk = ?'
    );
    $stmt->execute([$id]);
    $hasil = $stmt->fetch();
    return $hasil ?: null;
}

function ambil_kategori(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
                COUNT(p.id_produk) AS jumlah_produk
           FROM kategori k
      LEFT JOIN produk p USING (id_kategori)
       GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
       ORDER BY k.nama_kategori'
    )->fetchAll();
}

function ambil_pemasok(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT ps.id_pemasok, ps.nama_pemasok, ps.nama_kontak, ps.no_telp, ps.alamat,
                (SELECT MAX(m.tanggal) FROM mutasi_stok m
                  WHERE m.jenis = \'masuk\' AND m.id_pemasok = ps.id_pemasok) AS pasokan_terakhir,
                (SELECT COUNT(DISTINCT m.no_transaksi) FROM mutasi_stok m
                  WHERE m.jenis = \'masuk\' AND m.id_pemasok = ps.id_pemasok
                    AND m.tanggal >= date_trunc(\'month\', CURRENT_DATE)) AS transaksi_bulan_ini
           FROM pemasok ps
          ORDER BY ps.nama_pemasok'
    )->fetchAll();
}

// Produk yang dipasok pemasok pada bulan berjalan (akumulasi unit masuk).
function ambil_produk_pasokan_bulan_ini(int $id_pemasok): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT p.nama_produk, SUM(m.jumlah)::int AS jumlah, p.satuan
           FROM mutasi_stok m
           JOIN produk p USING (id_produk)
          WHERE m.jenis = \'masuk\'
            AND m.id_pemasok = :id
            AND m.tanggal >= date_trunc(\'month\', CURRENT_DATE)
       GROUP BY p.id_produk, p.nama_produk, p.satuan
       ORDER BY p.nama_produk'
    );
    $stmt->execute([':id' => $id_pemasok]);
    return $stmt->fetchAll();
}

// Riwayat transaksi pasokan terakhir, dikelompokkan per nomor transaksi.
function ambil_riwayat_pasokan(int $id_pemasok, int $limit = 5): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT m.no_transaksi, MIN(m.tanggal) AS tanggal,
                COUNT(*)::int AS jml_produk, SUM(m.jumlah)::int AS total_unit
           FROM mutasi_stok m
          WHERE m.jenis = \'masuk\'
            AND m.id_pemasok = :id
       GROUP BY m.no_transaksi
       ORDER BY MIN(m.tanggal) DESC, m.no_transaksi DESC
          LIMIT :batas'
    );
    $stmt->bindValue(':id', $id_pemasok, PDO::PARAM_INT);
    $stmt->bindValue(':batas', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function ambil_pemasok_id(int $id): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT id_pemasok, nama_pemasok, nama_kontak, no_telp, alamat
           FROM pemasok
          WHERE id_pemasok = ?'
    );
    $stmt->execute([$id]);
    $hasil = $stmt->fetch();
    return $hasil ?: null;
}

// @return int id_pemasok baru
function tambah_pemasok(string $nama, ?string $kontak, ?string $telp, ?string $alamat): int
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO pemasok (nama_pemasok, nama_kontak, no_telp, alamat)
         VALUES (?, ?, ?, ?)
         RETURNING id_pemasok'
    );
    $stmt->execute([$nama, $kontak, $telp, $alamat]);
    return (int) $stmt->fetchColumn();
}

function ubah_pemasok(int $id_pemasok, string $nama, ?string $kontak, ?string $telp, ?string $alamat): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'UPDATE pemasok
            SET nama_pemasok = ?, nama_kontak = ?, no_telp = ?, alamat = ?
          WHERE id_pemasok = ?'
    );
    return $stmt->execute([$nama, $kontak, $telp, $alamat, $id_pemasok]);
}

function ambil_pengguna(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT id_user, nama, username, role, sesi_jaga, is_aktif, last_login
           FROM users
          ORDER BY role, nama'
    )->fetchAll();
}

// ---- Pengguna: tambah/ubah/reset password/toggle status ----

function username_sudah_dipakai(string $username, ?int $abaikan_id = null): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT 1 FROM users
          WHERE username = ?
            AND (?::int IS NULL OR id_user <> ?::int)
          LIMIT 1'
    );
    $stmt->execute([$username, $abaikan_id, $abaikan_id]);
    return (bool) $stmt->fetch();
}

function tambah_pengguna(string $nama, string $username, string $password, string $role, ?string $sesi_jaga): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
         VALUES (?, ?, ?, ?, ?, TRUE)'
    );
    return $stmt->execute([
        $nama, $username,
        password_hash($password, PASSWORD_DEFAULT),
        $role, $sesi_jaga,
    ]);
}

function ubah_pengguna(int $id_user, string $nama, string $username, ?string $sesi_jaga): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'UPDATE users
            SET nama = ?, username = ?, sesi_jaga = ?
          WHERE id_user = ?'
    );
    return $stmt->execute([$nama, $username, $sesi_jaga, $id_user]);
}

function ubah_password_pengguna(int $id_user, string $password): bool
{
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?');
    return $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id_user]);
}

function toggle_status_pengguna(int $id_user, bool $status): bool
{
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET is_aktif = ? WHERE id_user = ?');
    return $stmt->execute([$status, $id_user]);
}

// Riwayat stock opname dikelompokkan per nomor SO. Hanya produk yang
// selisih yang punya baris mutasi, jadi jml_item = item yang disesuaikan.
function riwayat_opname(int $batas = 10): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT m.no_transaksi, MIN(m.tanggal) AS tanggal, u.nama,
                COUNT(*) AS jml_item, SUM(m.jumlah) AS total_selisih
           FROM mutasi_stok m
           JOIN users u USING (id_user)
          WHERE m.jenis = 'opname'
       GROUP BY m.no_transaksi, u.nama
       ORDER BY MIN(m.tanggal) DESC, m.no_transaksi DESC
          LIMIT :batas"
    );
    $stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Baris mutasi hari ini (bukan per transaksi) untuk panel samping;
// pemasok hanya terisi pada mutasi barang masuk.
function mutasi_terakhir(string $jenis, int $batas = 5): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT m.no_transaksi, m.tanggal, m.jumlah,
                pr.nama_produk, pr.satuan, ps.nama_pemasok
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
      LEFT JOIN pemasok ps USING (id_pemasok)
          WHERE m.jenis = :jenis
            AND m.tanggal::date = CURRENT_DATE
       ORDER BY m.tanggal DESC
          LIMIT :batas'
    );
    $stmt->bindValue(':jenis', $jenis);
    $stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
