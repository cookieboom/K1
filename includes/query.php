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

// Escape wildcard ILIKE agar input pengguna dicari apa adanya.
function pola_cari(string $q): string
{
    return '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

// Satu halaman data saja. Total dihitung dulu supaya nomor halaman di luar
// jangkauan dijepit ke halaman terakhir.
function ambil_halaman(string $pilih, string $dari, array $nilai, string $urut, int $per, int $hal): array
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM (SELECT 1 $dari) t");
    $stmt->execute($nilai);
    $total = (int) $stmt->fetchColumn();
    $total_hal = max(1, (int) ceil($total / $per));
    $hal = min(max(1, $hal), $total_hal);
    $stmt = $pdo->prepare("SELECT $pilih $dari ORDER BY $urut LIMIT $per OFFSET " . ($hal - 1) * $per);
    $stmt->execute($nilai);
    return ['baris' => $stmt->fetchAll(), 'total' => $total, 'hal' => $hal, 'total_hal' => $total_hal, 'per' => $per];
}

function halaman_produk(string $q, string $kat, int $per, int $hal, string $urut = 'p.nama_produk, p.id_produk', int $id_kategori = 0): array
{
    $syarat = [];
    $nilai = [];
    if ($kat !== '') {
        $syarat[] = 'k.nama_kategori = :kat';
        $nilai[':kat'] = $kat;
    }
    if ($id_kategori > 0) {
        $syarat[] = 'p.id_kategori = :id_kategori';
        $nilai[':id_kategori'] = $id_kategori;
    }
    if ($q !== '') {
        // PostgreSQL strpos() berbasis 1 dan mengembalikan 0 bila tidak ada,
        // jadi wildcard eksplisit lebih jelas sekaligus aman dari % dan _.
        $cari = pola_cari($q);
        $syarat[] = "(p.nama_produk ILIKE :q1 ESCAPE '!' OR p.kode_produk ILIKE :q2 ESCAPE '!')";
        $nilai[':q1'] = $nilai[':q2'] = $cari;
    }
    return ambil_halaman(
        'p.*, k.nama_kategori',
        'FROM produk p JOIN kategori k USING (id_kategori)' . ($syarat ? ' WHERE ' . implode(' AND ', $syarat) : ''),
        $nilai, $urut, $per, $hal
    );
}

