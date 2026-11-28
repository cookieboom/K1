<?php
// Uji regresi USR-09/USR-10: nama pengguna > 255 karakter dan reset sandi
// untuk id_user yang tidak ada ditolak lewat pesan validasi, bukan galat DB.

// Mode anak: jalankan handler admin/pengguna.php nyata (selalu header+exit).
if (($argv[1] ?? '') === 'anak') {
    require_once __DIR__ . '/../includes/session.php';
    session_id($argv[2]);
    mulai_sesi();

    $aksi = $argv[4];
    $_SESSION['user_id'] = (int) $argv[3];
    $_SESSION['peran'] = 'pemilik';
    $_SESSION['csrf_token'] = 'uji';

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../admin/pengguna.php';
    $_POST = ['csrf_token' => 'uji', 'aksi' => $aksi, 'id_user' => (int) $argv[5]];

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $nama = str_repeat('A', 300);
        $_POST['nama'] = $nama;
        $_POST['username'] = $argv[6];
        $_POST['password'] = 'rahasia123';
        $_POST['sesi_jaga'] = 'pagi';
    } else {
        $_POST['password'] = 'rahasia123';
    }

    $berkas = $argv[7];
    register_shutdown_function(static function () use ($berkas): void {
        $body = '';
        while (ob_get_level() > 0) {
            $body = ob_get_clean() . $body;
        }
        file_put_contents($berkas, json_encode([
            'status' => http_response_code(),
            'flash' => $_SESSION['flash'] ?? null,
            'flash_ok' => $_SESSION['flash_ok'] ?? null,
            'body' => $body,
        ]));
    });

    ob_start();
    require_once __DIR__ . '/../admin/pengguna.php';
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function jalankan_aksi(int $pemilik, string $aksi, int $id, string $username): array
{
    $berkas = tempnam(sys_get_temp_dir(), 'pengguna_uji_');
    $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
        . ' anak ' . escapeshellarg(bin2hex(random_bytes(13)))
        . ' ' . $pemilik . ' ' . escapeshellarg($aksi) . ' ' . $id
        . ' ' . escapeshellarg($username) . ' ' . escapeshellarg($berkas);
    $keluaran = (string) shell_exec($perintah);
    $isi = is_file($berkas) ? (string) file_get_contents($berkas) : '';
    @unlink($berkas);

    $hasil = json_decode($isi, true);
    cek(is_array($hasil), 'Proses anak gagal. Output: ' . $isi . ' | stdout: ' . $keluaran);
    return $hasil;
}

$pemilik = (int) $pdo->query("SELECT id_user FROM users WHERE role = 'pemilik' ORDER BY id_user LIMIT 1")->fetchColumn();
cek($pemilik > 0, 'Butuh minimal satu akun pemilik.');

$ekor = bin2hex(random_bytes(4));
$usernameBaru = 'uji_tambah_' . $ekor;
$usernameUbah = 'uji_ubah_' . $ekor;
$stmt = $pdo->prepare(
    "INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
     VALUES ('Uji Validasi', ?, ?, 'penjaga', 'pagi', TRUE) RETURNING id_user"
);
$stmt->execute([$usernameUbah, password_hash('rahasia123', PASSWORD_DEFAULT)]);
$idUji = (int) $stmt->fetchColumn();

try {
    // USR-09: nama 300 karakter ditolak pada tambah, sebelum INSERT.
    $tambah = jalankan_aksi($pemilik, 'tambah', 0, $usernameBaru);
    cek(($tambah['flash'] ?? '') === 'Nama pengguna maksimal 255 karakter.', 'Tambah nama panjang: ' . ($tambah['flash'] ?? 'null'));
    cek(($tambah['flash_ok'] ?? null) !== true, 'Tambah nama panjang tidak boleh sukses.');
    cek(!str_contains((string) ($tambah['flash'] ?? ''), 'kesalahan basis data'), 'Tambah nama panjang memunculkan galat basis data.');
    $baru = $pdo->prepare('SELECT count(*) FROM users WHERE username = ?');
    $baru->execute([$usernameBaru]);
    cek((int) $baru->fetchColumn() === 0, 'Nama panjang tetap tersimpan ke DB.');

    // USR-09: nama 300 karakter ditolak pada ubah, nama lama tetap.
    $ubah = jalankan_aksi($pemilik, 'ubah', $idUji, $usernameUbah);
    cek(($ubah['flash'] ?? '') === 'Nama pengguna maksimal 255 karakter.', 'Ubah nama panjang: ' . ($ubah['flash'] ?? 'null'));
    cek(($ubah['flash_ok'] ?? null) !== true, 'Ubah nama panjang tidak boleh sukses.');
    cek(!str_contains((string) ($ubah['flash'] ?? ''), 'kesalahan basis data'), 'Ubah nama panjang memunculkan galat basis data.');
    $namaLama = $pdo->prepare('SELECT nama FROM users WHERE id_user = ?');
    $namaLama->execute([$idUji]);
    cek($namaLama->fetchColumn() === 'Uji Validasi', 'Nama lama ikut berubah padahal ditolak.');

    // USR-10: reset sandi untuk id_user yang tidak ada bukan sukses.
    $hilang = jalankan_aksi($pemilik, 'reset', 999999, '');
    cek(($hilang['flash'] ?? '') === 'Pengguna tidak ditemukan.', 'Reset id hilang: ' . ($hilang['flash'] ?? 'null'));
    cek(($hilang['flash_ok'] ?? null) !== true, 'Reset id hilang tidak boleh mengembalikan status sukses.');

    // Jalur normal tetap sukses (rowCount > 0).
    $ok = jalankan_aksi($pemilik, 'reset', $idUji, '');
    cek(($ok['flash'] ?? '') === 'Password berhasil diubah.', 'Reset pengguna sah: ' . ($ok['flash'] ?? 'null'));
    cek(($ok['flash_ok'] ?? null) === true, 'Reset pengguna sah harus sukses.');
} finally {
    $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$idUji]);
}

echo "OK: validasi nama pengguna & reset sandi\n";