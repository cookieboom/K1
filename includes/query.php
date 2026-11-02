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
        'SELECT id_pemasok, nama_pemasok, nama_kontak, no_telp, alamat
           FROM pemasok
          ORDER BY nama_pemasok'
    )->fetchAll();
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
