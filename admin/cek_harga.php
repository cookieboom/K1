<?php
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Cek Harga';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Cek Harga &amp; Stok</h1>
                <a class="btn btn--primary" href="barang_keluar.php"><?php echo ikon('keluar'); ?>Catat Barang Keluar</a>
            </header>

            <section class="card card--soft stack text-center fill">
                <h3>Halaman Cek Harga sedang disiapkan</h3>
                <p class="muted">Pencarian cepat harga dan sisa stok akan tampil di sini. Sementara itu gunakan menu Barang Masuk atau Barang Keluar.</p>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
