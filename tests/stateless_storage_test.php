<?php
// Cek penyimpanan stateless: handler sesi PostgreSQL + rate limit login.
// Jalankan: php tests/stateless_storage_test.php (butuh PostgreSQL lokal).
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/login_limit.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

$handler = new SesiPostgres($pdo);
ini_set('session.gc_maxlifetime', '1440');
$id = 'uji_stateless_' . bin2hex(random_bytes(8));
$idKedaluwarsa = 'uji_gc_expired_' . bin2hex(random_bytes(8));
$idThrottle = 'uji_throttle_' . bin2hex(random_bytes(8));
$idKosong = 'uji_kosong_' . bin2hex(random_bytes(8));
$idBaru = null;

try {
    // 1. Siklus handler: write -> read -> destroy.
    cek($handler->open('', 'PHPSESSID'), 'open() harus true.');
    cek($handler->write($id, 'user_id|42'), 'write() sesi gagal.');
    cek($handler->read($id) === 'user_id|42', 'read() tidak mengembalikan payload.');
    cek($handler->destroy($id), 'destroy() sesi gagal.');
    cek($handler->read($id) === '', 'Sesi masih terbaca setelah destroy().');

    // 1b. Throttle write: payload sama <60 detik tidak menyentuh app_sessions;
    //     setelah 60 detik last_activity diperbarui. Baris kosong pengunjung
    //     baru tidak dibuat, tetapi pengosongan sesi lama tetap ditulis.
    cek($handler->write($idThrottle, 'tetap'), 'write() awal throttle gagal.');
    $sebelum = time() - 30;
    $pdo->prepare('UPDATE app_sessions SET last_activity = ? WHERE session_id = ?')
        ->execute([$sebelum, $idThrottle]);
    cek($handler->read($idThrottle) === 'tetap', 'read() throttle gagal.');
    cek($handler->write($idThrottle, 'tetap'), 'write() throttle gagal.');
    $cekBaris = $pdo->prepare('SELECT payload, last_activity FROM app_sessions WHERE session_id = ?');
    $cekBaris->execute([$idThrottle]);
    $baris = $cekBaris->fetch(PDO::FETCH_ASSOC);
    cek(is_array($baris) && (int) $baris['last_activity'] === $sebelum, 'write() menulis ulang walau payload sama <60 detik.');

    $lama = time() - 120;
    $pdo->prepare('UPDATE app_sessions SET last_activity = ? WHERE session_id = ?')
        ->execute([$lama, $idThrottle]);
    cek($handler->read($idThrottle) === 'tetap', 'read() sebelum sentuh 60 detik gagal.');
    cek($handler->write($idThrottle, 'tetap'), 'write() setelah 60 detik gagal.');
    $cekBaris->execute([$idThrottle]);
    $baris = $cekBaris->fetch(PDO::FETCH_ASSOC);
    cek(is_array($baris) && (int) $baris['last_activity'] > $lama + 60, 'last_activity tidak diperbarui setelah 60 detik.');

    $handler->read($idKosong);
    cek($handler->write($idKosong, ''), 'write() payload kosong gagal.');
    $hitungKosong = $pdo->prepare('SELECT COUNT(*) FROM app_sessions WHERE session_id = ?');
    $hitungKosong->execute([$idKosong]);
    cek((int) $hitungKosong->fetchColumn() === 0, 'Baris sesi kosong pengunjung baru tetap dibuat.');

    $handler->read($idThrottle);
    cek($handler->write($idThrottle, ''), 'write() pengosongan sesi gagal.');
    cek($handler->read($idThrottle) === '', 'Sesi yang dikosongkan tidak tersimpan sebagai payload kosong.');

    // 2. read() mengabaikan sesi kedaluwarsa; gc() hanya menghapus baris lama.
    cek($handler->write($id, 'lama'), 'write() sesi kedaluwarsa gagal.');
    $pdo->prepare('UPDATE app_sessions SET last_activity = ? WHERE session_id = ?')
        ->execute([time() - 72000, $id]);
    cek($handler->read($id) === '', 'Sesi kedaluwarsa masih dikembalikan read().');
    cek($handler->write($idKedaluwarsa, 'baru'), 'write() sesi baru gagal.');
    cek($handler->gc(60) >= 1, 'gc() tidak membersihkan sesi kedaluwarsa.');
    $sisa = $pdo->prepare('SELECT COUNT(*) FROM app_sessions WHERE session_id = :id');
    $sisa->execute([':id' => $id]);
    cek((int) $sisa->fetchColumn() === 0, 'gc() tidak menghapus baris kedaluwarsa.');
    cek($handler->read($idKedaluwarsa) === 'baru', 'gc() ikut menghapus sesi yang masih aktif.');
    cek($handler->close(), 'close() harus true.');
    $handler->destroy($idKedaluwarsa);

    // 3. session_regenerate_id(true) benar-benar menghapus ID lama di database.
    mulai_sesi();
    $lama = session_id();
    $_SESSION['uji_regenerasi'] = 'lama';
    cek(session_regenerate_id(true), 'session_regenerate_id(true) gagal.');
    $idBaru = session_id();
    cek($idBaru !== '' && $idBaru !== $lama, 'ID sesi tidak berubah setelah regenerasi.');
    $_SESSION['uji_regenerasi'] = 'baru';
    session_write_close();

    $cekLama = $pdo->prepare('SELECT COUNT(*) FROM app_sessions WHERE session_id = :id');
    $cekLama->execute([':id' => $lama]);
    cek((int) $cekLama->fetchColumn() === 0, 'ID sesi lama masih ada di app_sessions.');
    $cekBaru = $pdo->prepare('SELECT payload FROM app_sessions WHERE session_id = :id');
    $cekBaru->execute([':id' => $idBaru]);
    $payload = (string) $cekBaru->fetchColumn();
    cek(str_contains($payload, 'baru'), 'Payload sesi baru tidak tersimpan.');
    $handler->destroy($idBaru);
    $idBaru = null;

    // 4. Rate limit PostgreSQL: kunci pada kegagalan ke-5, tahan saat terkunci,
    //    dan terhapus setelah reset (login berhasil).
    $kunci = login_limit_kunci('uji_stateless_' . bin2hex(random_bytes(6)), '198.51.100.77');
    login_limit_reset($kunci);
    cek(login_limit_sisa($kunci, time()) === 0, 'Rate limit baru tidak boleh terkunci.');

    $now = time();
    for ($i = 1; $i <= LOGIN_MAKS_GAGAL - 1; $i++) {
        cek(login_limit_gagal($kunci, $now + $i) === 0, "Kegagalan ke-$i tidak boleh mengunci.");
    }
    $sisaKunci = login_limit_gagal($kunci, $now + LOGIN_MAKS_GAGAL);
    cek($sisaKunci > 0 && $sisaKunci <= LOGIN_MASA_KUNCI, 'Kegagalan ke-5 tidak mengunci 15 menit.');
    cek(login_limit_sisa($kunci, $now + LOGIN_MAKS_GAGAL) === $sisaKunci, 'Sisa kunci dari DB tidak konsisten.');
    cek(login_limit_gagal($kunci, $now + LOGIN_MAKS_GAGAL + 10) > 0, 'Percobaan saat terkunci tidak ditolak.');

    $baris = $pdo->prepare('SELECT attempts, first_attempt_at, locked_until FROM login_attempts WHERE attempt_key = :k');
    $baris->execute([':k' => $kunci]);
    $data = $baris->fetch(PDO::FETCH_ASSOC);
    cek(is_array($data) && (int) $data['attempts'] === LOGIN_MAKS_GAGAL, 'Jumlah kegagalan di DB salah.');
    cek((int) $data['first_attempt_at'] === $now + 1, 'first_attempt_at tidak dipertahankan dalam jendela.');
    cek((int) $data['locked_until'] === $now + LOGIN_MAKS_GAGAL + LOGIN_MASA_KUNCI, 'locked_until di DB salah.');

    login_limit_reset($kunci);
    cek(login_limit_sisa($kunci, $now + LOGIN_MAKS_GAGAL) === 0, 'Reset tidak membuka kunci.');
    $baris->execute([':k' => $kunci]);
    cek($baris->fetchColumn() === false, 'Record login_attempts tidak terhapus saat reset.');
} finally {
    $bersih = $pdo->prepare('DELETE FROM app_sessions WHERE session_id = :id');
    foreach (array_filter([$id, $idKedaluwarsa, $idThrottle, $idKosong, $idBaru]) as $sid) {
        $bersih->execute([':id' => $sid]);
    }
    if (isset($kunci)) {
        login_limit_reset($kunci);
    }
}

echo "OK: stateless session & rate limit PostgreSQL\n";