function halaman_kategori(string $q, int $per, int $hal): array
{
    return ambil_halaman(
        'k.id_kategori, k.nama_kategori, k.deskripsi, COUNT(p.id_produk) AS jumlah_produk',
        'FROM kategori k LEFT JOIN produk p USING (id_kategori)'
            . ($q !== '' ? " WHERE k.nama_kategori ILIKE :q ESCAPE '!'" : '')
            . ' GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi',
        $q !== '' ? [':q' => pola_cari($q)] : [], 'k.nama_kategori', $per, $hal
    );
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

function ambil_kategori_id(int $id): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT id_kategori, nama_kategori, deskripsi FROM kategori WHERE id_kategori = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function jumlah_produk(): int
{
    global $pdo;
    return (int) $pdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
}

// Data lengkap produk untuk ekspor CSV. Produk tidak berelasi langsung ke
// pemasok (pemasok hanya lewat mutasi masuk), jadi tidak di-JOIN di sini.
function ambil_produk_ekspor(string $q = '', string $kat = ''): array
{
    global $pdo;
    $syarat = [];
    $nilai = [];
    if ($kat !== '') {
        $syarat[] = 'k.nama_kategori = :kat';
        $nilai[':kat'] = $kat;
    }
    if ($q !== '') {
        $cari = pola_cari($q);
        $syarat[] = "(p.nama_produk ILIKE :q1 ESCAPE '!' OR p.kode_produk ILIKE :q2 ESCAPE '!')";
        $nilai[':q1'] = $nilai[':q2'] = $cari;
    }
    $stmt = $pdo->prepare(
        'SELECT p.kode_produk, p.nama_produk, k.nama_kategori, p.satuan,
                p.harga_beli, p.harga_jual, p.stok, p.stok_minimum
           FROM produk p
           JOIN kategori k USING (id_kategori)'
        . ($syarat ? ' WHERE ' . implode(' AND ', $syarat) : '')
        . ' ORDER BY p.kode_produk'
    );
    $stmt->execute($nilai);
    return $stmt->fetchAll();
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

// Kunci duplikasi sama dengan idx_pemasok_identik_unique (4 kolom).
// @return array{0: bool, 1: bool} [identik, nama_sama]
function pemasok_duplikat(string $nama, ?string $kontak, ?string $telp, ?string $alamat, int $abaikan_id = 0): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT
            EXISTS (SELECT 1 FROM pemasok
                     WHERE id_pemasok <> :abaikan_a
                       AND LOWER(TRIM(nama_pemasok)) = LOWER(TRIM(:nama_a))
                       AND LOWER(TRIM(COALESCE(nama_kontak, ''))) = LOWER(TRIM(COALESCE(:kontak, '')))
                       AND LOWER(TRIM(COALESCE(no_telp, ''))) = LOWER(TRIM(COALESCE(:telp, '')))
                       AND LOWER(TRIM(COALESCE(alamat, ''))) = LOWER(TRIM(COALESCE(:alamat, '')))) AS identik,
            EXISTS (SELECT 1 FROM pemasok
                     WHERE id_pemasok <> :abaikan_b
                       AND LOWER(TRIM(nama_pemasok)) = LOWER(TRIM(:nama_b))) AS nama_sama"
    );
    $stmt->execute([
        ':abaikan_a' => $abaikan_id, ':nama_a' => $nama, ':kontak' => $kontak,
        ':telp' => $telp, ':alamat' => $alamat,
        ':abaikan_b' => $abaikan_id, ':nama_b' => $nama,
    ]);
    $hasil = $stmt->fetch();
    return [(bool) $hasil['identik'], (bool) $hasil['nama_sama']];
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

// Hapus pemasok hanya bila belum punya riwayat pasokan. FK mutasi_stok.id_pemasok
// adalah ON DELETE SET NULL, jadi riwayat harus dicek manual agar jejak
// pemasok tidak hilang dari laporan.
// @return array{0: bool, 1: string} [berhasil, pesan flash]
function hapus_pemasok(int $id): array
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT nama_pemasok FROM pemasok WHERE id_pemasok = ?');
    $stmt->execute([$id]);
    $nama = $stmt->fetchColumn();
    if ($nama === false) {
        return [false, 'Pemasok tidak ditemukan.'];
    }

    $stmt = $pdo->prepare('SELECT 1 FROM mutasi_stok WHERE id_pemasok = ? LIMIT 1');
    $stmt->execute([$id]);
    if ($stmt->fetchColumn()) {
        return [false, 'Pemasok ' . $nama . ' tidak bisa dihapus karena memiliki riwayat pasokan.'];
    }

    try {
        $pdo->prepare('DELETE FROM pemasok WHERE id_pemasok = ?')->execute([$id]);
        return [true, 'Pemasok ' . $nama . ' dihapus.'];
    } catch (PDOException $e) {
        // 23503 = foreign key: masih dirujuk data lain. Jangan bocorkan SQLSTATE.
        error_log('Gagal menghapus pemasok: ' . $e->getMessage());
        return [false, $e->getCode() === '23503'
            ? 'Pemasok tidak bisa dihapus karena masih terkait data lain.'
            : 'Pemasok gagal dihapus. Coba lagi.'];
    }
}

function ambil_pengguna(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT id_user, nama, username, email, role, sesi_jaga, is_aktif, last_login
           FROM users
          ORDER BY role, nama'
    )->fetchAll();
}

// ---- Pengguna: tambah/ubah/reset password/toggle status ----

// Username disimpan apa adanya, tetapi dibandingkan tanpa peduli huruf besar/
// kecil (sama dengan idx_users_username_lower_unique).
function username_sudah_dipakai(string $username, ?int $abaikan_id = null): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT 1 FROM users
          WHERE LOWER(username) = LOWER(?)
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

function ubah_pengguna(int $id_user, string $nama, string $username, ?string $sesi_jaga, ?string $email): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'UPDATE users
            SET nama = ?, username = ?, sesi_jaga = ?, email = ?
          WHERE id_user = ?'
    );
    return $stmt->execute([$nama, $username, $sesi_jaga, $email, $id_user]);
}

function ubah_password_pengguna(int $id_user, string $password): bool
{
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?');
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id_user]);
    return $stmt->rowCount() > 0;
}

function toggle_status_pengguna(int $id_user, bool $status): bool
{
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET is_aktif = ?::boolean WHERE id_user = ?');
    $stmt->bindValue(1, $status, PDO::PARAM_BOOL);
    $stmt->bindValue(2, $id_user, PDO::PARAM_INT);
    return $stmt->execute();
}

// ---- Laporan: rekap & riwayat mutasi ----
// $filter: jenis ('masuk'|'keluar'|'opname'), id_kategori, id_pencatat.
// Satu-satunya validator tanggal laporan: dipakai view untuk nilai form, dan
// pengaman bila fungsi di bawah dipanggil langsung (mis. handler unduh CSV).
function tanggal_laporan(string $tanggal, string $bawaan): string
{
    $tanggal = trim($tanggal);
    $t = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $t && $t->format('Y-m-d') === $tanggal ? $tanggal : $bawaan;
}

