<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query.php';

$q = get_teks('q');
$id_kategori = (int) ($_GET['kategori'] ?? 0);

$semua = ambil_produk();
$kategori = ambil_kategori();
$daftar = array_values(array_filter($semua, fn($p) =>
    (!$id_kategori || (int) $p['id_kategori'] === $id_kategori)
    && ($q === '' || stripos($p['nama_produk'], $q) !== false)));

$page_title = 'Cek Harga';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Cek Harga &amp; Stok</h1>
                <a class="btn btn--dark" href="barang_keluar.php"><?php echo ikon('keluar'); ?>Catat Barang Keluar</a>
            </header>

            <form class="row" method="get" action="cek_harga.php" role="search">
                <div class="input input--search input--wide">
                    <?php echo ikon('search'); ?>
                    <input type="search" id="search-input" name="q" value="<?php echo e($q); ?>" placeholder="Cari nama barang..." aria-label="Cari nama barang">
                    <span class="small muted" data-jumlah-hasil><?php echo count($daftar); ?> hasil</span>
                    <a class="btn btn--icon" href="<?php echo e(url_query(['q' => null])); ?>" data-hapus-cari aria-label="Hapus pencarian"><?php echo ikon('x', 16); ?></a>
                </div>
                <input type="hidden" name="kategori" value="<?php echo $id_kategori ?: ''; ?>">
            </form>

            <nav class="row" aria-label="Kategori">
                <a class="chip<?php echo $id_kategori ? '' : ' active'; ?>" href="<?php echo e(url_query(['kategori' => null])); ?>"<?php echo $id_kategori ? '' : ' aria-current="page"'; ?>>Semua</a>
                <?php foreach ($kategori as $k): ?>
                    <?php $aktif = $id_kategori === (int) $k['id_kategori']; ?>
                    <a class="chip<?php echo $aktif ? ' active' : ''; ?>" href="<?php echo e(url_query(['kategori' => $k['id_kategori']])); ?>"<?php echo $aktif ? ' aria-current="page"' : ''; ?>><?php echo e($k['nama_kategori']); ?></a>
                <?php endforeach; ?>
            </nav>

            <p id="empty-state" class="card card--soft muted text-center" data-kosong-cari<?php echo $daftar ? ' hidden' : ''; ?>>
                Barang<?php echo $q !== '' ? ' "' . e($q) . '"' : ''; ?> tidak ditemukan. Coba kata kunci lain atau pilih kategori Semua.
            </p>

            <section class="grid grid--3" data-grid-cari>
                <?php foreach ($daftar as $p): ?>
                    <?php
                    [$status, $badge, $warna] = status_stok($p['stok'], $p['stok_minimum']);
                    $warna = $warna ?: 'text-primary';
                    $skala = (int) $p['stok_minimum'] > 0 ? (int) $p['stok_minimum'] * 3 : 30;
                    ?>
                    <article class="card card--soft stack">
                        <div class="row between">
                            <span class="icon icon--soft center"><?php echo ikon('tag'); ?></span>
                            <span class="status <?php echo $badge; ?>"><?php echo $status; ?></span>
                        </div>
                        <div>
                            <h3><?php echo e($p['nama_produk']); ?></h3>
                            <p class="price price--lg"><?php echo rupiah($p['harga_jual']); ?></p>
                            <p class="muted small">harga jual</p>
                        </div>
                        <div class="tile stack">
                            <div class="row between">
                                <span class="muted small">Stok</span>
                                <span class="small"><strong class="<?php echo $warna; ?>"><?php echo (int) $p['stok']; ?></strong> <span class="muted">/min <?php echo (int) $p['stok_minimum']; ?></span></span>
                            </div>
                            <progress class="bar <?php echo $warna; ?>" max="<?php echo $skala; ?>" value="<?php echo (int) $p['stok']; ?>" aria-label="Stok <?php echo (int) $p['stok']; ?>, minimum <?php echo (int) $p['stok_minimum']; ?>"><?php echo (int) $p['stok']; ?></progress>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
