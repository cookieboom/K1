<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/mutasi.php';
require_once __DIR__ . '/../includes/query.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    try {
        $tanggalPost = $_POST['tanggal'] ?? '';
        $tanggal = is_string($tanggalPost) ? trim($tanggalPost) : '';
        $dt = DateTime::createFromFormat('!Y-m-d', $tanggal);
        if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
            throw new RuntimeException('Tanggal tidak valid.');
        }
        if ($tanggal > date('Y-m-d')) {
            throw new RuntimeException('Tanggal transaksi tidak boleh melebihi hari ini.');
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
        $_SESSION['draft_selesai'] = 'keluar';
    } catch (RuntimeException $e) {
        if ($e instanceof RuntimeException && !$e instanceof PDOException) {
            $_SESSION['flash'] = $e->getMessage();
        } else {
            error_log('Gagal menyimpan barang keluar: ' . $e->getMessage());
            $_SESSION['flash'] = 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.';
        }
    }
    header('Location: barang_keluar.php');
    exit;
}

$jenis = 'keluar';
$hari_ini = mutasi_terakhir($jenis, 5, (int) get_teks('phal'));
if (get_teks('potongan') !== '') {
    include __DIR__ . '/../includes/panel_hari_ini.php';
    exit;
}

$page_title = 'Barang Keluar';
$draft_halaman = 'keluar';
include __DIR__ . '/../includes/header_admin.php';

$halaman = halaman_produk(get_teks('q'), '', 5, (int) get_teks('hal'));
$barang = $halaman['baris'];
$alasan = ['Terjual', 'Kedaluwarsa', 'Rusak'];
?>
            <header class="row between">
                <h1>Catat Barang Keluar</h1>
                <div class="row">
                <form class="row" action="barang_keluar.php" method="get" data-cari-server>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" name="q" value="<?php echo e(get_teks('q')); ?>" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>
                    <input type="hidden" name="hal" value="1">
                </form>
                <nav class="row tabs">
                    <a class="chip row" href="barang_masuk.php"><?php echo ikon('masuk', 16); ?>Barang Masuk</a>
                    <a class="chip active row" href="barang_keluar.php" aria-current="page"><?php echo ikon('keluar', 16); ?>Barang Keluar</a>
                </nav>
                </div>
            </header>

            <div class="split fill">
                <form class="card card--soft stack" action="" method="post" data-draft="keluar">
                    <?php echo csrf_field(); ?>
                    <div class="cols">
                        <label>Tanggal
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" max="<?php echo e(date('Y-m-d')); ?>" required></span>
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

                    <div class="stack" data-paginasi-ajax id="area-daftar">
                    <div class="scroll">
                    <table class="table table--kartu" data-mutasi="keluar">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah keluar</th><th>Alasan</th><th>Sisa</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => $p): ?>
                                <?php $stok = (int) $p['stok']; ?>
                                <tr data-stok="<?php echo $stok; ?>" data-id-produk="<?php echo (int) $p['id_produk']; ?>">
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
                                    <td data-label="Stok saat ini"><?php echo $stok . ' ' . strtolower($p['satuan']); ?></td>
                                    <td data-label="Jumlah keluar">
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="0" min="0" max="<?php echo $stok; ?>" aria-label="Jumlah keluar">
                                            <button class="btn btn--icon btn--dark" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td data-label="Alasan">
                                        <select class="status text-primary" name="alasan[]" aria-label="Alasan">
                                            <?php foreach ($alasan as $a): ?>
                                                <option<?php echo $a === 'Terjual' ? ' selected' : ''; ?>><?php echo $a; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td data-label="Sisa">
                                        <strong data-hasil class="<?php echo $stok <= 0 ? 'text-danger' : ''; ?>"><?php echo $stok; ?></strong>
                                        <p class="muted small">min <?php echo (int) $p['stok_minimum']; ?></p>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if (!$barang): ?><p class="muted small text-center">Belum ada produk. Tambahkan produk dulu di menu Produk.</p><?php endif; ?>

                    <div class="row between"><?php echo nav_halaman($halaman, 'produk'); ?></div>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Sistem hanya mengurangi stok. Total belanja dan pembayaran tidak dicatat.</p>
                        <div class="row">
                            <a class="btn" href="index.php">Batal</a>
                            <button class="btn btn--dark" type="submit"><?php echo ikon('check'); ?>Simpan</button>
                        </div>
                    </footer>
                </form>

                <?php include __DIR__ . '/../includes/panel_hari_ini.php'; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
