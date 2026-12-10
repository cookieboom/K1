<?php
// Halaman 404 khusus: dipakai ErrorDocument Apache (.htaccess) maupun akses
// langsung. Header keamanan dikirim oleh mulai_sesi().
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/session.php';
mulai_sesi();

http_response_code(404);

$akar_url = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/';
$url_diminta = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
if (str_starts_with($url_diminta, $akar_url)) {
    $base = str_repeat('../', substr_count(substr($url_diminta, strlen($akar_url)), '/'));
}

$page_title = 'Halaman tidak ditemukan';

include __DIR__ . '/includes/header_public.php';
?>
<section class="card card--soft stack center text-center">
    <p class="muted small">404</p>
    <h1 class="display">Halaman tidak ditemukan</h1>
    <p class="muted">Alamat yang Anda buka sudah dipindahkan atau memang tidak pernah ada.</p>
    <div class="row wrap">
        <a class="btn btn--primary" href="<?php echo e($base); ?>index.php"><?php echo ikon('basket'); ?>Kembali ke Halaman Utama</a>
        <a class="btn" href="<?php echo e($base); ?>auth/login.php"><?php echo ikon('user'); ?>Masuk Petugas</a>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>