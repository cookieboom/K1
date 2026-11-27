<?php
// Uji regresi USR-07: akun yang dinonaktifkan saat sesinya masih berjalan harus
// langsung diputus pada request berikutnya, termasuk permintaan potongan/AJAX.

// Mode anak: jalankan includes/auth.php nyata dengan sesi yang diberikan.
if (($argv[1] ?? '') === 'anak') {
    require_once __DIR__ . '/../includes/session.php';
    session_id($argv[2]);
    mulai_sesi();

    $berkas = $argv[3];
    $ajax = ($argv[4] ?? '0') === '1';

    register_shutdown_function(static function () use ($berkas): void {
        $body = '';
        while (ob_get_level() > 0) {
            $body = ob_get_clean() . $body;
        }
        file_put_contents($berkas, json_encode([
            'status' => http_response_code(),
            'session_id' => session_id(),
            'user_id' => $_SESSION['user_id'] ?? null,
            'peran' => $_SESSION['peran'] ?? null,
            'flash' => $_SESSION['flash'] ?? null,
            'body' => $body,
        ]));
    });

    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../admin/cek_harga.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    if ($ajax) {
        $_GET['potongan'] = '1';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    }

    ob_start();
    require_once __DIR__ . '/../includes/auth.php';
    echo 'AKTIF';
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/session.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

// Jalankan satu request tiruan pada proses terpisah; hasil ditulis ke berkas
// agar output/redirect handler tidak mengotori stdout pengujian.
function jalankan_anak(string $sid, bool $ajax = false): array
{
    $berkas = tempnam(sys_get_temp_dir(), 'sesi_uji_');
    $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
        . ' anak ' . escapeshellarg($sid) . ' ' . escapeshellarg($berkas)
        . ' ' . ($ajax ? '1' : '0');
    $keluaran = (string) shell_exec($perintah);
    $isi = is_file($berkas) ? (string) file_get_contents($berkas) : '';
    @unlink($berkas);

    $hasil = json_decode($isi, true);
    cek(is_array($hasil), 'Proses anak gagal. Output: ' . $isi . ' | stdout: ' . $keluaran);
    return $hasil;
}

// Siapkan sesi login baru untuk $id dan simpan sebelum proses anak dijalankan.
function buat_sesi(int $id, string $peran): string
{
    mulai_sesi();
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id, 'peran' => $peran, 'nama' => 'Uji Sesi', 'csrf_token' => 'uji'];
    $sid = session_id();
    session_write_close();
    return $sid;
}

$username = 'uji_sesi_' . bin2hex(random_bytes(4));
$stmt = $pdo->prepare(
    "INSERT INTO users (nama, username, password, role, sesi_jaga, is_aktif)
     VALUES ('Uji Sesi Nonaktif', ?, ?, 'penjaga', 'pagi', TRUE) RETURNING id_user"
);
$stmt->execute([$username, password_hash('rahasia123', PASSWORD_DEFAULT)]);
$id = (int) $stmt->fetchColumn();

try {
    // 1. Sesi aktif lolos; peran di sesi ikut disinkronkan dari DB.
    $sid = buat_sesi($id, 'pemilik');
    $aktif = jalankan_anak($sid);
    cek(($aktif['user_id'] ?? null) === $id, 'Sesi aktif harus lolos verifikasi.');
    cek(($aktif['peran'] ?? null) === 'penjaga', 'Peran sesi harus disinkronkan dari DB.');
    cek(in_array($aktif['status'] ?? null, [false, 200], true) && ($aktif['body'] ?? '') === 'AKTIF', 'Request aktif tidak boleh terputus: ' . json_encode($aktif));
    cek(($aktif['flash'] ?? null) === null, 'Request aktif tidak boleh menyetel flash.');

    // 2. Pemilik menonaktifkan akun; request berikutnya harus langsung putus.
    $pdo->prepare('UPDATE users SET is_aktif = FALSE WHERE id_user = ?')->execute([$id]);

    $putus = jalankan_anak($sid);
    cek(($putus['user_id'] ?? null) === null, 'user_id harus hilang setelah sesi diputus.');
    cek(($putus['flash'] ?? '') === 'Akun Anda telah dinonaktifkan. Hubungi pemilik toko.', 'Flash penonaktifan tidak sesuai.');
    cek(($putus['status'] ?? 0) === 302, 'Request non-AJAX harus dialihkan dengan status 302.');
    cek(($putus['session_id'] ?? $sid) !== $sid, 'Sesi baru harus memakai ID berbeda dari sesi lama.');
    cek(($putus['body'] ?? '') === '', 'Redirect tidak boleh membawa potongan HTML halaman login.');

    // 3. Sesi lama benar-benar hancur: potongan/AJAX berikutnya 401 JSON.
    $mati = jalankan_anak($sid, true);
    $json = json_decode((string) ($mati['body'] ?? ''), true);
    cek(($mati['status'] ?? 0) === 401, 'AJAX tanpa sesi harus dibalas 401.');
    cek(is_array($json) && str_contains($json['error'] ?? '', 'login ulang'), 'JSON AJAX tanpa sesi tidak memuat pesan login ulang.');
    cek(str_ends_with($json['redirect'] ?? '', 'auth/login.php'), 'JSON AJAX harus memuat tujuan login.');
    cek(!str_contains($mati['body'] ?? '', '<!DOCTYPE'), 'AJAX tidak boleh menerima HTML login.');

    // 4. Sesi aktif milik akun nonaktif: AJAX mendapat 401 JSON, bukan HTML login.
    $sid2 = buat_sesi($id, 'penjaga');
    $ajax = jalankan_anak($sid2, true);
    $json = json_decode((string) ($ajax['body'] ?? ''), true);
    cek(($ajax['status'] ?? 0) === 401, 'AJAX akun nonaktif harus dibalas 401.');
    cek(is_array($json) && str_contains($json['error'] ?? '', 'dinonaktifkan'), 'JSON AJAX tidak memuat pesan penonaktifan.');
    cek(str_ends_with($json['redirect'] ?? '', 'auth/login.php'), 'JSON AJAX harus memuat tujuan login.');
    cek(($ajax['user_id'] ?? null) === null, 'Sesi AJAX akun nonaktif harus dihancurkan.');
    cek(($ajax['flash'] ?? '') === 'Akun Anda telah dinonaktifkan. Hubungi pemilik toko.', 'Flash penonaktifan harus tetap dititipkan untuk sesi AJAX.');
    cek(!str_contains($ajax['body'] ?? '', '<!DOCTYPE'), 'AJAX tidak boleh menerima HTML login.');
} finally {
    $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id]);
}

echo "OK: sesi akun nonaktif diputus\n";