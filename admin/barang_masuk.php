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
        $id_pemasok = (int) ($_POST['id_pemasok'] ?? 0);
        if ($id_pemasok <= 0) {
            throw new RuntimeException('Pilih pemasok terlebih dahulu.');
        }

        // Token sekali pakai: klik ganda/kirim ulang setelah sukses ditolak
        // sebelum mutasi dibuat, jadi stok tidak bertambah dua kali.
        if (!form_token_konsumsi('barang_masuk', $_POST['form_token'] ?? null)) {
            throw new RuntimeException('Transaksi barang masuk ini sudah diproses. Muat ulang halaman untuk transaksi baru.');
        }

        $hasil = catat_transaksi([
            'jenis' => 'masuk',
            'tanggal' => $tanggal,
            'id_user' => (int) $_SESSION['user_id'],
            'id_pemasok' => $id_pemasok,
        ], baris_dari_post());

        $_SESSION['flash'] = "Barang masuk {$hasil['nomor']} tersimpan: {$hasil['produk']} produk · {$hasil['unit']} unit.";
        $_SESSION['flash_ok'] = true;
        $_SESSION['draft_selesai'] = 'masuk';
    } catch (RuntimeException $e) {
        if ($e instanceof RuntimeException && !$e instanceof PDOException) {
            $_SESSION['flash'] = $e->getMessage();
        } else {
            error_log('Gagal menyimpan barang masuk: ' . $e->getMessage());
            $_SESSION['flash'] = 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.';
        }
    }
    header('Location: barang_masuk.php');
    exit;
}

$jenis = 'masuk';
$hari_ini = mutasi_terakhir($jenis, 5, (int) get_teks('phal'));
if (get_teks('potongan') !== '') {
    include __DIR__ . '/../includes/panel_hari_ini.php';
    exit;
}

$page_title = 'Barang Masuk';
$draft_halaman = 'masuk';
include __DIR__ . '/../includes/header_admin.php';

$halaman = halaman_produk(get_teks('q'), '', 5, (int) get_teks('hal'));
$barang = $halaman['baris'];
$pemasok = ambil_pemasok();
?>
            <header class="row between">
                <h1>Catat Barang Masuk</h1>
                <div class="row">
                <form class="row" action="barang_masuk.php" method="get" data-cari-server>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" name="q" value="<?php echo e(get_teks('q')); ?>" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>
                    <input type="hidden" name="hal" value="1">
                </form>
                <nav class="row tabs">
                    <a class="chip active row" href="barang_masuk.php" aria-current="page"><?php echo ikon('masuk', 16); ?>Barang Masuk</a>
                    <a class="chip row" href="barang_keluar.php"><?php echo ikon('keluar', 16); ?>Barang Keluar</a>
                </nav>
                </div>
            </header>

            <div class="split fill">
                <form class="card card--soft stack" action="" method="post" data-draft="masuk">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form_token" value="<?php echo e(form_token_buat('barang_masuk')); ?>">
                    <div class="cols">
                        <label>Tanggal
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" max="<?php echo e(date('Y-m-d')); ?>" required></span>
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

                    <div class="stack" data-paginasi-ajax id="area-daftar">
                    <div class="scroll">
                    <table class="table table--kartu" data-mutasi="masuk">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah masuk</th><th>Kedaluwarsa <span class="muted small">(opsional)</span></th><th>Stok baru</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => $p): ?>
                                <tr data-stok="<?php echo (int) $p['stok']; ?>" data-id-produk="<?php echo (int) $p['id_produk']; ?>">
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
                                    <td data-label="Stok saat ini" class="<?php echo (int) $p['stok'] === 0 ? 'text-danger' : ''; ?>"><?php echo (int) $p['stok'] . ' ' . strtolower($p['satuan']); ?></td>
                                    <td data-label="Jumlah masuk">
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="0" min="0" aria-label="Jumlah masuk">
                                            <button class="btn btn--icon btn--primary" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td data-label="Kedaluwarsa (opsional)"><span class="input"><input type="date" name="kedaluwarsa[]" min="<?php echo date('Y-m-d'); ?>" aria-label="Tanggal kedaluwarsa (opsional)"></span></td>
                                    <td data-label="Stok baru"><strong data-hasil><?php echo (int) $p['stok']; ?></strong> <span class="text-primary small" data-selisih>+0</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <?php if (!$barang): ?><p class="muted small text-center">Belum ada produk. Tambahkan produk dulu di menu Produk.</p><?php endif; ?>

                    <div class="row between"><?php echo nav_halaman($halaman, 'produk'); ?></div>
                    </div>

                    <footer class="row between push">
                        <div>
                            <p class="row muted small"><?php echo ikon('alert', 16); ?>Cek fisik barang dan jumlahnya sebelum disimpan.</p>
                            <p class="muted small">Kesalahan dikoreksi oleh pemilik lewat Stock Opname.</p>
                        </div>
                        <div class="row">
                            <a class="btn" href="index.php">Batal</a>
                            <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan</button>
                        </div>
                    </footer>
                </form>

                <?php include __DIR__ . '/../includes/panel_hari_ini.php'; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
