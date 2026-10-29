<?php
$page_title = 'Katalog';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/query.php';

$kategori = ['Semua', 'Beras & Tepung', 'Minyak', 'Mi Instan', 'Minuman', 'Bumbu', 'Telur & Susu', 'Gula & Kopi', 'Kebutuhan Rumah'];

$produk = ambil_produk();

$perPage = 8;
$keyword = get_teks('q');
$kat = in_array(get_teks('kategori'), $kategori, true) ? get_teks('kategori') : 'Semua';

$hasil = array_values(array_filter($produk, fn($p) =>
    ($kat === 'Semua' || $p['nama_kategori'] === $kat)
    && ($keyword === '' || stripos($p['nama_produk'], $keyword) !== false)));

$rankStatus = ['Tersedia' => 0, 'Menipis' => 1, 'Habis' => 2];
$rank = fn($p) => [$rankStatus[status_stok($p['stok'], $p['stok_minimum'])[0]], $p['nama_produk']];
usort($hasil, fn($a, $b) => $rank($a) <=> $rank($b));

$totalRows = count($hasil);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;
$daftarProduk = array_slice($hasil, $offset, $perPage);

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
            Jl. Contoh Raya No. 1, Malang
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

<section class="grid">
    <?php foreach ($daftarProduk as $p): ?>
        <?php [$status, $badge] = status_stok($p['stok'], $p['stok_minimum']); ?>
        <?php $satuan = strtolower($p['satuan']); ?>
        <?php $ada_foto = $p['foto'] && is_file(__DIR__ . '/assets/img/produk/' . $p['foto']); ?>
        <article class="card card--soft stack<?php echo $status === 'Habis' ? ' out' : ''; ?>">
            <div class="thumb center">
                <?php if ($ada_foto): ?>
                    <img src="<?php echo $base; ?>assets/img/produk/<?php echo e($p['foto']); ?>" alt="<?php echo e($p['nama_produk']); ?>" loading="lazy">
                <?php else: ?>
                    <?php echo ikon('image', 32); ?>
                <?php endif; ?>
            </div>
            <div>
                <p class="muted small"><?php echo e($p['nama_kategori']); ?></p>
                <h3><?php echo e($p['nama_produk']); ?></h3>
            </div>
            <p><span class="price"><?php echo rupiah($p['harga_jual']); ?></span> <span class="muted small">/ <?php echo e($satuan); ?></span></p>
            <div class="row between">
                <p class="small">Stok <strong><?php echo $p['stok']; ?></strong> <?php echo e($satuan); ?></p>
                <span class="status <?php echo $badge; ?>"><?php echo $status; ?></span>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php include __DIR__ . '/includes/pagination.php'; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
