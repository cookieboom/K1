<?php
// require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Barang Masuk';
include __DIR__ . '/../includes/header_admin.php';

$barang = [
    ['Telur Ayam',        'Kg',     3, 10],
    ['Susu Kental Manis', 'Kaleng', 0, 12],
    ['Minyak Fortune 1 L', 'Pcs',   0, 8],
];
$sesi_ini = [
    ['Agen Indofood',      '#BM-0424 · 19:12', 40],
    ['Distributor Aqua',   '#BM-0423 · 19:05', 24],
];
$pemasok = ['UD Makmur Jaya', 'Agen Indofood', 'Distributor Aqua'];
?>
            <header class="row between">
                <h1>Catat Barang Masuk</h1>
                <nav class="row tabs">
                    <a class="chip active row" href="barang_masuk.php" aria-current="page"><?php echo ikon('masuk', 16); ?>Barang Masuk</a>
                    <a class="chip row" href="barang_keluar.php"><?php echo ikon('keluar', 16); ?>Barang Keluar</a>
                </nav>
            </header>

            <div class="split fill">
                <form class="card card--soft stack" action="" method="post">
                    <?php echo csrf_field(); ?>
                    <h3>Penerimaan barang</h3>
                    <div class="cols">
                        <label>Tanggal
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></span>
                        </label>
                        <label>Pemasok
                            <span class="input"><?php echo ikon('truck'); ?>
                                <select name="pemasok" required>
                                    <?php foreach ($pemasok as $p): ?>
                                        <option><?php echo e($p); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </label>
                        <label>Dicatat oleh
                            <span class="input"><?php echo ikon('user'); ?><input type="text" value="<?php echo e($nama); ?>" readonly><span class="row small"><?php echo ikon('lock', 14); ?>otomatis</span></span>
                        </label>
                    </div>

                    <div>
                        <h3>Barang yang datang</h3>
                        <p class="muted small" data-ringkasan><?php echo count($barang); ?> produk · <?php echo array_sum(array_column($barang, 3)); ?> unit</p>
                    </div>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>

                    <div class="scroll">
                    <table class="table" data-mutasi="masuk">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah masuk</th><th>Stok baru</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => [$produk, $satuan, $stok, $jumlah]): ?>
                                <tr data-stok="<?php echo $stok; ?>">
                                    <td class="muted"><?php echo $i + 1; ?></td>
                                    <td>
                                        <div class="row">
                                            <span class="icon icon--soft center"><?php echo ikon('box'); ?></span>
                                            <div>
                                                <h4><?php echo e($produk); ?></h4>
                                                <p class="muted small">Satuan: <?php echo e($satuan); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="<?php echo $stok === 0 ? 'text-danger' : ''; ?>"><?php echo $stok . ' ' . strtolower($satuan); ?></td>
                                    <td>
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="<?php echo $jumlah; ?>" min="1" aria-label="Jumlah masuk">
                                            <button class="btn btn--icon btn--primary" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td><strong data-hasil><?php echo $stok + $jumlah; ?></strong> <span class="text-primary small" data-selisih>+<?php echo $jumlah; ?></span></td>
                                    <td><button class="btn btn--icon" type="button" data-hapus-baris aria-label="Hapus baris"><?php echo ikon('trash', 16); ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Cek fisik barang dan jumlahnya sebelum disimpan. Kesalahan dikoreksi oleh pemilik lewat Stock Opname.</p>
                        <div class="row">
                            <a class="btn" href="index.php">Batal</a>
                            <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan</button>
                        </div>
                    </footer>
                </form>

                <aside class="card card--soft stack aside">
                    <h3>Masuk sesi ini</h3>
                    <?php foreach ($sesi_ini as [$dari, $info, $unit]): ?>
                        <div class="tile row">
                            <span class="icon icon--dark center"><?php echo ikon('truck', 16); ?></span>
                            <div>
                                <h4><?php echo e($dari); ?></h4>
                                <p class="muted small"><?php echo e($info); ?></p>
                            </div>
                            <strong class="text-primary small push-left"><?php echo $unit; ?> unit</strong>
                        </div>
                    <?php endforeach; ?>
                </aside>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
