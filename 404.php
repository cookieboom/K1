<?php
// Halaman 404 khusus: dipakai ErrorDocument Apache (.htaccess) maupun akses
// langsung. Header keamanan dikirim oleh mulai_sesi().
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/session.php';
mulai_sesi();

http_response_code(404);
$page_title = 'Halaman tidak ditemukan';

include __DIR__ . '/includes/header_public.php';
?>
<section class="card card--soft stack center">
    <p class="muted small">404</p>
    <h1 class="display">Halaman tidak ditemukan</h1>
    <p class="muted">Alamat yang Anda buka sudah dipindahkan atau memang tidak pernah ada.</p>
    <div class="row">
        <a class="btn btn--primary" href="<?php echo e($base); ?>index.php"><?php echo ikon('basket'); ?>Kembali ke Halaman Utama</a>
        <a class="btn" href="<?php echo e($base); ?>auth/login.php"><?php echo ikon('user'); ?>Masuk Petugas</a>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>