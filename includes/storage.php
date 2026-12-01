<?php
// Penyimpanan foto produk: Supabase Storage di produksi, folder lokal saat
// pengembangan. Semua kegagalan jaringan/berkas dikembalikan sebagai null dan
// tidak pernah mencetak warning ke output halaman.
require_once __DIR__ . '/env.php';

function storage_supabase(): ?array
{
    $url = trim((string) env('SUPABASE_URL', ''));
    $key = trim((string) env('SUPABASE_SERVICE_ROLE_KEY', ''));
    if ($url === '' || $key === '') {
        return null;
    }
    $bucket = trim((string) env('SUPABASE_STORAGE_BUCKET', ''));
    return [
        'url' => rtrim($url, '/'),
        'key' => $key,
        'bucket' => $bucket === '' ? 'produk' : $bucket,
    ];
}

// Key lama (eyJ...) adalah JWT sehingga butuh Authorization; key baru
// sb_secret_... cukup dikenali dari header apikey.
function storage_header_auth(string $key): array
{
    $header = ['apikey' => $key];
    if (str_starts_with($key, 'eyJ')) {
        $header['Authorization'] = 'Bearer ' . $key;
    }
    return $header;
}

// Sumber origin untuk CSP img-src agar foto Supabase tetap tampil.
function storage_csp_sumber(): string
{
    $cfg = storage_supabase();
    if ($cfg === null) {
        return '';
    }
    $bagian = @parse_url($cfg['url']);
    if (!is_array($bagian) || empty($bagian['scheme']) || empty($bagian['host'])) {
        return '';
    }
    $origin = $bagian['scheme'] . '://' . $bagian['host'];
    if (!empty($bagian['port'])) {
        $origin .= ':' . $bagian['port'];
    }
    return ' ' . $origin;
}

