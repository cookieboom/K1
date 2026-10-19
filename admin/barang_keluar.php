<?php
// require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Barang Keluar';
include __DIR__ . '/../includes/header_admin.php';

$barang = [
    // produk, satuan, stok, jumlah, alasan, stok minimum
    ['Indomie Goreng', 'Pcs', 108, 6, 'Terjual',     20],
    ['Aqua 600 ml',    'Dus', 58,  2, 'Terjual',     5],
    ['Telur Ayam',     'Kg',  13,  2, 'Terjual',     8],
    ['Roti Tawar Sari', 'Pcs', 2,  2, 'Kedaluwarsa', 4],
];
$hari_ini = [
    ['Telur Ayam',      '#BK-0388 · 11:05', '-4 kg'],
    ['Roti Tawar Sari', '#BK-0387 · 09:02', '-3'],
    ['Indomie Goreng',  '#BK-0386 · 08:15', '-12'],
];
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
                        <p class="muted small" data-ringkasan><?php echo count($barang); ?> produk · <?php echo array_sum(array_column($barang, 3)); ?> unit</p>
                    </div>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" placeholder="Cari produk di daftar..." aria-label="Cari produk di daftar"></label>

                    <div class="scroll">
                    <table class="table" data-mutasi="keluar">
                        <thead>
                            <tr><th>No</th><th>Produk</th><th>Stok saat ini</th><th>Jumlah keluar</th><th>Alasan</th><th>Sisa</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang as $i => [$produk, $satuan, $stok, $jumlah, $pilih, $min]): ?>
                                <?php $sisa = $stok - $jumlah; ?>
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
                                    <td><?php echo $stok . ' ' . strtolower($satuan); ?></td>
                                    <td>
                                        <div class="row stepper">
                                            <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                            <input type="number" name="jumlah[]" value="<?php echo $jumlah; ?>" min="1" max="<?php echo $stok; ?>" aria-label="Jumlah keluar">
                                            <button class="btn btn--icon btn--dark" type="button" data-step="+" aria-label="Tambah">+</button>
                                        </div>
                                    </td>
                                    <td>
                                        <select class="status <?php echo $pilih === 'Terjual' ? 'text-primary' : 'status_low'; ?>" name="alasan[]" aria-label="Alasan">
                                            <?php foreach ($alasan as $a): ?>
                                                <option<?php echo $a === $pilih ? ' selected' : ''; ?>><?php echo $a; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <strong data-hasil class="<?php echo $sisa <= 0 ? 'text-danger' : ''; ?>"><?php echo $sisa; ?></strong>
                                        <p class="muted small">min <?php echo $min; ?></p>
                                    </td>
                                    <td><button class="btn btn--icon" type="button" data-hapus-baris aria-label="Hapus baris"><?php echo ikon('trash', 16); ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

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
                    <?php foreach ($hari_ini as [$produk, $info, $jumlah]): ?>
                        <div class="tile row">
                            <span class="icon icon--dark center"><?php echo ikon('keluar', 16); ?></span>
                            <div>
                                <h4><?php echo e($produk); ?></h4>
                                <p class="muted small"><?php echo e($info); ?></p>
                            </div>
                            <strong class="small push-left"><?php echo e($jumlah); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </aside>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
