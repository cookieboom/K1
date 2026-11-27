<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');
$page_title = 'Dashboard';

$hari_ini = date('Y-m-d');
$harian = ringkasan_harian();
$persediaan = nilai_persediaan();
$rekap_bulan = ambil_rekap_mutasi(date('Y-m-01'), $hari_ini);
$restok = produk_perlu_restok(8);
$total_restok = $restok ? (int) $restok[0]['total'] : 0;
$pantau_expired = ambil_pantauan_expired();
$tampil_expired = array_slice($pantau_expired, 0, 6);
$tren = tren_mutasi(7);
$terlaris = produk_terlaris_bulan_ini(5);
$aktivitas = ambil_riwayat_mutasi('1970-01-01', $hari_ini, [], 5);

$angka = fn($n) => number_format((int) $n, 0, ',', '.');
$banding = function ($kini, $lalu) use ($angka) {
    $selisih = (int) $kini - (int) $lalu;
    if ($selisih === 0) return 'sama dengan kemarin';
    return ($selisih > 0 ? '▲ ' : '▼ ') . $angka(abs($selisih)) . ' dari kemarin';
};
$nama_hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$puncak = max(1, ...array_map(fn($t) => max((int) $t['masuk'], (int) $t['keluar']), $tren));

include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Dashboard</h1>
                <a class="btn btn--primary" href="barang_masuk.php"><?php echo ikon('plus'); ?>Catat Barang Masuk</a>
            </header>

            <section class="grid">
                <article class="card card--soft card--ringkas stack">
                    <p class="muted">Barang masuk hari ini</p>
                    <p class="display"><?php echo $angka($harian['masuk_hari_ini']); ?></p>
                    <p class="muted small">unit · <?php echo $banding($harian['masuk_hari_ini'], $harian['masuk_kemarin']); ?></p>
                </article>
                <article class="card card--soft card--ringkas stack">
                    <p class="muted">Barang keluar hari ini</p>
                    <p class="display"><?php echo $angka($harian['keluar_hari_ini']); ?></p>
                    <p class="muted small">unit · <?php echo $banding($harian['keluar_hari_ini'], $harian['keluar_kemarin']); ?></p>
                </article>
                <article class="card card--gradient card--ringkas stack">
                    <p>Nilai persediaan</p>
                    <p class="display"><?php echo rupiah($persediaan['nilai']); ?></p>
                    <p class="small"><?php echo $angka($persediaan['jenis']); ?> jenis barang · harga beli</p>
                </article>
                <article class="card card--dark card--ringkas stack">
                    <p>Kerugian bulan ini</p>
                    <p class="display"><?php echo rupiah($rekap_bulan['nilai_kerugian']); ?></p>
                    <div class="row">
                        <span class="chip chip--glass small">Rusak <strong><?php echo $angka($rekap_bulan['rusak']); ?></strong></span>
                        <span class="chip chip--glass small">Kedaluwarsa <strong><?php echo $angka($rekap_bulan['kedaluwarsa']); ?></strong></span>
                    </div>
                </article>
            </section>

            <div class="split">
                <div class="stack">
                    <article class="card card--soft stack">
                        <div class="row between">
                            <h3>Masuk vs keluar · 7 hari</h3>
                            <p class="row muted small">
                                <span class="tren-tanda tren-tanda--masuk"></span>Masuk
                                <span class="tren-tanda tren-tanda--keluar"></span>Keluar
                            </p>
                        </div>
                        <div class="tren">
                            <?php foreach ($tren as $t): ?>
                                <?php $judul = date('j', strtotime($t['tanggal'])) . ' ' . $bulan[date('n', strtotime($t['tanggal'])) - 1] . ': masuk ' . $angka($t['masuk']) . ', keluar ' . $angka($t['keluar']); ?>
                                <div class="tren-hari" title="<?php echo $judul; ?>" aria-label="<?php echo $judul; ?>" role="img">
                                    <div class="tren-batang">
                                        <span class="tren-tanda--masuk" data-tinggi="<?php echo round($t['masuk'] / $puncak * 100); ?>"></span>
                                        <span class="tren-tanda--keluar" data-tinggi="<?php echo round($t['keluar'] / $puncak * 100); ?>"></span>
                                    </div>
                                    <span class="muted small"><?php echo $nama_hari[date('w', strtotime($t['tanggal']))]; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                    <div class="cols cols--2">
                        <article class="card card--soft stack">
                            <h3>Terlaris bulan ini</h3>
                            <?php if (!$terlaris): ?>
                                <p class="muted small">Belum ada penjualan bulan ini.</p>
                            <?php endif; ?>
                            <ol class="stack">
                                <?php foreach ($terlaris as $i => $p): ?>
                                    <li class="row between">
                                        <span><?php echo ($i + 1) . '. ' . e($p['nama_produk']); ?></span>
                                        <strong><?php echo $angka($p['terjual']) . ' ' . e(strtolower($p['satuan'])); ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </article>

                        <article class="card card--soft stack">
                            <div class="row between">
                                <h3>Aktivitas terbaru</h3>
                                <a class="small" href="laporan.php">Lihat laporan →</a>
                            </div>
                            <?php if (!$aktivitas): ?>
                                <p class="muted small">Belum ada pergerakan stok.</p>
                            <?php endif; ?>
                            <ul class="stack">
                                <?php foreach ($aktivitas as $a): ?>
                                    <?php $jumlah = $a['jenis'] === 'keluar' ? -(int) $a['jumlah'] : (int) $a['jumlah']; ?>
                                    <li class="row between">
                                        <div>
                                            <h4><?php echo e($a['nama_produk']); ?></h4>
                                            <p class="muted small"><?php echo ($a['tanggal_mutasi'] === $hari_ini ? 'Hari ini' : date('j', strtotime($a['tanggal'])) . ' ' . $bulan[date('n', strtotime($a['tanggal'])) - 1]) . ' ' . $a['jam'] . ' · ' . e($a['no_transaksi'] . ' · ' . $a['nama']); ?></p>
                                        </div>
                                        <strong class="<?php echo $jumlah > 0 ? 'text-primary' : ''; ?>"><?php echo ($jumlah > 0 ? '+' : '') . $jumlah; ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </article>
                    </div>
                </div>

                <div class="stack aside">
                <article class="card card--soft stack">
                    <h3 class="row"><?php echo ikon('alert', 18); ?>Perlu perhatian kedaluwarsa (<?php echo count($pantau_expired); ?>)</h3>
                    <?php if (!$pantau_expired): ?>
                        <p class="muted small">Tidak ada batch yang mendekati kedaluwarsa.</p>
                    <?php endif; ?>
                    <ul class="stack">
                        <?php foreach ($tampil_expired as $b): ?>
                            <?php $exp = strtotime($b['tanggal_expired']); ?>
                            <li class="row between">
                                <div>
                                    <h4><?php echo e($b['nama_produk']); ?></h4>
                                    <p class="muted small"><?php echo e($b['kode_produk']); ?> · sisa <?php echo (int) $b['sisa_batch'] . ' ' . e(strtolower($b['satuan'])); ?> · <?php echo date('j', $exp) . ' ' . $bulan[date('n', $exp) - 1] . ' ' . date('Y', $exp); ?></p>
                                </div>
                                <?php if ((int) $b['sudah_expired'] === 1): ?>
                                    <span class="status status_out">Expired</span>
                                <?php else: ?>
                                    <span class="status status_low">Hampir Expired</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($pantau_expired) > count($tampil_expired)): ?>
                        <p class="muted small">+<?php echo count($pantau_expired) - count($tampil_expired); ?> batch lain.</p>
                    <?php endif; ?>
                    <a class="btn" href="barang_keluar.php"><?php echo ikon('keluar', 16); ?>Catat barang keluar</a>
                </article>

                <article class="card card--soft stack">
                    <h3 class="row"><?php echo ikon('alert', 18); ?>Perlu restok (<?php echo $total_restok; ?>)</h3>
                    <?php if (!$restok): ?>
                        <p class="muted small">Semua stok di atas batas minimum.</p>
                    <?php endif; ?>
                    <ul class="stack">
                        <?php foreach ($restok as $p): ?>
                            <?php [$status, $kelas] = status_stok($p['stok'], $p['stok_minimum']); ?>
                            <li class="row between">
                                <div>
                                    <h4><?php echo e($p['nama_produk']); ?></h4>
                                    <p class="muted small"><?php echo e($p['kode_produk']); ?> · stok <?php echo (int) $p['stok'] . '/' . (int) $p['stok_minimum'] . ' ' . e(strtolower($p['satuan'])); ?></p>
                                </div>
                                <span class="status <?php echo $kelas; ?>"><?php echo $status; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($total_restok > count($restok)): ?>
                        <a class="small" href="produk.php">Lihat semua produk →</a>
                    <?php endif; ?>
                </article>
            </div>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
