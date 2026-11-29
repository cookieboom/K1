<?php
// Pembatasan percobaan login gagal per kombinasi username + IP. Penyimpanan
// utama ada di tabel login_attempts (PostgreSQL) agar konsisten antar-instance
// serverless; berkas JSON di temp hanya fallback bila $pdo tidak tersedia.
const LOGIN_MAKS_GAGAL = 5;
const LOGIN_JENDELA = 600;     // detik: jendela 5 kegagalan
const LOGIN_MASA_KUNCI = 900;  // detik: masa kunci 15 menit setelah batas tercapai

function login_limit_file(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sembako_a1_login_limit.json';
}

// Username dinormalisasi lalu di-hash bersama IP agar nama akun tidak
// tersimpan mentah di database/berkas. IP hanya dari REMOTE_ADDR.
function login_limit_kunci(string $username, string $ip): string
{
    return hash('sha256', strtolower(trim($username)) . '|' . $ip);
}

function login_limit_pdo(): ?PDO
{
    $pdo = $GLOBALS['pdo'] ?? null;
    return $pdo instanceof PDO ? $pdo : null;
}

function login_limit_baca(): array
{
    $berkas = login_limit_file();
    if (!is_file($berkas)) {
        return [];
    }
    $fh = @fopen($berkas, 'r');
    if (!$fh) {
        return [];
    }
    flock($fh, LOCK_SH);
    $data = json_decode((string) stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return is_array($data) ? $data : [];
}

function login_limit_sisa_file(string $kunci, int $sekarang): int
{
    $baris = login_limit_baca()[$kunci] ?? null;
    return $baris ? max(0, (int) ($baris['kunci_sampai'] ?? 0) - $sekarang) : 0;
}

// Sisa detik masa kunci; 0 berarti percobaan masih diizinkan.
function login_limit_sisa(string $kunci, int $sekarang): int
{
    $pdo = login_limit_pdo();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('SELECT locked_until FROM login_attempts WHERE attempt_key = :k');
            $stmt->execute([':k' => $kunci]);
            $locked = $stmt->fetchColumn();
            return $locked === false ? 0 : max(0, (int) $locked - $sekarang);
        } catch (PDOException $e) {
            error_log('Gagal membaca rate limit PostgreSQL: ' . $e->getMessage());
        }
    }
    return login_limit_sisa_file($kunci, $sekarang);
}

function login_limit_gagal_file(string $kunci, int $sekarang): int
{
    $fh = @fopen(login_limit_file(), 'c+');
    if (!$fh) {
        return 0; // penyimpanan gagal: jangan kunci pengguna karena infrastruktur
    }
    flock($fh, LOCK_EX);
    $data = json_decode((string) stream_get_contents($fh), true);
    $data = is_array($data) ? $data : [];

    $baris = $data[$kunci] ?? ['gagal' => 0, 'terakhir' => 0, 'kunci_sampai' => 0];
    $sampai = (int) ($baris['kunci_sampai'] ?? 0);
    if ($sampai > $sekarang) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return $sampai - $sekarang;
    }
    // Kunci sudah lewat atau jeda antar-kegagalan melewati jendela: mulai baru.
    if ($sampai > 0 || (int) ($baris['terakhir'] ?? 0) < $sekarang - LOGIN_JENDELA) {
        $baris = ['gagal' => 0, 'terakhir' => 0, 'kunci_sampai' => 0];
    }

    $baris['gagal'] = (int) $baris['gagal'] + 1;
    $baris['terakhir'] = $sekarang;
    if ($baris['gagal'] >= LOGIN_MAKS_GAGAL) {
        $baris['kunci_sampai'] = $sekarang + LOGIN_MASA_KUNCI;
    }
    $data[$kunci] = $baris;

    // Entri lama dibuang agar berkas tidak tumbuh tanpa batas.
    foreach ($data as $k => $v) {
        if ((int) ($v['terakhir'] ?? 0) < $sekarang - 86400) {
            unset($data[$k]);
        }
    }

    rewind($fh);
    ftruncate($fh, 0);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return max(0, (int) $baris['kunci_sampai'] - $sekarang);
}

// Catat satu kegagalan; kembalikan sisa detik kunci (0 bila belum diblokir).
function login_limit_gagal(string $kunci, int $sekarang): int
{
    $pdo = login_limit_pdo();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO login_attempts (attempt_key, attempts, first_attempt_at, locked_until)
                 VALUES (:k, 1, :now, 0)
                 ON CONFLICT (attempt_key) DO UPDATE SET
                   attempts = CASE
                     WHEN login_attempts.locked_until > :now THEN login_attempts.attempts
                     WHEN login_attempts.first_attempt_at < :batas
                          OR (login_attempts.locked_until > 0 AND login_attempts.locked_until <= :now) THEN 1
                     ELSE login_attempts.attempts + 1
                   END,
                   first_attempt_at = CASE
                     WHEN login_attempts.locked_until > :now THEN login_attempts.first_attempt_at
                     WHEN login_attempts.first_attempt_at < :batas
                          OR (login_attempts.locked_until > 0 AND login_attempts.locked_until <= :now) THEN :now
                     ELSE login_attempts.first_attempt_at
                   END,
                   locked_until = CASE
                     WHEN login_attempts.locked_until > :now THEN login_attempts.locked_until
                     WHEN (CASE
                             WHEN login_attempts.first_attempt_at < :batas
                                  OR (login_attempts.locked_until > 0 AND login_attempts.locked_until <= :now) THEN 1
                             ELSE login_attempts.attempts + 1
                           END) >= :maks THEN :kunci
                     ELSE 0
                   END
                 RETURNING locked_until'
            );
            $stmt->execute([
                ':k' => $kunci,
                ':now' => $sekarang,
                ':batas' => $sekarang - LOGIN_JENDELA,
                ':maks' => LOGIN_MAKS_GAGAL,
                ':kunci' => $sekarang + LOGIN_MASA_KUNCI,
            ]);
            return max(0, (int) $stmt->fetchColumn() - $sekarang);
        } catch (PDOException $e) {
            error_log('Gagal mencatat rate limit PostgreSQL: ' . $e->getMessage());
        }
    }
    return login_limit_gagal_file($kunci, $sekarang);
}

function login_limit_reset_file(string $kunci): void
{
    $berkas = login_limit_file();
    if (!is_file($berkas)) {
        return;
    }
    $fh = @fopen($berkas, 'c+');
    if (!$fh) {
        return;
    }
    flock($fh, LOCK_EX);
    $data = json_decode((string) stream_get_contents($fh), true);
    $data = is_array($data) ? $data : [];
    unset($data[$kunci]);
    rewind($fh);
    ftruncate($fh, 0);
    fwrite($fh, json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
}

function login_limit_reset(string $kunci): void
{
    $pdo = login_limit_pdo();
    if ($pdo) {
        try {
            $pdo->prepare('DELETE FROM login_attempts WHERE attempt_key = :k')->execute([':k' => $kunci]);
            return;
        } catch (PDOException $e) {
            error_log('Gagal mereset rate limit PostgreSQL: ' . $e->getMessage());
        }
    }
    login_limit_reset_file($kunci);
}