<?php
// Uji regresi DUP-06/07/09/11/12/13/14/17/20: username tanpa peduli huruf
// besar/kecil, duplikat pemasok (tambah & ubah), constraint unik database, dan
// token idempotensi sekali pakai pada barang keluar/masuk.
// Jalankan: php tests/duplikat_konkurensi_test.php (butuh PostgreSQL lokal).

// Mode anak: jalankan halaman/handler nyata dengan sesi tiruan. Handler memanggil
// header()+exit, jadi hasil flash dicatat lewat shutdown function.
if (($argv[1] ?? '') === 'anak') {
    require_once __DIR__ . '/../includes/session.php';
    session_id($argv[2]);
    mulai_sesi();

    $data = json_decode((string) file_get_contents($argv[3]), true);
    $berkas = $argv[4];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/' . $data['page'];
    $_GET = $data['get'] ?? [];
    $_POST = $data['post'] ?? [];
    // Hapus flash lama agar hasil hanya mencerminkan request ini.
    unset($_SESSION['flash'], $_SESSION['flash_ok']);

    register_shutdown_function(static function () use ($berkas): void {
        $body = '';
        while (ob_get_level() > 0) {
            $body = ob_get_clean() . $body;
        }
        file_put_contents($berkas, json_encode([
            'status' => http_response_code(),
            'flash' => $_SESSION['flash'] ?? null,
            'flash_ok' => $_SESSION['flash_ok'] ?? null,
            'user_id' => $_SESSION['user_id'] ?? null,
            'body' => $body,
        ]));
    });

    ob_start();
    require dirname(__DIR__) . '/' . $data['page'];
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/query.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function sesi_siapkan(string $sid, array $data): void
{
    session_id($sid);
    mulai_sesi();
    $_SESSION = $data;
    session_write_close();
}

function jalankan(string $page, string $sid, array $post, array $get = []): array
{
    $masuk = tempnam(sys_get_temp_dir(), 'dup_in_');
    $keluar = tempnam(sys_get_temp_dir(), 'dup_out_');
    file_put_contents($masuk, json_encode(['page' => $page, 'post' => $post, 'get' => $get]));
    $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' anak '
        . escapeshellarg($sid) . ' ' . escapeshellarg($masuk) . ' ' . escapeshellarg($keluar);
    shell_exec($perintah);
    $isi = (string) file_get_contents($keluar);
    @unlink($masuk);
    @unlink($keluar);
    cek(str_starts_with($isi, '{'), 'Anak ' . $page . ' gagal: ' . $isi);
    return json_decode($isi, true);
}

function tolak_23505(callable $aksi, string $konteks): void
{
    try {
        $aksi();
    } catch (PDOException $e) {
        cek($e->getCode() === '23505', $konteks . ': kode ' . $e->getCode() . ', bukan 23505.');
        return;
    }
    throw new RuntimeException($konteks . ': baris kembar diterima.');
}

$ekor = strtoupper(bin2hex(random_bytes(4)));
$pemilik = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' AND is_aktif ORDER BY id_user LIMIT 1")->fetchColumn();
$kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
cek($pemilik > 0 && $kategori > 0, 'Butuh akun pemilik aktif dan satu kategori.');

$idUser = 0;
$idProduk = 0;
$idPemasok = [];
$idPemasokBaru = 0;

try {
    // 1. DUP-07/09: username tanpa peduli huruf besar/kecil.
    $username = 'uji_dup_' . strtolower($ekor);
    $stmt = $pdo->prepare(
        "INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
         VALUES ('Uji Duplikat', ?, ?, 'penjaga', 'pagi', TRUE) RETURNING id_user"
    );
    $stmt->execute([$username, password_hash('rahasia123', PASSWORD_DEFAULT)]);
    $idUser = (int) $stmt->fetchColumn();

    cek(username_sudah_dipakai(strtoupper($username)), 'username_sudah_dipakai() tidak peka huruf besar/kecil.');
    cek(!username_sudah_dipakai(strtoupper($username), $idUser), 'Pengecualian id_user saat ubah tidak bekerja.');
    tolak_23505(
        fn() => $pdo->prepare('INSERT INTO users (nama, username, password, role, is_aktif) VALUES (?, ?, ?, \'penjaga\', TRUE)')
            ->execute(['Uji Variasi', ucfirst($username), password_hash('rahasia123', PASSWORD_DEFAULT)]),
        'Indeks unik username case-insensitive'
    );

    // Login dengan huruf besar tetap masuk ke akun yang sama.
    $sidLogin = 'uji_login_' . bin2hex(random_bytes(8));
    sesi_siapkan($sidLogin, ['csrf_token' => 'uji']);
    $login = jalankan('auth/proses_login.php', $sidLogin, [
        'csrf_token' => 'uji',
        'username' => strtoupper($username),
        'password' => 'rahasia123',
    ]);
    cek((int) ($login['user_id'] ?? 0) === $idUser, 'Login case-insensitive gagal: ' . ($login['flash'] ?? 'null'));

    // 2. DUP-11/DUP-06: duplikat pemasok saat ubah + peringatan nama kembar.
    $namaA = 'Pemasok Dup A ' . $ekor;
    $namaB = 'Pemasok Dup B ' . $ekor;
    $idPemasok[] = tambah_pemasok($namaA, 'Pak A', '08121111', 'Jl. A ' . $ekor);
    $idPemasok[] = $idB = tambah_pemasok($namaB, 'Pak B', '08122222', 'Jl. B ' . $ekor);

    $sid = 'uji_pemasok_' . bin2hex(random_bytes(8));
    sesi_siapkan($sid, ['user_id' => $pemilik, 'peran' => 'pemilik', 'nama' => 'Uji', 'csrf_token' => 'uji']);

    $duplikat = jalankan('admin/pemasok_tambah.php', $sid, [
        'csrf_token' => 'uji',
        'id_pemasok' => $idB,
        'nama_pemasok' => strtolower($namaA),
        'nama_kontak' => 'Pak A',
        'no_telp' => '08121111',
        'alamat' => ' jl. a ' . $ekor . ' ',
    ], ['id' => $idB]);
    cek(($duplikat['flash'] ?? '') === 'Pemasok dengan data yang sama sudah ada.', 'Duplikat saat ubah tidak ditolak: ' . ($duplikat['flash'] ?? 'null'));
    cek(!isset($duplikat['flash_ok']), 'Duplikat saat ubah tidak boleh sukses.');
    cek(ambil_pemasok_id($idB)['nama_pemasok'] === $namaB, 'Data pemasok B berubah padahal duplikat.');

    // Nama sama tetapi kolom lain beda: tetap disimpan + peringatan.
    $serupa = jalankan('admin/pemasok_tambah.php', $sid, [
        'csrf_token' => 'uji',
        'nama_pemasok' => strtoupper($namaA),
        'nama_kontak' => 'Pak Lain',
        'no_telp' => '08129999',
        'alamat' => 'Jl. Lain ' . $ekor,
    ]);
    $flashSerupa = (string) ($serupa['flash'] ?? '');
    cek(($serupa['flash_ok'] ?? null) === true, 'Pemasok bernama serupa seharusnya tetap tersimpan: ' . $flashSerupa);
    cek(str_contains($flashSerupa, 'nama pemasok serupa sudah terdaftar'), 'Peringatan nama serupa tidak muncul: ' . $flashSerupa);
    $idPemasokBaru = (int) $pdo->query("SELECT id_pemasok FROM pemasok WHERE nama_pemasok ILIKE '" . strtoupper($namaA) . "' ORDER BY id_pemasok DESC LIMIT 1")->fetchColumn();
    cek($idPemasokBaru > 0, 'Pemasok bernama serupa tidak tersimpan.');
    $idPemasok[] = $idPemasokBaru;

    // 3. DUP-12/13/14: constraint unik database menolak baris kembar.
    $pdo->prepare('INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan) VALUES (?, ?, ?, \'Pcs\')')
        ->execute([$kategori, 'DUP-' . $ekor, '  Produk Dup ' . $ekor . '  ']);
    $idProduk = (int) $pdo->query("SELECT id_produk FROM produk WHERE kode_produk = 'DUP-" . $ekor . "'")->fetchColumn();
    cek($idProduk > 0, 'Produk uji gagal dibuat.');
    tolak_23505(
        fn() => $pdo->prepare('INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan) VALUES (?, ?, ?, \'Pcs\')')
            ->execute([$kategori, 'DUP2-' . $ekor, 'produk dup ' . strtolower($ekor)]),
        'Indeks unik nama produk'
    );
    $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')
        ->execute(['  ' . strtoupper('Kategori Dup ' . $ekor) . ' ']);
    $idKategori = (int) $pdo->query("SELECT id_kategori FROM kategori WHERE LOWER(TRIM(nama_kategori)) = LOWER('Kategori Dup " . $ekor . "')")->fetchColumn();
    cek($idKategori > 0, 'Kategori uji gagal dibuat.');
    tolak_23505(
        fn() => $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')->execute(['kategori dup ' . strtolower($ekor)]),
        'Indeks unik nama kategori'
    );
    tolak_23505(
        fn() => $pdo->prepare('INSERT INTO pemasok (nama_pemasok, nama_kontak, no_telp, alamat) VALUES (?, ?, ?, ?)')
            ->execute([strtolower($namaA), ' pak a ', '08121111', 'JL. A ' . $ekor]),
        'Indeks unik identitas pemasok'
    );
    $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([$idKategori]);

    // 4. DUP-17/20: token form sekali pakai; POST kedua tidak mencatat mutasi.
    $pdo->prepare('UPDATE produk SET stok = 10 WHERE id_produk = ?')->execute([$idProduk]);
    $token = bin2hex(random_bytes(8));
    $sidMutasi = 'uji_token_' . bin2hex(random_bytes(8));
    sesi_siapkan($sidMutasi, [
        'user_id' => $pemilik, 'peran' => 'pemilik', 'nama' => 'Uji',
        'csrf_token' => 'uji', 'form_token' => ['barang_keluar' => [$token => time()]],
    ]);
    $post = [
        'csrf_token' => 'uji', 'form_token' => $token, 'tanggal' => date('Y-m-d'),
        'id_produk' => [$idProduk], 'jumlah' => [2], 'alasan' => ['Terjual'],
    ];
    $pertama = jalankan('admin/barang_keluar.php', $sidMutasi, $post);
    cek(($pertama['flash_ok'] ?? null) === true, 'Transaksi token pertama gagal: ' . ($pertama['flash'] ?? 'null'));
    $kedua = jalankan('admin/barang_keluar.php', $sidMutasi, $post);
    cek(str_contains((string) ($kedua['flash'] ?? ''), 'sudah diproses'), 'Token terpakai tidak ditolak: ' . ($kedua['flash'] ?? 'null'));
    cek(!isset($kedua['flash_ok']), 'POST kedua tidak boleh sukses.');

    $jumlahMutasi = (int) $pdo->query('SELECT count(*) FROM mutasi_stok WHERE id_produk = ' . $idProduk)->fetchColumn();
    $stok = (int) $pdo->query('SELECT stok FROM produk WHERE id_produk = ' . $idProduk)->fetchColumn();
    cek($jumlahMutasi === 1 && $stok === 8, "Mutasi ganda terjadi (baris $jumlahMutasi, stok $stok).");

    // Barang masuk memakai aturan token yang sama (DUP-17).
    $tokenMasuk = bin2hex(random_bytes(8));
    sesi_siapkan($sidMutasi, [
        'user_id' => $pemilik, 'peran' => 'pemilik', 'nama' => 'Uji',
        'csrf_token' => 'uji', 'form_token' => ['barang_masuk' => [$tokenMasuk => time()]],
    ]);
    $postMasuk = [
        'csrf_token' => 'uji', 'form_token' => $tokenMasuk, 'tanggal' => date('Y-m-d'),
        'id_pemasok' => $idPemasok[0], 'id_produk' => [$idProduk], 'jumlah' => [1],
    ];
    $masuk1 = jalankan('admin/barang_masuk.php', $sidMutasi, $postMasuk);
    cek(($masuk1['flash_ok'] ?? null) === true, 'Barang masuk token pertama gagal: ' . ($masuk1['flash'] ?? 'null'));
    $masuk2 = jalankan('admin/barang_masuk.php', $sidMutasi, $postMasuk);
    cek(!isset($masuk2['flash_ok']) && str_contains((string) ($masuk2['flash'] ?? ''), 'sudah diproses'), 'Barang masuk ganda tidak ditolak: ' . ($masuk2['flash'] ?? 'null'));
    $jumlahMutasi = (int) $pdo->query('SELECT count(*) FROM mutasi_stok WHERE id_produk = ' . $idProduk)->fetchColumn();
    cek($jumlahMutasi === 2, "Barang masuk ganda tercatat (baris $jumlahMutasi).");

    // Helper token: sekali pakai, token kedua tidak dikenal.
    $kunciUji = 'uji_token_unit';
    $tokenUnit = form_token_buat($kunciUji);
    cek(form_token_konsumsi($kunciUji, $tokenUnit) === true, 'Token baru seharusnya diterima.');
    cek(form_token_konsumsi($kunciUji, $tokenUnit) === false, 'Token lama masih dianggap aktif.');
    cek(form_token_konsumsi('barang_keluar', 'bukan-token') === false, 'Token asing diterima.');

    echo "OK: duplikat username/pemasok, constraint unik, dan token idempotensi\n";
} finally {
    if ($idProduk) {
        $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$idProduk]);
        $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$idProduk]);
    }
    if ($idPemasok) {
        $pdo->prepare('DELETE FROM pemasok WHERE id_pemasok IN (' . implode(',', array_map('intval', $idPemasok)) . ')')->execute();
    }
    if ($idUser) {
        $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$idUser]);
    }
    $pdo->prepare("DELETE FROM kategori WHERE LOWER(TRIM(nama_kategori)) = LOWER('Kategori Dup " . $ekor . "')")->execute();
    $pdo->prepare("DELETE FROM produk WHERE LOWER(TRIM(nama_produk)) = LOWER('Produk Dup " . $ekor . "')")->execute();
    $pdo->prepare("DELETE FROM users WHERE lower(username) = ?")->execute([strtolower($username)]);
}
