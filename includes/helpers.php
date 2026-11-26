<?php
// Membungkus output data yang berasal dari input pengguna sebelum
// dicetak ke HTML, untuk mencegah XSS (Cross-Site Scripting).
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Prefix relatif ke root proyek ini (bukan root domain) — supaya
// /assets, /index.php, dst tetap benar walau proyek diakses lewat
// subfolder (mis. dp2026.test/kode-praktikum/jobsheet-11/), bukan cuma
// lewat vhost yang document root-nya langsung folder ini.
$__jobsheetRoot = dirname(__DIR__);
$__scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
$__rel = ltrim(str_replace('\\', '/', substr($__scriptDir, strlen($__jobsheetRoot))), '/');
$base = $__rel === '' ? '' : str_repeat('../', substr_count($__rel, '/') + 1);

function get_teks($nama)
{
    return is_string($_GET[$nama] ?? null) ? trim($_GET[$nama]) : '';
}

function url_query(array $ubah)
{
    return '?' . http_build_query(array_filter(array_merge($_GET, $ubah), fn($v) => $v !== '' && $v !== null));
}

// Info "Menampilkan a–b dari N" + maks. 5 tombol (1 … h-1 h h+1 … akhir).
function nav_halaman(array $h, string $label, string $param = 'hal')
{
    $awal = ($h['hal'] - 1) * $h['per'];
    $html = '<p class="muted small">' . ($h['total'] ? 'Menampilkan ' . ($awal + 1) . '–' . ($awal + count($h['baris'])) . ' dari ' . $h['total'] . ' ' : '0 ') . $label . '</p>';
    if ($h['total_hal'] <= 1) return $html;
    $nomor = array_values(array_unique(array_filter([1, $h['hal'] - 1, $h['hal'], $h['hal'] + 1, $h['total_hal']], fn($n) => $n >= 1 && $n <= $h['total_hal'])));
    $html .= '<nav class="row" aria-label="Halaman">';
    foreach ($nomor as $i => $n) {
        if ($i && $n - $nomor[$i - 1] > 1) $html .= '<span class="muted" aria-hidden="true">…</span>';
        $aktif = $n === $h['hal'];
        $html .= '<a class="btn btn--icon' . ($aktif ? ' btn--primary' : '') . '" href="' . e(url_query([$param => $n, 'potongan' => null])) . '"' . ($aktif ? ' aria-current="page"' : '') . '>' . $n . '</a>';
    }
    return $html . '</nav>';
}

function status_stok($stok, $min)
{
    if ($stok <= 0) return ['Habis', 'status_out', 'text-danger'];
    if ($stok < $min) return ['Menipis', 'status_low', 'text-warning'];
    return ['Tersedia', 'status_available', ''];
}

function rupiah($n)
{
    return 'Rp' . number_format($n, 0, ',', '.');
}

function inisial($nama)
{
    return strtoupper(implode('', array_map(fn($k) => $k[0], array_slice(preg_split('/\s+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
}

// "Hari ini 07:02", "Kemarin 19:01", atau "12 Sep 2026".
// $jam = false untuk format tanggal saja ("12 Sep 2026").
function waktu_login($waktu, $jam = true)
{
    if (!$waktu) return 'Belum pernah';
    $t = strtotime($waktu);
    $pukul = $jam ? ' ' . date('H:i', $t) : '';
    if (date('Y-m-d', $t) === date('Y-m-d')) return 'Hari ini' . $pukul;
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Kemarin' . $pukul;
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $bulan[date('n', $t) - 1] . ' ' . date('Y', $t);
}

function ikon($nama, $ukuran = 18)
{
    $svg = file_get_contents(__DIR__ . '/../assets/component/' . $nama . '.svg');
    return str_replace('<svg ', '<svg width="' . $ukuran . '" height="' . $ukuran . '" aria-hidden="true" ', trim($svg));
}