function saring_mutasi(array &$syarat, array &$nilai, array $filter): void
{
    if (in_array($filter['jenis'] ?? '', ['masuk', 'keluar', 'opname'], true)) {
        $syarat[] = 'm.jenis = :jenis_mutasi';
        $nilai[':jenis_mutasi'] = $filter['jenis'];
    }
    if ((int) ($filter['id_kategori'] ?? 0) > 0) {
        $syarat[] = 'pr.id_kategori = :id_kategori';
        $nilai[':id_kategori'] = (int) $filter['id_kategori'];
    }
    if ((int) ($filter['id_pencatat'] ?? 0) > 0) {
        $syarat[] = 'm.id_user = :id_pencatat';
        $nilai[':id_pencatat'] = (int) $filter['id_pencatat'];
    }
}

// Stok awal = stok_sesudah mutasi terakhir tiap produk sebelum $dari (0 bila
// belum pernah bergerak); stok akhir = stok_sesudah mutasi terakhir s.d.
// $sampai. Keduanya posisi stok sungguhan, jadi tidak terpengaruh filter jenis
// maupun pencatat — hanya kategori yang relevan. Nominal memakai harga
// beli/jual saat ini karena harga per transaksi tidak disimpan di mutasi_stok.
function ambil_rekap_mutasi(string $dari, string $sampai, array $filter = []): array
{
    global $pdo;
    // Predikat rentang setengah-terbuka supaya idx_mutasi_tanggal terpakai;
    // ::date pada kolom memaksa sequential scan.
    $syarat = ['m.tanggal >= :dari AND m.tanggal < (:sampai::date + 1)'];
    $nilai = [':dari' => $dari, ':sampai' => $sampai];
    saring_mutasi($syarat, $nilai, $filter);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS total_transaksi,
                COUNT(DISTINCT CASE WHEN m.jenis = 'masuk' THEN m.no_transaksi END) AS total_nota,
                COALESCE(SUM(CASE WHEN m.jenis = 'masuk' THEN m.jumlah END), 0) AS total_masuk,
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' THEN m.jumlah END), 0) AS total_keluar,
                COALESCE(SUM(CASE WHEN m.jenis = 'opname' THEN m.jumlah END), 0) AS total_penyesuaian,
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' AND m.alasan = 'terjual' THEN m.jumlah END), 0) AS terjual,
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' AND m.alasan = 'rusak' THEN m.jumlah END), 0) AS rusak,
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' AND m.alasan = 'kedaluwarsa' THEN m.jumlah END), 0) AS kedaluwarsa,
                COALESCE(SUM(CASE WHEN m.jenis = 'masuk' THEN m.jumlah * pr.harga_beli END), 0) AS nilai_nominal_masuk,
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' AND m.alasan = 'terjual' THEN m.jumlah * pr.harga_jual END), 0) AS nilai_nominal_keluar,
                -- Barang rusak/kedaluwarsa hilang tanpa tertukar uang: nilai kerugian.
                COALESCE(SUM(CASE WHEN m.jenis = 'keluar' AND m.alasan IN ('rusak', 'kedaluwarsa') THEN m.jumlah * pr.harga_beli END), 0) AS nilai_kerugian
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
          WHERE " . implode(' AND ', $syarat)
    );
    $stmt->execute($nilai);
    $rekap = $stmt->fetch();

    // Posisi stok (awal & akhir) hanya bergantung pada kategori, bukan jenis
    // mutasi atau pencatat: filter keduanya sengaja tidak diteruskan.
    // LATERAL LIMIT 1 per produk memakai Index-Only Scan covering index
    // idx_mutasi_produk_tanggal; DISTINCT ON memindai seluruh mutasi_stok.
    $posisi = function (string $syaratTanggal, array $param) use ($pdo): int {
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(l.stok_sesudah), 0)
               FROM produk p
               CROSS JOIN LATERAL (
                    SELECT m.stok_sesudah
                      FROM mutasi_stok m
                     WHERE m.id_produk = p.id_produk
                       AND m.tanggal < ' . $syaratTanggal . '
                     ORDER BY m.tanggal DESC, m.id_mutasi DESC
                     LIMIT 1
               ) l'
            . (isset($param[':id_kategori']) ? ' WHERE p.id_kategori = :id_kategori' : '')
        );
        $stmt->execute($param);
        return (int) $stmt->fetchColumn();
    };
    $param = array_intersect_key($nilai, [':dari' => true, ':sampai' => true, ':id_kategori' => true]);
    $stok_awal = $posisi(':dari', array_intersect_key($param, [':dari' => true, ':id_kategori' => true]));
    $stok_akhir = $posisi('(:sampai::date + 1)', array_intersect_key($param, [':sampai' => true, ':id_kategori' => true]));

    return [
        'total_transaksi' => (int) $rekap['total_transaksi'],
        // Nota penerimaan saja (BM); kartu "Barang masuk" memakainya.
        'total_nota' => (int) $rekap['total_nota'],
        'total_masuk' => (int) $rekap['total_masuk'],
        'total_keluar' => (int) $rekap['total_keluar'],
        'total_penyesuaian' => (int) $rekap['total_penyesuaian'],
        'terjual' => (int) $rekap['terjual'],
        'rusak' => (int) $rekap['rusak'],
        'kedaluwarsa' => (int) $rekap['kedaluwarsa'],
        'nilai_nominal_masuk' => (float) $rekap['nilai_nominal_masuk'],
        'nilai_nominal_keluar' => (float) $rekap['nilai_nominal_keluar'],
        'nilai_kerugian' => (float) $rekap['nilai_kerugian'],
        'stok_awal' => $stok_awal,
        'stok_akhir' => $stok_akhir,
    ];
}

