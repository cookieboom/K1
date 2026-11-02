<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/mutasi.php';
require_once __DIR__ . '/../includes/query.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    try {
        $tanggal = (string) ($_POST['tanggal'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw new RuntimeException('Tanggal tidak valid.');
        }
        $id_pemasok = (int) ($_POST['id_pemasok'] ?? 0);
        if ($id_pemasok <= 0) {
            throw new RuntimeException('Pilih pemasok terlebih dahulu.');
        }

        $hasil = catat_transaksi([
            'jenis' => 'masuk',
            'tanggal' => $tanggal,
            'id_user' => (int) $_SESSION['user_id'],
            'id_pemasok' => $id_pemasok,
        ], baris_dari_post());

        $_SESSION['flash'] = "Barang masuk {$hasil['nomor']} tersimpan: {$hasil['produk']} produk · {$hasil['unit']} unit.";
        $_SESSION['flash_ok'] = true;
    } catch (RuntimeException $e) {
        $_SESSION['flash'] = $e->getMessage();
    }
    header('Location: barang_masuk.php');
    exit;
}

$page_title = 'Barang Masuk';
include __DIR__ . '/../includes/header_admin.php';

$barang = ambil_produk();
$pemasok = ambil_pemasok();
$sesi_ini = mutasi_terakhir('masuk', 100);
?>
            <header class="row between">
                <h1>Catat Barang Masuk</h1>
                <div class="row">
                <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>
                <nav class="row tabs">
                    <a class="chip active row" href="barang_masuk.php" aria-current="page"><?php echo ikon('masuk', 16); ?>Barang Masuk</a>
                    <a class="chip row" href="barang_keluar.php"><?php echo ikon('keluar', 16); ?>Barang Keluar</a>
                </nav>
                </div>
            </header>

            <div class="split fill">
                <form class="card card--soft stack" action="" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="cols">
                        <label>Tanggal
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></span>
                        </label>
                        <label>Pemasok
                            <span class="input"><?php echo ikon('truck'); ?>
                                <select name="id_pemasok" required>
                                    <?php foreach ($pemasok as $p): ?>
                                        <option value="<?php echo (int) $p['id_pemasok']; ?>"<?php echo get_teks('pemasok') === (string) $p['id_pemasok'] ? ' selected' : ''; ?>><?php echo e($p['nama_pemasok']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </label>
                        <label>Dicatat oleh
                            <span class="input"><?php echo ikon('user'); ?><input type="text" value="<?php echo e($nama); ?>" readonly><span class="row small"><?php echo ikon('lock', 14); ?>otomatis</span></span>
                        </label>
                    </div>

                    <div class="scroll" data-paginasi="5">
                    <table class="table" data-mutasi="masuk">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah masuk</th><th>Stok baru</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => $p): ?>
                                <tr data-stok="<?php echo (int) $p['stok']; ?>">
                                    <td class="muted"><?php echo $i + 1; ?></td>
                                    <td>
                                        <div class="row">
                                            <span class="icon icon--soft center"><?php echo ikon('box'); ?></span>
                                            <div>
                                                <input type="hidden" name="id_produk[]" value="<?php echo (int) $p['id_produk']; ?>">
                                                <h4><?php echo e($p['nama_produk']); ?></h4>
                                                <p class="muted small">Satuan: <?php echo e($p['satuan']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="<?php echo (int) $p['stok'] === 0 ? 'text-danger' : ''; ?>"><?php echo (int) $p['stok'] . ' ' . strtolower($p['satuan']); ?></td>
                                    <td>
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="0" min="0" aria-label="Jumlah masuk">
                                            <button class="btn btn--icon btn--primary" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td><strong data-hasil><?php echo (int) $p['stok']; ?></strong> <span class="text-primary small" data-selisih>+0</span></td>
                                    <td><button class="btn btn--icon" type="button" data-hapus-baris aria-label="Hapus baris"><?php echo ikon('trash', 16); ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if (!$barang): ?><p class="muted small text-center">Belum ada produk. Tambahkan produk dulu di menu Produk.</p><?php endif; ?>

                    <footer class="row between push">
                        <nav class="row" aria-label="Halaman" data-nav-halaman></nav>
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Cek fisik barang dan jumlahnya sebelum disimpan. Kesalahan dikoreksi oleh pemilik lewat Stock Opname.</p>
                        <div class="row">
                            <a class="btn" href="index.php">Batal</a>
                            <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan</button>
                        </div>
                    </footer>
                </form>

                <aside class="card card--soft stack aside">
                    <h3>Masuk sesi ini</h3>
                    <div class="stack" data-paginasi="5">
                    <?php foreach ($sesi_ini as $m): ?>
                        <div class="tile row">
                            <span class="icon icon--dark center"><?php echo ikon('truck', 16); ?></span>
                            <div>
                                <h4><?php echo e($m['nama_pemasok'] ?? $m['nama_produk']); ?></h4>
                                <p class="muted small">#<?php echo e($m['no_transaksi']); ?> · <?php echo date('H:i', strtotime($m['tanggal'])); ?></p>
                            </div>
                            <strong class="text-primary small push-left">+<?php echo (int) $m['jumlah']; ?> unit</strong>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <?php if (!$sesi_ini): ?><p class="muted small">Belum ada penerimaan hari ini.</p><?php endif; ?>
                </aside>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
