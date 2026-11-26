<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query.php';

$q = get_teks('q');
$id_kategori = (int) ($_GET['kategori'] ?? 0);

$halaman = halaman_produk($q, '', 5, (int) get_teks('hal'), id_kategori: $id_kategori);
$kategori = ambil_kategori();
$daftar = $halaman['baris'];

$page_title = 'Cek Harga';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Cek Harga &amp; Stok</h1>
                <a class="btn btn--dark" href="barang_keluar.php"><?php echo ikon('keluar'); ?>Catat Barang Keluar</a>
            </header>

            <form class="row" method="get" action="cek_harga.php" role="search" data-cari-server>
                <div class="input input--search input--wide">
                    <?php echo ikon('search'); ?>
                    <input type="search" id="search-input" name="q" value="<?php echo e($q); ?>" placeholder="Cari nama barang..." aria-label="Cari nama barang">
                    <span class="small muted" data-jumlah-hasil data-ajax-refresh="jumlah-hasil"><?php echo $halaman['total']; ?> hasil</span>
                    <a class="btn btn--icon" href="<?php echo e(url_query(['q' => null, 'hal' => null])); ?>" data-hapus-cari aria-label="Hapus pencarian"><?php echo ikon('x', 16); ?></a>
                </div>
                <input type="hidden" name="kategori" value="<?php echo $id_kategori ?: ''; ?>">
                <input type="hidden" name="hal" value="1">
            </form>

            <nav class="row" aria-label="Kategori">
                <a class="chip<?php echo $id_kategori ? '' : ' active'; ?>" href="<?php echo e(url_query(['kategori' => null, 'hal' => null])); ?>"<?php echo $id_kategori ? '' : ' aria-current="page"'; ?>>Semua</a>
                <?php foreach ($kategori as $k): ?>
                    <?php $aktif = $id_kategori === (int) $k['id_kategori']; ?>
                    <a class="chip<?php echo $aktif ? ' active' : ''; ?>" href="<?php echo e(url_query(['kategori' => $k['id_kategori'], 'hal' => null])); ?>"<?php echo $aktif ? ' aria-current="page"' : ''; ?>><?php echo e($k['nama_kategori']); ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="stack fill" data-paginasi-ajax id="area-daftar">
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

            <footer class="row between push">
                <?php echo nav_halaman($halaman, 'produk'); ?>
            </footer>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
