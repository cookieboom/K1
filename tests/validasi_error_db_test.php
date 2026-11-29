<?php
// Uji regresi: input tanggal & integer di luar rentang harus ditolak dengan
// pesan ramah, dan PDOException tidak boleh membocorkan SQLSTATE ke pengguna.
require_once __DIR__ . '/../includes/mutasi.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function tanpa_sqlstate(string $pesan): void
{
    cek(!str_contains($pesan, 'SQLSTATE'), 'Pesan galat membocorkan SQLSTATE: ' . $pesan);
}

// Mode anak: jalankan handler admin nyata dengan sesi tiruan. Handler memanggil
// header()+exit, jadi hasil flash dicetak lewat shutdown function.
if (($argv[1] ?? '') === 'handler-tanggal') {
    require_once __DIR__ . '/../includes/session.php';
    mulai_sesi();
    require_once __DIR__ . '/../includes/koneksi.php';
    $idPemilik = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' AND is_aktif ORDER BY id_user LIMIT 1")->fetchColumn();
    $_SESSION['user_id'] = $idPemilik;
    $_SESSION['peran'] = 'pemilik';
    $_SESSION['nama'] = 'Uji';
    $_SESSION['csrf_token'] = 'uji';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../admin/' . $argv[2];
    $_POST = ['csrf_token' => 'uji', 'tanggal' => $argv[3], 'id_pemasok' => '1'];
    register_shutdown_function(static function (): void {
        echo "\nFLASH:" . ($_SESSION['flash'] ?? '');
    });
    include __DIR__ . '/../admin/' . $argv[2];
    exit;
}

$idPemilik = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' AND is_aktif ORDER BY id_user LIMIT 1")->fetchColumn();
cek($idPemilik > 0, 'Butuh minimal satu akun pemilik aktif.');

// 1. Tanggal kalender tidak wajar ditolak di lapisan backend (catat_transaksi).
foreach (['2026-13-45', '2026-02-30'] as $tanggal) {
    $pesan = '';
    try {
        catat_transaksi(['jenis' => 'masuk', 'tanggal' => $tanggal, 'id_user' => $idPemilik], []);
    } catch (RuntimeException $e) {
        $pesan = $e->getMessage();
    }
    cek($pesan === 'Tanggal tidak valid.', "Tanggal $tanggal tidak ditolak dengan benar (pesan: $pesan).");
    tanpa_sqlstate($pesan);
}

// 2. Handler admin (barang_masuk/barang_keluar) menolak tanggal yang sama.
foreach (['barang_masuk.php', 'barang_keluar.php'] as $halaman) {
    foreach (['2026-13-45', '2026-02-30'] as $tanggal) {
        $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
            . ' handler-tanggal ' . escapeshellarg($halaman) . ' ' . escapeshellarg($tanggal);
        $keluaran = (string) shell_exec($perintah);
        cek(str_contains($keluaran, 'Tanggal tidak valid.'), "$halaman tidak menolak $tanggal: $keluaran");
        tanpa_sqlstate($keluaran);
    }
}

// 3. produk_tambah.php menolak stok_minimum di atas batas INTEGER PostgreSQL.
require_once __DIR__ . '/../includes/session.php';
mulai_sesi();
$_SESSION['user_id'] = $idPemilik;
$_SESSION['peran'] = 'pemilik';
$_SESSION['nama'] = 'Uji';
$_SESSION['csrf_token'] = 'uji-token';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../admin/produk_tambah.php';
$_GET = [];
$_POST = [
    'csrf_token' => 'uji-token',
    'nama' => 'Produk uji validasi',
    'kategori' => (string) (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn(),
    'satuan' => 'Pcs',
    'harga_beli' => '1000',
    'harga_jual' => '1500',
    'stok_min' => '99999999999',
];
ob_start();
include __DIR__ . '/../admin/produk_tambah.php';
$html = ob_get_clean();
cek(str_contains($html, 'Stok minimum harus berupa angka antara 0 sampai 2.147.483.647.'), 'stok_minimum overflow tidak ditolak dengan pesan ramah.');
tanpa_sqlstate($html);

// 4. Simulasi PDOException nyata pada mutasi: stok + jumlah melampaui INTEGER.
// catat_transaksi harus mengembalikan pesan umum, bukan teks SQLSTATE.
$kategori = (int) $pdo->query('SELECT id_kategori FROM kategori ORDER BY id_kategori LIMIT 1')->fetchColumn();
$user = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
$pemasok = (int) $pdo->query('SELECT id_pemasok FROM pemasok ORDER BY id_pemasok LIMIT 1')->fetchColumn();
cek($kategori > 0 && $user > 0 && $pemasok > 0, 'Butuh kategori, akun pemilik, dan pemasok untuk uji mutasi.');

$stmt = $pdo->prepare(
    'INSERT INTO produk (id_kategori, kode_produk, nama_produk, satuan, stok, stok_minimum)
     VALUES (?, ?, ?, ?, 1, 0) RETURNING id_produk'
);
$stmt->execute([$kategori, 'TST-' . strtoupper(bin2hex(random_bytes(3))), 'Produk uji overflow', 'Pcs']);
$id = (int) $stmt->fetchColumn();

try {
    $pesan = '';
    try {
        catat_transaksi(
            ['jenis' => 'masuk', 'tanggal' => date('Y-m-d'), 'id_user' => $user, 'id_pemasok' => $pemasok],
            [['id_produk' => $id, 'jumlah' => 2147483647]]
        );
    } catch (RuntimeException $e) {
        $pesan = $e->getMessage();
    }
    cek($pesan === 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.', 'PDOException tidak diubah menjadi pesan umum (pesan: ' . $pesan . ').');
    tanpa_sqlstate($pesan);

    $stok = (int) $pdo->query('SELECT stok FROM produk WHERE id_produk = ' . $id)->fetchColumn();
    $jumlah = (int) $pdo->query("SELECT count(*) FROM mutasi_stok WHERE id_produk = $id")->fetchColumn();
    cek($stok === 1 && $jumlah === 0, 'Transaksi gagal harus di-rollback tanpa sisa data.');
} finally {
    $pdo->prepare('DELETE FROM mutasi_stok WHERE id_produk = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM produk WHERE id_produk = ?')->execute([$id]);
}

echo "OK: validasi tanggal, stok minimum, dan penyaringan PDOException\n";