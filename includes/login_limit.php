<?php
// Pembatasan percobaan login gagal per kombinasi username + IP. Disimpan di
// berkas JSON, bukan sesi, agar penyerang tidak bisa mereset penghitung cukup
// dengan membuang cookie. flock menjaga penulisan aman antar-request paralel.
const LOGIN_MAKS_GAGAL = 5;
const LOGIN_JENDELA = 600;     // detik: 5 kegagalan berturut-turut
const LOGIN_MASA_KUNCI = 600;  // detik: masa kunci setelah batas tercapai

function login_limit_file(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sembako_a1_login_limit.json';
}

// Username dinormalisasi lalu di-hash bersama IP agar nama akun tidak
// tersimpan mentah di berkas. IP hanya dari REMOTE_ADDR (bukan header proxy).
function login_limit_kunci(string $username, string $ip): string
{
    return hash('sha256', strtolower(trim($username)) . '|' . $ip);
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

// Sisa detik masa kunci; 0 berarti percobaan masih diizinkan.
function login_limit_sisa(string $kunci, int $sekarang): int
{
    $baris = login_limit_baca()[$kunci] ?? null;
    return $baris ? max(0, (int) ($baris['kunci_sampai'] ?? 0) - $sekarang) : 0;
}

// Catat satu kegagalan; kembalikan sisa detik kunci (0 bila belum diblokir).
function login_limit_gagal(string $kunci, int $sekarang): int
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

function login_limit_reset(string $kunci): void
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