// Kirim request HTTP; kembalikan status code atau null bila gagal. Body biner
// dikirim apa adanya. curl dipakai lebih dulu, stream context sebagai cadangan.
// Body respons diisi ke $responsBody agar pemanggil dapat mencatat diagnostik.
function storage_http(string $metode, string $url, array $headers, ?string $body = null, ?string &$responsBody = null): ?int
{
    $responsBody = null;
    $baris = [];
    foreach ($headers as $nama => $nilai) {
        $baris[] = $nama . ': ' . $nilai;
    }

    if (function_exists('curl_init')) {
        $ch = @curl_init($url);
        if ($ch === false) {
            return null;
        }
        @curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metode,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $baris,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($body !== null) {
            @curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $respons = @curl_exec($ch);
        $status = (int) @curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $galatCurl = @curl_error($ch);
        @curl_close($ch);
        if ($respons === false) {
            error_log('Foto produk: curl gagal (' . $metode . '): ' . ($galatCurl === '' ? 'tanpa pesan' : $galatCurl));
            return null;
        }
        $responsBody = (string) $respons;
        return $status;
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $konteks = stream_context_create([
        'http' => [
            'method' => $metode,
            'header' => implode("\r\n", $baris),
            'content' => $body ?? '',
            'ignore_errors' => true,
            'timeout' => 10,
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $respons = @file_get_contents($url, false, $konteks);
    if ($respons === false) {
        $galat = error_get_last();
        error_log('Foto produk: stream HTTP gagal (' . $metode . '): ' . ($galat['message'] ?? 'tanpa pesan'));
        return null;
    }
    if (empty($http_response_header[0])) {
        error_log('Foto produk: stream HTTP tanpa status (' . $metode . ')');
        return null;
    }
    $responsBody = (string) $respons;
    return preg_match('#\s(\d{3})\s#', (string) $http_response_header[0], $m) ? (int) $m[1] : null;
}

function simpan_foto_produk(string $tmpPath, string $namaFile, string $mimeType): ?string
{
    $namaFile = basename($namaFile);
    if ($namaFile === '' || $namaFile === '.' || $namaFile === '..') {
        return null;
    }

    $cfg = storage_supabase();
    if ($cfg === null) {
        // Produksi tanpa env Storage akan mencoba menulis ke filesystem
        // read-only; catat penyebabnya sekali agar mudah terlihat di log.
        if (trim((string) env('SUPABASE_URL', '')) !== '' || trim((string) env('SUPABASE_SERVICE_ROLE_KEY', '')) !== '') {
            error_log('Foto produk: SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY harus diisi keduanya; memakai penyimpanan lokal.');
        }
        $folder = __DIR__ . '/../assets/img/produk';
        if (!is_dir($folder) && !@mkdir($folder, 0775, true) && !is_dir($folder)) {
            error_log('Foto produk: folder lokal tidak dapat dibuat: ' . $folder);
            return null;
        }
        $tujuan = $folder . '/' . $namaFile;
        // Upload asli dipindah dengan move_uploaded_file; hasil kompresi GD
        // adalah berkas biasa sehingga memakai rename/copy.
        if (!@move_uploaded_file($tmpPath, $tujuan) && !@rename($tmpPath, $tujuan)) {
            if (!@copy($tmpPath, $tujuan)) {
                error_log('Foto produk: gagal menulis ' . $tujuan . '. Set SUPABASE_URL + SUPABASE_SERVICE_ROLE_KEY untuk produksi.');
                return null;
            }
            @unlink($tmpPath);
        }
        return $namaFile;
    }

    $isi = @file_get_contents($tmpPath);
    if ($isi === false) {
        error_log('Foto produk: berkas sementara tidak terbaca: ' . $tmpPath);
        return null;
    }
    $objek = $cfg['url'] . '/storage/v1/object/' . rawurlencode($cfg['bucket']) . '/' . rawurlencode($namaFile);
    $headers = array_merge(storage_header_auth($cfg['key']), [
        'Content-Type' => $mimeType,
        'x-upsert' => 'true',
    ]);
    $responsBody = null;
    $status = storage_http('POST', $objek, $headers, $isi, $responsBody);
    if ($status !== 200 && $status !== 201) {
        // Status + potongan respons Supabase (tanpa header/key) untuk Runtime Logs.
        $potongan = trim((string) preg_replace('/\s+/', ' ', substr((string) $responsBody, 0, 300)));
        error_log('Foto produk: unggah Supabase gagal (status ' . ($status === null ? 'koneksi/curl' : $status)
            . ', bucket ' . $cfg['bucket'] . ', berkas ' . $namaFile . '): ' . ($potongan === '' ? '-' : $potongan));
        return null;
    }

    return $cfg['url'] . '/storage/v1/object/public/' . rawurlencode($cfg['bucket']) . '/' . rawurlencode($namaFile);
}

function hapus_foto_produk(?string $foto): void
{
    $foto = trim((string) $foto);
    if ($foto === '') {
        return;
    }

    if (str_starts_with($foto, 'http')) {
        $cfg = storage_supabase();
        if ($cfg === null) {
            return;
        }
        $awalan = $cfg['url'] . '/storage/v1/object/public/' . rawurlencode($cfg['bucket']) . '/';
        if (!str_starts_with($foto, $awalan)) {
            return;
        }
        $nama = rawurldecode(substr($foto, strlen($awalan)));
        if ($nama === '' || str_contains($nama, '/') || str_contains($nama, '..')) {
            return;
        }
        $objek = $cfg['url'] . '/storage/v1/object/' . rawurlencode($cfg['bucket']) . '/' . rawurlencode($nama);
        // Kegagalan hapus tidak boleh menggagalkan transaksi utama.
        storage_http('DELETE', $objek, storage_header_auth($cfg['key']));
        return;
    }

    $nama = basename($foto);
    if ($nama !== '' && $nama !== '.' && $nama !== '..') {
        @unlink(__DIR__ . '/../assets/img/produk/' . $nama);
    }
}

function url_foto_produk(?string $foto, string $basePrefix = ''): string
{
    $foto = trim((string) $foto);
    if ($foto === '') {
        return '';
    }
    if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
        return $foto;
    }
    return $basePrefix . 'assets/img/produk/' . $foto;
}

function foto_produk_ada(?string $foto): bool
{
    $foto = trim((string) $foto);
    if ($foto === '') {
        return false;
    }
    if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
        return true;
    }
    return is_file(__DIR__ . '/../assets/img/produk/' . basename($foto));
}