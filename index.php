<?php
$page_title = 'Katalog';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/query.php';

$kategori = ['Semua', ...array_column(ambil_kategori(), 'nama_kategori')];

$keyword = get_teks('q');
$kat = in_array(get_teks('kategori'), $kategori, true) ? get_teks('kategori') : 'Semua';

// Urutan sama dengan status_stok(): Tersedia, Menipis, Habis.
$halaman = halaman_produk($keyword, $kat === 'Semua' ? '' : $kat, 8, (int) get_teks('page'),
    'CASE WHEN p.stok <= 0 THEN 2 WHEN p.stok < p.stok_minimum THEN 1 ELSE 0 END, p.nama_produk');
$daftarProduk = $halaman['baris'];
$page = $halaman['hal'];
$totalPages = $halaman['total_hal'];

// Infinite scroll: app.js meminta halaman berikutnya dengan ?potongan=1 dan
// hanya menerima kartu produknya, bukan seluruh halaman.
if (get_teks('potongan') !== '') {
    include __DIR__ . '/includes/kartu_produk.php';
    exit;
}

include __DIR__ . '/includes/header_public.php';
?>
<section class="split">
    <section class="card card--gradient stack start">
        <h1 class="display">Cek stok dulu,<br>baru ke toko.</h1>
        <p>Harga dan stok diperbarui setiap ada pencatatan. Pembelian tetap langsung di toko.</p>
        <form class="input input--search" action="index.php" method="get">
            <?php echo ikon('search', 20); ?>
            <input type="search" id="search-input" name="q" placeholder="Cari beras, minyak, telur..." value="<?php echo e($keyword); ?>" aria-label="Cari barang">
            <?php if ($kat !== 'Semua'): ?><input type="hidden" name="kategori" value="<?php echo e($kat); ?>"><?php endif; ?>
            <button class="btn btn--primary" type="submit">Cari</button>
        </form>
    </section>

    <section class="card card--dark stack between aside">
        <p class="muted">Jam buka</p>
        <dl class="stack">
            <div class="row between">
                <dt>Pagi</dt>
                <dd class="brand">07.00 – 12.00</dd>
            </div>
            <div class="row between">
                <dt>Malam</dt>
                <dd class="brand">19.00 – 21.00</dd>
            </div>
        </dl>
        <p class="chip chip--glass row small">
            <span class="icon icon--primary center">
                <?php echo ikon('map-pin', 16); ?>
            </span>
            Duren, Kec. Talun, Kabupaten Blitar, Jawa Timur
        </p>
    </section>
</section>

<nav class="row" aria-label="Kategori">
    <?php foreach ($kategori as $nama): ?>
        <a href="<?php echo e(url_query(['kategori' => $nama === 'Semua' ? '' : $nama, 'page' => null])); ?>" class="chip<?php echo $nama === $kat ? ' active' : ''; ?>"<?php echo $nama === $kat ? ' aria-current="page"' : ''; ?>><?php echo e($nama); ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$daftarProduk): ?>
    <p class="card card--soft muted text-center">
        Barang<?php echo $keyword !== '' ? ' "' . e($keyword) . '"' : ''; ?> tidak ditemukan<?php echo $kat !== 'Semua' ? ' di kategori ' . e($kat) : ''; ?>.
        <a href="index.php">Lihat semua barang</a>
    </p>
<?php endif; ?>

<section class="grid" data-katalog>
    <?php include __DIR__ . '/includes/kartu_produk.php'; ?>
</section>

<?php if ($page < $totalPages): ?>
    <div class="center" data-muat-lagi="<?php echo e(url_query(['page' => $page + 1, 'potongan' => 1])); ?>" data-total="<?php echo $totalPages; ?>">
        <a class="btn" href="<?php echo e(url_query(['page' => $page + 1])); ?>">Muat lebih banyak</a>
    </div>
<?php endif; ?>

<dialog class="card modal modal--gambar" id="dialog-gambar" aria-labelledby="dialog-gambar-judul">
    <form class="stack" method="dialog">
        <img src="" alt="" data-gambar-foto>
        <div class="row between">
            <h2 id="dialog-gambar-judul" data-gambar-nama></h2>
            <button class="btn" aria-label="Tutup"><?php echo ikon('x', 20); ?></button>
        </div>
    </form>
</dialog>
<?php include __DIR__ . '/includes/footer.php'; ?>
