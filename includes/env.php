<?php
// Loader .env ringan tanpa Composer. Nilai sistem/Vercel (getenv) tidak pernah
// ditimpa, sehingga .env hanya berlaku untuk pengembangan lokal.

// Membaca satu berkas .env menjadi array KEY => value. Format: KEY=value,
// komentar penuh (# ...), dan nilai berkutip "..." atau '...'. Nilai berkutip
// boleh memuat '#' dan '='; kutip penutup diambil dari kemunculan terakhir
// agar sisa seperti " # komentar" ikut dibuang.
function env_parse(string $berkas): array
{
    $hasil = [];
    if (!is_file($berkas) || !is_readable($berkas)) {
        return $hasil;
    }

    foreach (file($berkas, FILE_IGNORE_NEW_LINES) ?: [] as $baris) {
        $baris = trim($baris);
        if ($baris === '' || str_starts_with($baris, '#')) {
            continue;
        }

        $pos = strpos($baris, '=');
        if ($pos === false) {
            continue;
        }

        $kunci = trim(substr($baris, 0, $pos));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $kunci)) {
            continue;
        }

        $nilai = trim(substr($baris, $pos + 1));
        $kutip = $nilai !== '' ? $nilai[0] : '';
        if ($kutip === '"' || $kutip === "'") {
            $nilai = substr($nilai, 1);
            $tutup = strrpos($nilai, $kutip);
            if ($tutup !== false) {
                $nilai = substr($nilai, 0, $tutup);
            }
        } else {
            // Komentar sebaris hanya untuk nilai tanpa kutip: " # ..." atau "# ..."
            if (str_starts_with($nilai, '#')) {
                $nilai = '';
            } else {
                $nilai = rtrim((string) preg_replace('/\s+#.*$/', '', $nilai));
            }
        }

        $hasil[$kunci] = $nilai;
    }

    return $hasil;
}

// Memuat .env ke getenv() dan $_ENV tanpa menimpa variabel yang sudah ada.
// Dipanggil otomatis di akhir berkas dan dari includes/koneksi.php.
function env_muat(?string $berkas = null): void
{
    static $sudah = [];

    $berkas ??= dirname(__DIR__) . '/.env';
    if (isset($sudah[$berkas])) {
        return;
    }
    $sudah[$berkas] = true;

    foreach (env_parse($berkas) as $kunci => $nilai) {
        if (getenv($kunci) !== false) {
            continue;
        }
        putenv($kunci . '=' . $nilai);
        $_ENV[$kunci] = $nilai;
    }
}

function env(string $kunci, ?string $default = null): ?string
{
    $nilai = getenv($kunci);
    if ($nilai !== false) {
        return $nilai;
    }
    if (isset($_ENV[$kunci])) {
        return (string) $_ENV[$kunci];
    }
    if (isset($_SERVER[$kunci])) {
        return (string) $_SERVER[$kunci];
    }
    return $default;
}

env_muat();