// Detail pergerakan stok untuk tabel laporan dan unduhan CSV.
function ambil_riwayat_mutasi(string $dari, string $sampai, array $filter = [], int $limit = 100, int $offset = 0): array
{
    global $pdo;
    $syarat = ['m.tanggal >= :dari AND m.tanggal < (:sampai::date + 1)'];
    $nilai = [':dari' => $dari, ':sampai' => $sampai];
    saring_mutasi($syarat, $nilai, $filter);

    $stmt = $pdo->prepare(
        "SELECT m.tanggal, m.tanggal::date AS tanggal_mutasi,
                to_char(m.tanggal, 'HH24:MI') AS jam,
                m.no_transaksi, m.jenis, m.alasan, m.jumlah, m.stok_sebelum,
                m.stok_sesudah AS stok_setelah, m.keterangan,
                pr.nama_produk, pr.kode_produk, pr.satuan, k.nama_kategori,
                u.nama, ps.nama_pemasok
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
           JOIN kategori k USING (id_kategori)
           JOIN users u USING (id_user)
      LEFT JOIN pemasok ps USING (id_pemasok)
          WHERE " . implode(' AND ', $syarat) . "
       ORDER BY m.tanggal DESC, m.id_mutasi DESC
          LIMIT :batas OFFSET :mulai"
    );
    $nilai[':batas'] = max(1, $limit);
    $nilai[':mulai'] = max(0, $offset);
    $stmt->execute($nilai);
    return $stmt->fetchAll();
}

// Riwayat stock opname dikelompokkan per nomor SO. Hanya produk yang
// selisih yang punya baris mutasi, jadi jml_item = item yang disesuaikan.
function riwayat_opname(int $per, int $hal): array
{
    return ambil_halaman(
        'm.no_transaksi, MIN(m.tanggal) AS tanggal, u.nama, COUNT(*) AS jml_item, SUM(m.jumlah) AS total_selisih',
        "FROM mutasi_stok m JOIN users u USING (id_user) WHERE m.jenis = 'opname' GROUP BY m.no_transaksi, u.nama",
        [], 'MIN(m.tanggal) DESC, m.no_transaksi DESC', $per, $hal
    );
}

// Produk yang disesuaikan pada nomor SO yang sedang tampil, dikelompokkan per nomor.
function rincian_opname(array $nomor): array
{
    global $pdo;
    if (!$nomor) return [];
    $stmt = $pdo->prepare(
        "SELECT m.no_transaksi, pr.nama_produk, pr.kode_produk, pr.satuan,
                m.stok_sebelum, m.stok_sesudah, m.jumlah, m.keterangan
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
          WHERE m.jenis = 'opname'
            AND m.no_transaksi IN (" . implode(',', array_fill(0, count($nomor), '?')) . ")
       ORDER BY pr.nama_produk"
    );
    $stmt->execute(array_values($nomor));
    $hasil = [];
    foreach ($stmt as $r) $hasil[$r['no_transaksi']][] = $r;
    return $hasil;
}

