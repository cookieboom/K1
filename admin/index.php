<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
$page_title = 'Dashboard';
include __DIR__ . '/../includes/header_admin.php';

$hari_ini = [
    ['Barang Masuk Hari Ini', 120, 'masuk'],
    ['Barang Keluar Hari Ini', 86, 'keluar'],
];
$jenis_barang = 248;
?>
            <header class="row between">
                <h1>Dashboard</h1>
                <a class="btn btn--primary" href="barang_masuk.php"><?php echo ikon('plus'); ?>Catat Barang Masuk</a>
            </header>

            <section class="split">
                <?php foreach ($hari_ini as [$label, $jumlah, $ikon]): ?>
                    <article class="card card--soft stack">
                        <h3><?php echo $label; ?></h3>
                        <div class="row">
                            <span class="icon icon--dark center"><?php echo ikon($ikon, 20); ?></span>
                            <span class="display"><?php echo $jumlah; ?></span>
                            <span class="muted small">unit</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <article class="card card--soft stack">
                <h3>Jenis Barang</h3>
                <div class="row">
                    <span class="icon icon--dark center"><?php echo ikon('box', 20); ?></span>
                    <span class="display"><?php echo $jenis_barang; ?></span>
                    <span class="muted small">jenis</span>
                </div>
            </article>
<?php include __DIR__ . '/../includes/footer.php'; ?>
