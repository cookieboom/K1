<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
$page_title = 'Dashboard';
include __DIR__ . '/../includes/header_admin.php';
require __DIR__ . '/../includes/koneksi.php';

$hari_ini = [
    ['Barang Masuk Hari Ini', $pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM mutasi_stok WHERE jenis = 'masuk' AND tanggal >= CURRENT_DATE AND tanggal < CURRENT_DATE + 1")->fetchColumn(), 'masuk'],
    ['Barang Keluar Hari Ini', $pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM mutasi_stok WHERE jenis = 'keluar' AND tanggal >= CURRENT_DATE AND tanggal < CURRENT_DATE + 1")->fetchColumn(), 'keluar'],
];
$jenis_barang = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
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