// Baris mutasi hari ini (bukan per transaksi) untuk panel samping;
// pemasok hanya terisi pada mutasi barang masuk. id_mutasi DESC memecah
// timestamp kembar dalam satu nota agar urutannya stabil.
function mutasi_terakhir(string $jenis, int $per, int $hal): array
{
    return ambil_halaman(
        'm.no_transaksi, m.tanggal, m.jumlah, pr.nama_produk, pr.satuan, ps.nama_pemasok',
        'FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
      LEFT JOIN pemasok ps USING (id_pemasok)
          WHERE m.jenis = :jenis
            AND m.tanggal >= CURRENT_DATE
            AND m.tanggal < CURRENT_DATE + 1',
        [':jenis' => $jenis], 'm.tanggal DESC, m.id_mutasi DESC', $per, $hal
    );
}

// Dashboard: masuk/keluar hari ini dan kemarin dalam satu pindaian.
function ringkasan_harian(): array
{
    global $pdo;
    return $pdo->query(
        "SELECT COALESCE(SUM(jumlah) FILTER (WHERE jenis = 'masuk' AND tanggal >= CURRENT_DATE), 0) AS masuk_hari_ini,
                COALESCE(SUM(jumlah) FILTER (WHERE jenis = 'keluar' AND tanggal >= CURRENT_DATE), 0) AS keluar_hari_ini,
                COALESCE(SUM(jumlah) FILTER (WHERE jenis = 'masuk' AND tanggal < CURRENT_DATE), 0) AS masuk_kemarin,
                COALESCE(SUM(jumlah) FILTER (WHERE jenis = 'keluar' AND tanggal < CURRENT_DATE), 0) AS keluar_kemarin
           FROM mutasi_stok
          WHERE tanggal >= CURRENT_DATE - 1 AND tanggal < CURRENT_DATE + 1"
    )->fetch();
}

function nilai_persediaan(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT COUNT(*) AS jenis, COALESCE(SUM(harga_beli * stok), 0) AS nilai FROM produk'
    )->fetch();
}

// Produk habis/menipis (aturan sama dengan status_stok()), yang habis dulu.
function produk_perlu_restok(): array
{
    global $pdo;
    return $pdo->query(
        'SELECT nama_produk, kode_produk, satuan, stok, stok_minimum
           FROM produk
          WHERE stok <= 0 OR stok < stok_minimum
       ORDER BY stok > 0, stok::numeric / GREATEST(stok_minimum, 1), nama_produk'
    )->fetchAll();
}

// Batch masuk yang sudah/akan kedaluwarsa dalam $hari_peringatan hari ke
// depan (termasuk hari ini). Satu baris per batch aktif; produk bisa muncul
// lebih dari sekali bila punya beberapa batch.
function ambil_pantauan_expired(int $hari_peringatan = 30): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT m.id_mutasi, m.id_produk, m.tanggal_expired, m.sisa_batch,
                pr.nama_produk, pr.kode_produk, pr.satuan,
                (m.tanggal_expired < CURRENT_DATE)::int AS sudah_expired,
                (m.tanggal_expired - CURRENT_DATE) AS sisa_hari
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
          WHERE m.jenis = 'masuk'
            AND m.sisa_batch > 0
            AND m.tanggal_expired IS NOT NULL
            AND m.tanggal_expired <= CURRENT_DATE + (:hari::int)
       ORDER BY m.tanggal_expired, m.id_mutasi"
    );
    $stmt->execute([':hari' => max(0, $hari_peringatan)]);
    return $stmt->fetchAll();
}

// Jumlah masuk/keluar per hari, termasuk hari tanpa mutasi (nilai 0).
function tren_mutasi(int $hari): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT d::date AS tanggal,
                COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'masuk'), 0) AS masuk,
                COALESCE(SUM(m.jumlah) FILTER (WHERE m.jenis = 'keluar'), 0) AS keluar
           FROM generate_series(CURRENT_DATE - (:hari::int - 1), CURRENT_DATE, interval '1 day') d
      LEFT JOIN mutasi_stok m ON m.tanggal >= d AND m.tanggal < d + interval '1 day'
       GROUP BY d
       ORDER BY d"
    );
    $stmt->execute([':hari' => $hari]);
    return $stmt->fetchAll();
}

function produk_terlaris_bulan_ini(int $limit): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT pr.nama_produk, pr.satuan, SUM(m.jumlah) AS terjual
           FROM mutasi_stok m
           JOIN produk pr USING (id_produk)
          WHERE m.jenis = 'keluar' AND m.alasan = 'terjual'
            AND m.tanggal >= date_trunc('month', CURRENT_DATE)
       GROUP BY pr.id_produk, pr.nama_produk, pr.satuan
       ORDER BY terjual DESC, pr.nama_produk
          LIMIT :batas"
    );
    $stmt->execute([':batas' => $limit]);
    return $stmt->fetchAll();
}
