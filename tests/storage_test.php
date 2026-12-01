<?php
// Uji helper foto produk tanpa jaringan/Supabase sungguhan.
// Jalankan: php tests/storage_test.php
require_once __DIR__ . '/../includes/storage.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new RuntimeException($pesan);
    }
}

function set_env(string $kunci, ?string $nilai): void
{
    if ($nilai === null) {
        putenv($kunci);
        unset($_ENV[$kunci], $_SERVER[$kunci]);
        return;
    }
    putenv($kunci . '=' . $nilai);
    $_ENV[$kunci] = $nilai;
    $_SERVER[$kunci] = $nilai;
}

function tanpa_supabase(): void
{
    set_env('SUPABASE_URL', null);
    set_env('SUPABASE_SERVICE_ROLE_KEY', null);
    set_env('SUPABASE_STORAGE_BUCKET', null);
}

// error_log diarahkan ke berkas agar diagnostik bisa diperiksa dan tidak
// mengotori keluaran tes.
$logUji = tempnam(sys_get_temp_dir(), 'uji_storage_log_');
$logLama = ini_get('error_log');
ini_set('error_log', $logUji);

try {
    // 1. Resolusi URL: lokal memakai $basePrefix, URL publik dikembalikan apa adanya.
    tanpa_supabase();
    cek(url_foto_produk(null) === '', 'Foto null harus menghasilkan URL kosong.');
    cek(url_foto_produk('') === '', 'Foto kosong harus menghasilkan URL kosong.');
    cek(url_foto_produk('abc.webp') === 'assets/img/produk/abc.webp', 'URL lokal salah.');
    cek(url_foto_produk('abc.webp', '../') === '../assets/img/produk/abc.webp', '$basePrefix tidak dipakai.');
    $publik = 'https://abc.supabase.co/storage/v1/object/public/produk/abc.webp';
    cek(url_foto_produk($publik, '../') === $publik, 'URL Supabase tidak boleh diubah.');
    cek(foto_produk_ada($publik), 'URL Supabase harus dianggap ada.');
    cek(!foto_produk_ada('uji_tidak_ada_' . bin2hex(random_bytes(4)) . '.webp'), 'Berkas lokal yang tidak ada harus false.');
    cek(!foto_produk_ada(null), 'Foto null harus false.');

    // 2. Header auth: key baru sb_secret_... tanpa Authorization; JWT eyJ... dengan Bearer.
    $baru = storage_header_auth('sb_secret_uji');
    cek(($baru['apikey'] ?? '') === 'sb_secret_uji' && !isset($baru['Authorization']), 'Key sb_secret_ tidak boleh memakai Authorization.');
    $lama = storage_header_auth('eyJhbGciOiJIUzI1NiJ9.payload.sig');
    cek(($lama['apikey'] ?? '') === 'eyJhbGciOiJIUzI1NiJ9.payload.sig', 'apikey JWT hilang.');
    cek(($lama['Authorization'] ?? '') === 'Bearer eyJhbGciOiJIUzI1NiJ9.payload.sig', 'JWT harus memakai Bearer.');

    // 3. Origin CSP hanya muncul saat Supabase dikonfigurasi.
    set_env('SUPABASE_URL', 'https://abc.supabase.co');
    set_env('SUPABASE_SERVICE_ROLE_KEY', 'sb_secret_uji');
    cek(storage_csp_sumber() === ' https://abc.supabase.co', 'Origin CSP Supabase salah.');
    set_env('SUPABASE_URL', null);
    cek(storage_csp_sumber() === '', 'CSP tidak boleh menambah origin tanpa SUPABASE_URL.');
    tanpa_supabase();

    // 4. Mode lokal: simpan/hapus foto dan tidak mencetak warning.
    $nama = 'uji_storage_' . bin2hex(random_bytes(6)) . '.webp';
    $tmp = tempnam(sys_get_temp_dir(), 'uji_storage_');
    file_put_contents($tmp, 'biner-foto');
    ob_start();
    $hasil = simpan_foto_produk($tmp, $nama, 'image/webp');
    $keluaran = (string) ob_get_clean();
    cek($hasil === $nama, 'Mode lokal harus mengembalikan nama berkas.');
    cek($keluaran === '', 'Penyimpanan lokal mencetak warning: ' . $keluaran);
    cek(foto_produk_ada($nama), 'Berkas lokal hasil simpan tidak ditemukan.');
    cek(url_foto_produk($nama) === 'assets/img/produk/' . $nama, 'URL hasil simpan lokal salah.');
    hapus_foto_produk($nama);
    cek(!foto_produk_ada($nama), 'hapus_foto_produk() tidak menghapus berkas lokal.');

    // 5. Sumber hilang -> null tanpa warning (bukan exception/fatal).
    ob_start();
    $hasil = simpan_foto_produk($tmp . '.hilang', 'x.webp', 'image/webp');
    $keluaran = (string) ob_get_clean();
    cek($hasil === null, 'Sumber hilang harus mengembalikan null.');
    cek($keluaran === '', 'Sumber hilang mencetak warning: ' . $keluaran);

    // 6. Kegagalan HTTP Supabase -> null tanpa warning ke output.
    set_env('SUPABASE_URL', 'http://127.0.0.1:1');
    set_env('SUPABASE_SERVICE_ROLE_KEY', 'sb_secret_uji');
    $tmp = tempnam(sys_get_temp_dir(), 'uji_storage_remote_');
    file_put_contents($tmp, 'biner-foto');
    ob_start();
    $hasil = simpan_foto_produk($tmp, 'remote.webp', 'image/webp');
    $keluaran = (string) ob_get_clean();
    @unlink($tmp);
    cek($hasil === null, 'HTTP Supabase gagal harus mengembalikan null.');
    cek($keluaran === '', 'Kegagalan HTTP mencetak warning: ' . $keluaran);
    $isiLog = (string) @file_get_contents($logUji);
    cek(str_contains($isiLog, 'unggah Supabase gagal'), 'Diagnostik kegagalan HTTP tidak ditulis ke error_log.');
    cek(str_contains($isiLog, 'koneksi/curl'), 'Diagnostik harus menyebut status koneksi/curl.');
    cek(!str_contains($isiLog, 'sb_secret_uji'), 'error_log tidak boleh membocorkan service role key.');
    ob_start();
    hapus_foto_produk('http://127.0.0.1:1/storage/v1/object/public/produk/remote.webp');
    $keluaran = (string) ob_get_clean();
    cek($keluaran === '', 'hapus_foto_produk() mencetak warning saat gagal: ' . $keluaran);

    // 7. Tidak ada halaman di luar helper yang menulis foto langsung.
    $berkasHalaman = array_merge(
        glob(__DIR__ . '/../admin/*.php') ?: [],
        glob(__DIR__ . '/../includes/*.php') ?: [],
        [__DIR__ . '/../index.php']
    );
    $pelanggaran = [];
    foreach ($berkasHalaman as $berkas) {
        if (basename($berkas) === 'storage.php') {
            continue;
        }
        $isi = (string) file_get_contents($berkas);
        if (str_contains($isi, 'move_uploaded_file') || str_contains($isi, 'assets/img/produk')) {
            $pelanggaran[] = basename($berkas);
        }
    }
    cek($pelanggaran === [], 'Masih ada akses foto langsung di luar includes/storage.php: ' . implode(', ', $pelanggaran));
} finally {
    tanpa_supabase();
    ini_set('error_log', $logLama === false ? '' : $logLama);
    @unlink($logUji);
    if (isset($nama)) {
        hapus_foto_produk($nama);
    }
}

echo "OK: URL foto lokal/Supabase, header auth, diagnostik error_log, dan tidak ada akses foto langsung\n";