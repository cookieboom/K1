<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');
$page_title = 'Produk';

// Hapus produk: POST + CSRF, diproses sebelum header dikirim agar bisa redirect.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['hapus'])) {
    csrf_verify();

    $id_hapus = filter_var($_POST['hapus'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id_hapus === false) {
        $_SESSION['flash'] = 'Produk yang ingin dihapus tidak ditemukan.';
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM produk WHERE id_produk = ? RETURNING kode_produk, foto');
            $stmt->execute([$id_hapus]);
            $dihapus = $stmt->fetch();

            if (!$dihapus) {
                $_SESSION['flash'] = 'Produk yang ingin dihapus tidak ditemukan.';
            } else {
                if ($dihapus['foto']) {
                    @unlink(__DIR__ . '/../assets/img/produk/' . $dihapus['foto']);
                }
                $_SESSION['flash'] = 'Produk ' . $dihapus['kode_produk'] . ' dihapus.';
                $_SESSION['flash_ok'] = true;
            }
        } catch (PDOException $e) {
            // 23503 = foreign key RESTRICT: produk sudah punya riwayat mutasi_stok.
            if ($e->getCode() === '23503') {
                $_SESSION['flash'] = 'Produk tidak bisa dihapus karena memiliki riwayat mutasi stok.';
            } else {
                error_log('Gagal menghapus produk: ' . $e->getMessage());
                $_SESSION['flash'] = 'Produk gagal dihapus. Coba lagi.';
            }
        }
    }

    header('Location: produk.php');
    exit;
}

$produk = ambil_produk();
$kategori = ['Semua', 'Beras & Tepung', 'Minyak', 'Mi Instan', 'Minuman', 'Bumbu', 'Telur & Susu', 'Gula & Kopi', 'Kebutuhan Rumah'];

$keyword = get_teks('q');
$kat = in_array(get_teks('kategori'), $kategori, true) ? get_teks('kategori') : 'Semua';

$hasil = array_values(array_filter($produk, fn($p) =>
    ($kat === 'Semua' || $p['nama_kategori'] === $kat)
    && ($keyword === '' || stripos($p['nama_produk'], $keyword) !== false || stripos($p['kode_produk'], $keyword) !== false)));

// Pagination berjalan di browser (data-paginasi); server mengirim semua hasil terfilter.
$totalRows = count($hasil);
$daftarProduk = $hasil;

include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Data Produk</h1>
                <div class="row">
                    <a class="btn" href="#"><?php echo ikon('download'); ?>Ekspor</a>
                    <a class="btn btn--primary" href="kategori.php">Kelola Kategori</a>
                    <a class="btn btn--primary" href="produk_tambah.php"><?php echo ikon('plus'); ?>Tambah Produk</a>
                </div>
            </header>

            <div class="row">
                <form class="row" action="produk.php" method="get">
                    <label class="input">
                        <?php echo ikon('search'); ?>
                        <input type="search" id="search-input" name="q" value="<?php echo e($keyword); ?>" placeholder="Cari nama atau kode produk..." aria-label="Cari produk">
                    </label>
                    <?php if ($kat !== 'Semua'): ?><input type="hidden" name="kategori" value="<?php echo e($kat); ?>"><?php endif; ?>
                    <button class="btn btn--primary" type="submit">Cari</button>
                </form>
                <nav class="row" aria-label="Kategori">
                    <?php foreach ($kategori as $nama): ?>
                        <a class="chip<?php echo $nama === $kat ? ' active' : ''; ?>" href="<?php echo e(url_query(['kategori' => $nama === 'Semua' ? '' : $nama, 'page' => null])); ?>"<?php echo $nama === $kat ? ' aria-current="page"' : ''; ?>><?php echo e($nama); ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <section class="card card--soft stack fill">
                <div class="scroll" data-paginasi="5">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Satuan</th>
                            <th>Harga Beli</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$daftarProduk): ?>
                            <tr data-baris-kosong>
                                <td colspan="8" class="muted text-center">Tidak ada produk yang cocok.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($daftarProduk as $p): ?>
                            <?php [$status, $badge, $warna] = status_stok($p['stok'], $p['stok_minimum']); ?>
                            <tr>
                                <td>
                                    <div class="row">
                                        <span class="icon icon--soft center"><?php echo ikon('box'); ?></span>
                                        <div>
                                            <h4><?php echo e($p['nama_produk']); ?></h4>
                                            <p class="muted small"><?php echo e($p['kode_produk']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo e($p['nama_kategori']); ?></td>
                                <td><?php echo e($p['satuan']); ?></td>
                                <td><?php echo rupiah($p['harga_beli']); ?></td>
                                <td><strong><?php echo rupiah($p['harga_jual']); ?></strong></td>
                                <td class="<?php echo $warna; ?>"><strong><?php echo $p['stok']; ?></strong></td>
                                <td><span class="status <?php echo $badge; ?>"><?php echo $status; ?></span></td>
                                <td>
                                    <div class="row">
                                        <a class="btn btn--icon" href="produk_tambah.php?edit=<?php echo (int) $p['id_produk']; ?>" aria-label="Edit <?php echo e($p['nama_produk']); ?>"><?php echo ikon('pencil'); ?></a>
                                        <form class="form-hapus" method="post" action="produk.php" data-nama="<?php echo e($p['nama_produk']); ?>">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="hapus" value="<?php echo (int) $p['id_produk']; ?>">
                                            <button class="btn btn--icon" type="submit" aria-label="Hapus <?php echo e($p['nama_produk']); ?>"><?php echo ikon('trash'); ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <footer class="row between push">
                    <p class="muted small" data-info-halaman="produk"><?php echo $totalRows; ?> produk</p>
                    <nav class="row" aria-label="Halaman" data-nav-halaman></nav>
                </footer>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
