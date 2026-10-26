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
        $sesi = (string) ($_POST['sesi'] ?? '');
        if (!str_starts_with($sesi, 'Pagi') && !str_starts_with($sesi, 'Malam')) {
            throw new RuntimeException('Sesi kerja tidak valid.');
        }

        $hasil = catat_transaksi([
            'jenis' => 'keluar',
            'tanggal' => $tanggal,
            'id_user' => (int) $_SESSION['user_id'],
        ], baris_dari_post());

        $_SESSION['flash'] = "Barang keluar {$hasil['nomor']} tersimpan: {$hasil['produk']} produk · {$hasil['unit']} unit.";
        $_SESSION['flash_ok'] = true;
    } catch (RuntimeException $e) {
        $_SESSION['flash'] = $e->getMessage();
    }
    header('Location: barang_keluar.php');
    exit;
}

$page_title = 'Barang Keluar';
include __DIR__ . '/../includes/header_admin.php';

$barang = ambil_produk();
$hari_ini = mutasi_terakhir('keluar', 5);
$alasan = ['Terjual', 'Kedaluwarsa', 'Rusak'];
?>
            <header class="row between">
                <h1>Catat Barang Keluar</h1>
                <nav class="row tabs">
                    <a class="chip row" href="barang_masuk.php"><?php echo ikon('masuk', 16); ?>Barang Masuk</a>
                    <a class="chip active row" href="barang_keluar.php" aria-current="page"><?php echo ikon('keluar', 16); ?>Barang Keluar</a>
                </nav>
            </header>

            <div class="split fill">
                <form class="card card--soft stack" action="" method="post">
                    <?php echo csrf_field(); ?>
                    <h3>Pencatatan</h3>
                    <div class="cols">
                        <label>Tanggal
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></span>
                        </label>
                        <label>Sesi
                            <span class="input"><?php echo ikon('clock'); ?>
                                <select name="sesi" required>
                                    <option>Pagi · 07.00–12.00</option>
                                    <option>Malam · 19.00–21.00</option>
                                </select>
                            </span>
                        </label>
                        <label>Dicatat oleh
                            <span class="input"><?php echo ikon('user'); ?><input type="text" value="<?php echo e($nama); ?>" readonly><span class="row small"><?php echo ikon('lock', 14); ?>otomatis</span></span>
                        </label>
                    </div>

                    <div>
                        <h3>Barang yang keluar</h3>
                        <p class="muted small" data-ringkasan><?php echo count($barang); ?> produk · 0 unit</p>
                    </div>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>

                    <div class="scroll">
                    <table class="table" data-mutasi="keluar">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah keluar</th><th>Alasan</th><th>Sisa</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => $p): ?>
                                <?php $stok = (int) $p['stok']; ?>
                                <tr data-stok="<?php echo $stok; ?>">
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
                                    <td><?php echo $stok . ' ' . strtolower($p['satuan']); ?></td>
                                    <td>
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="0" min="0" max="<?php echo $stok; ?>" aria-label="Jumlah keluar">
                                            <button class="btn btn--icon btn--dark" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td>
                                        <select class="status text-primary" name="alasan[]" aria-label="Alasan">
                                            <?php foreach ($alasan as $a): ?>
                                                <option<?php echo $a === 'Terjual' ? ' selected' : ''; ?>><?php echo $a; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <strong data-hasil class="<?php echo $stok <= 0 ? 'text-danger' : ''; ?>"><?php echo $stok; ?></strong>
                                        <p class="muted small">min <?php echo (int) $p['stok_minimum']; ?></p>
                                    </td>
                                    <td><button class="btn btn--icon" type="button" data-hapus-baris aria-label="Hapus baris"><?php echo ikon('trash', 16); ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if (!$barang): ?><p class="muted small text-center">Belum ada produk. Tambahkan produk dulu di menu Produk.</p><?php endif; ?>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Sistem hanya mengurangi stok. Total belanja dan pembayaran tidak dicatat.</p>
                        <div class="row">
                            <a class="btn" href="index.php">Batal</a>
                            <button class="btn btn--dark" type="submit"><?php echo ikon('check'); ?>Simpan</button>
                        </div>
                    </footer>
                </form>

                <aside class="card card--soft stack aside">
                    <h3>Keluar Hari Ini</h3>
                    <?php foreach ($hari_ini as $m): ?>
                        <div class="tile row">
                            <span class="icon icon--dark center"><?php echo ikon('keluar', 16); ?></span>
                            <div>
                                <h4><?php echo e($m['nama_produk']); ?></h4>
                                <p class="muted small">#<?php echo e($m['no_transaksi']); ?> · <?php echo date('H:i', strtotime($m['tanggal'])); ?></p>
                            </div>
                            <strong class="small push-left">-<?php echo (int) $m['jumlah']; ?> <?php echo e(strtolower($m['satuan'])); ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$hari_ini): ?><p class="muted small">Belum ada barang keluar hari ini.</p><?php endif; ?>
                </aside>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
