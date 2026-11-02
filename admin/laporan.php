<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
require_once __DIR__ . '/../includes/query.php';
require_once __DIR__ . '/../includes/laporan.php';

$f = filter_laporan($_GET);
$rekap = rekap_laporan($f);
$daftar_kategori = ambil_kategori();
$daftar_petugas = ambil_petugas();

$total = hitung_riwayat($f);
$totalPages = max(1, (int) ceil($total / PER_HALAMAN));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$riwayat = ambil_riwayat($f, PER_HALAMAN, ($page - 1) * PER_HALAMAN);

$query_unduh = http_build_query(array_filter($f, fn($v) => $v !== '' && $v !== 0));
$periode = date('d-m-Y', strtotime($f['dari'])) . ' s/d ' . date('d-m-Y', strtotime($f['sampai']));

$page_title = 'Laporan';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <h1>Laporan Persediaan</h1>
                    <p class="muted small">Periode <?php echo e($periode); ?></p>
                </div>
                <div class="row no-print">
                    <button class="btn" type="button" data-cetak><?php echo ikon('file-text'); ?>Cetak</button>
                    <a class="btn btn--primary" href="laporan_unduh.php?<?php echo e($query_unduh); ?>"><?php echo ikon('download'); ?>Unduh Laporan</a>
                </div>
            </header>

            <form class="card card--soft stack no-print" action="laporan.php" method="get">
                <div class="cols">
                    <label>Dari tanggal
                        <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="dari" value="<?php echo e($f['dari']); ?>" required></span>
                    </label>
                    <label>Sampai tanggal
                        <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="sampai" value="<?php echo e($f['sampai']); ?>" required></span>
                    </label>
                    <label>Jenis mutasi
                        <span class="input">
                            <select name="jenis">
                                <option value="">Semua jenis</option>
                                <?php foreach (JENIS_MUTASI as $kunci => $label): ?>
                                    <option value="<?php echo $kunci; ?>"<?php echo $f['jenis'] === $kunci ? ' selected' : ''; ?>><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>
                    <label>Kategori
                        <span class="input">
                            <select name="kategori">
                                <option value="0">Semua kategori</option>
                                <?php foreach ($daftar_kategori as $k): ?>
                                    <option value="<?php echo (int) $k['id_kategori']; ?>"<?php echo $f['kategori'] === (int) $k['id_kategori'] ? ' selected' : ''; ?>><?php echo e($k['nama_kategori']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>
                    <label>Petugas pencatat
                        <span class="input">
                            <select name="petugas">
                                <option value="0">Semua petugas</option>
                                <?php foreach ($daftar_petugas as $u): ?>
                                    <option value="<?php echo (int) $u['id_user']; ?>"<?php echo $f['petugas'] === (int) $u['id_user'] ? ' selected' : ''; ?>><?php echo e($u['nama']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>
                </div>
                <div class="row">
                    <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Terapkan</button>
                    <a class="btn" href="laporan.php">Atur ulang</a>
                </div>
            </form>

            <section class="grid">
                <article class="card card--soft stack">
                    <h3>Stok awal</h3>
                    <div class="row"><span class="display"><?php echo $rekap['stok_awal']; ?></span><span class="muted small">unit</span></div>
                    <p class="muted small">Sebelum <?php echo e(date('d-m-Y', strtotime($f['dari']))); ?></p>
                </article>
                <article class="card card--soft stack">
                    <h3>Barang masuk</h3>
                    <div class="row"><span class="display text-primary">+<?php echo $rekap['masuk_unit']; ?></span><span class="muted small">unit</span></div>
                    <p class="muted small"><?php echo $rekap['masuk_transaksi']; ?> transaksi</p>
                </article>
                <article class="card card--soft stack">
                    <h3>Barang keluar</h3>
                    <div class="row"><span class="display text-danger">-<?php echo $rekap['keluar_unit']; ?></span><span class="muted small">unit</span></div>
                    <p class="muted small">
                        Terjual <?php echo $rekap['terjual']; ?> · Rusak <?php echo $rekap['rusak']; ?> · Kedaluwarsa <?php echo $rekap['kedaluwarsa']; ?><?php echo $rekap['keluar_tanpa_alasan'] > 0 ? ' · Tanpa alasan ' . $rekap['keluar_tanpa_alasan'] : ''; ?>
                    </p>
                </article>
                <article class="card card--soft stack">
                    <h3>Stok akhir</h3>
                    <div class="row"><span class="display"><?php echo $rekap['stok_akhir']; ?></span><span class="muted small">unit</span></div>
                    <p class="muted small">Sampai <?php echo e(date('d-m-Y', strtotime($f['sampai']))); ?></p>
                </article>
            </section>

            <p class="row muted small">
                <?php echo ikon('clipboard-check', 16); ?>
                Penyesuaian stock opname: <?php echo format_perubahan($rekap['opname_selisih']); ?> unit (<?php echo $rekap['opname_transaksi']; ?> transaksi).
                Rumus: stok awal + masuk − keluar ± opname = stok akhir.
            </p>
            <?php if ($rekap['selisih'] !== 0): ?>
                <p class="alert" role="alert">
                    Angka belum cocok, selisih <?php echo format_perubahan($rekap['selisih']); ?> unit. Biasanya karena stok produk diubah langsung (bukan lewat barang masuk/keluar/opname) atau ada transaksi dengan tanggal mundur.
                </p>
            <?php endif; ?>

            <section class="card card--soft stack">
                <div class="row between">
                    <div>
                        <h3>Riwayat Mutasi</h3>
                        <p class="muted small"><?php echo $total; ?> catatan<?php echo ($f['jenis'] !== '' || $f['petugas'] > 0) ? ' (sesuai filter jenis/petugas)' : ''; ?></p>
                    </div>
                </div>

                <div class="scroll">
                    <table class="table">
                        <thead>
                            <tr><th>Waktu</th><th>No. transaksi</th><th>Produk</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th><th>Stok</th><th>Pencatat</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$riwayat): ?>
                                <tr><td colspan="8" class="muted text-center">Tidak ada mutasi pada periode dan filter ini.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($riwayat as $m): ?>
                                <?php $ubah = perubahan_stok($m); ?>
                                <tr>
                                    <td><?php echo e(date('d-m-Y H:i', strtotime($m['tanggal']))); ?></td>
                                    <td><?php echo e($m['no_transaksi']); ?></td>
                                    <td><?php echo e($m['nama_produk']); ?></td>
                                    <td><?php echo e(JENIS_MUTASI[$m['jenis']] ?? $m['jenis']); ?></td>
                                    <td><?php echo e(keterangan_mutasi($m)); ?></td>
                                    <td><strong class="<?php echo $ubah > 0 ? 'text-primary' : ($ubah < 0 ? 'text-danger' : ''); ?>"><?php echo format_perubahan($ubah); ?></strong> <span class="muted small"><?php echo e($m['satuan']); ?></span></td>
                                    <td class="muted small"><?php echo (int) $m['stok_sebelum']; ?> → <?php echo (int) $m['stok_sesudah']; ?></td>
                                    <td><?php echo e($m['petugas']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <footer class="row between push no-print">
                    <p class="muted small">Halaman <?php echo $page; ?> dari <?php echo $totalPages; ?></p>
                    <?php include __DIR__ . '/../includes/pagination.php'; ?>
                </footer>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
