<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');
$page_title = 'Laporan';

$bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tanggal = fn($d) => date('j', strtotime($d)) . ' ' . $bulan[date('n', strtotime($d)) - 1] . ' ' . date('Y', strtotime($d));

$hari_ini = date('Y-m-d');
$pilihan_periode = [
    'hari' => ['Hari ini', $hari_ini, $hari_ini],
    '7hari' => ['7 hari terakhir', date('Y-m-d', strtotime('-6 days')), $hari_ini],
    'bulan' => ['Bulan ini', date('Y-m-01'), $hari_ini],
    'lalu' => ['Bulan lalu', date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
];
$tgl_valid = fn($d) => ($t = DateTime::createFromFormat('!Y-m-d', $d)) && $t->format('Y-m-d') === $d ? $d : null;
$kustom = [$tgl_valid(get_teks('dari')) ?? date('Y-m-01'), $tgl_valid(get_teks('sampai')) ?? $hari_ini];
sort($kustom);
$pilihan_periode['kustom'] = ['Pilih tanggal', ...$kustom];
$rentang = function ($awal, $akhir) use ($bulan) {
    $bln = fn($d) => $bulan[date('n', strtotime($d)) - 1];
    if ($awal === $akhir) return date('j', strtotime($akhir)) . ' ' . $bln($akhir);
    $kiri = date('j', strtotime($awal)) . ($bln($awal) === $bln($akhir) ? '' : ' ' . $bln($awal));
    return $kiri . '–' . date('j', strtotime($akhir)) . ' ' . $bln($akhir);
};
$pilihan_jenis = ['' => 'Semua', 'masuk' => 'Barang masuk', 'keluar' => 'Barang keluar', 'opname' => 'Penyesuaian'];

$periode = isset($pilihan_periode[get_teks('periode')]) ? get_teks('periode') : 'bulan';
[, $dari, $sampai] = $pilihan_periode[$periode];
$jenis = isset($pilihan_jenis[get_teks('jenis')]) ? get_teks('jenis') : '';
$id_kategori = (int) get_teks('kategori');
$id_pencatat = (int) get_teks('pencatat');
$saring = ['jenis' => $jenis, 'id_kategori' => $id_kategori, 'id_pencatat' => $id_pencatat];

$label_jenis = [
    'masuk' => ['Masuk', 'masuk', ''],
    'keluar' => ['Keluar', 'keluar', 'badge--abu'],
    'opname' => ['Penyesuaian', 'clipboard-check', 'badge--kuning'],
];

// Batas unduhan lebih longgar dari tampilan; halaman dibatasi + pagination JS.
if (get_teks('unduh') === 'csv') {
    $semua = ambil_riwayat_mutasi($dari, $sampai, $saring, 100000);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-mutasi-' . $dari . '-sd-' . $sampai . '.csv"');
    header('Cache-Control: no-store');
    $keluar = fopen('php://output', 'w');
    fwrite($keluar, "\xEF\xBB\xBF");
    fputcsv($keluar, ['Tanggal', 'Jam', 'No. Transaksi', 'Kode Produk', 'Nama Produk', 'Kategori', 'Jenis', 'Jumlah', 'Satuan', 'Stok Sebelum', 'Stok Setelah', 'Pencatat', 'Keterangan'], escape: '');
    foreach ($semua as $r) {
        fputcsv($keluar, [
            $r['tanggal_mutasi'], $r['jam'], $r['no_transaksi'], $r['kode_produk'], $r['nama_produk'],
            $r['nama_kategori'], $label_jenis[$r['jenis']][0] ?? $r['jenis'], (int) $r['jumlah'], $r['satuan'],
            (int) $r['stok_sebelum'], (int) $r['stok_setelah'], $r['nama'],
            trim(($r['keterangan'] ?? '') . (isset($r['alasan']) && !in_array($r['alasan'], ['stock opname', null], true) ? ' (' . $r['alasan'] . ')' : '')),
        ], escape: '');
    }
    fclose($keluar);
    exit;
}

$kategori = ambil_kategori();
$petugas = ambil_pengguna();
$rekap = ambil_rekap_mutasi($dari, $sampai, $saring);
$riwayat = ambil_riwayat_mutasi($dari, $sampai, $saring, 100);
// Opsi aktif yang tidak ada di daftar master tetap ditampilkan supaya filter
// tidak ter-reset diam-diam setelah submit.
$ada_kategori = in_array($id_kategori, array_column($kategori, 'id_kategori'), true);
$ada_pencatat = in_array($id_pencatat, array_column($petugas, 'id_user'), true);
$angka = fn($n) => number_format((int) $n, 0, ',', '.');
$catatan_stok = $jenis !== '' || $id_pencatat > 0 ? ' · semua jenis & pencatat' : '';

include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <h1>Laporan Persediaan</h1>
                <div class="row">
                    <button class="btn" type="button" data-cetak>Cetak</button>
                    <a class="btn btn--dark" href="<?php echo e(url_query(['unduh' => 'csv'])); ?>"><?php echo ikon('download'); ?>Unduh Laporan</a>
                </div>
            </header>

            <form class="cols" action="laporan.php" method="get" data-kirim-otomatis>
                <div class="stack">
                    <label>Periode
                        <span class="input"><?php echo ikon('calendar'); ?>
                            <select name="periode">
                                <?php foreach ($pilihan_periode as $kunci => [$label, $awal, $akhir]): ?>
                                    <option value="<?php echo $kunci; ?>"<?php echo $kunci === $periode ? ' selected' : ''; ?>><?php echo $label . ' (' . $rentang($awal, $akhir) . ')'; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>
                    <?php if ($periode === 'kustom'): ?>
                        <span class="input input--rentang">
                            <input type="date" name="dari" value="<?php echo $dari; ?>" max="<?php echo $hari_ini; ?>" aria-label="Dari tanggal" required>
                            <span>–</span>
                            <input type="date" name="sampai" value="<?php echo $sampai; ?>" max="<?php echo $hari_ini; ?>" aria-label="Sampai tanggal" required>
                            <button class="btn btn--icon btn--primary" type="submit" aria-label="Terapkan rentang tanggal"><?php echo ikon('check', 16); ?></button>
                        </span>
                    <?php endif; ?>
                </div>
                <label>Jenis pergerakan
                    <span class="input">
                        <select name="jenis">
                            <?php foreach ($pilihan_jenis as $kunci => $label): ?>
                                <option value="<?php echo $kunci; ?>"<?php echo $kunci === $jenis ? ' selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </label>
                <label>Kategori
                    <span class="input">
                        <select name="kategori">
                            <option value="">Semua kategori</option>
                            <?php if ($id_kategori > 0 && !$ada_kategori): ?>
                                <option value="<?php echo $id_kategori; ?>" selected>Kategori tidak dikenal (#<?php echo $id_kategori; ?>)</option>
                            <?php endif; ?>
                            <?php foreach ($kategori as $k): ?>
                                <option value="<?php echo (int) $k['id_kategori']; ?>"<?php echo (int) $k['id_kategori'] === $id_kategori ? ' selected' : ''; ?>><?php echo e($k['nama_kategori']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </label>
                <label>Pencatat
                    <span class="input"><?php echo ikon('user'); ?>
                        <select name="pencatat">
                            <option value="">Semua petugas</option>
                            <?php if ($id_pencatat > 0 && !$ada_pencatat): ?>
                                <option value="<?php echo $id_pencatat; ?>" selected>Petugas tidak dikenal (#<?php echo $id_pencatat; ?>)</option>
                            <?php endif; ?>
                            <?php foreach ($petugas as $u): ?>
                                <option value="<?php echo (int) $u['id_user']; ?>"<?php echo (int) $u['id_user'] === $id_pencatat ? ' selected' : ''; ?>><?php echo e($u['nama']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </label>
                <noscript><button class="btn btn--primary" type="submit">Terapkan</button></noscript>
            </form>

            <section class="grid">
                <article class="card card--soft card--ringkas stack">
                    <p class="muted">Stok awal</p>
                    <p class="display"><?php echo $angka($rekap['stok_awal']); ?></p>
                    <p class="muted small">unit per <?php echo $tanggal($dari) . $catatan_stok; ?></p>
                </article>
                <article class="card card--gradient card--ringkas stack">
                    <p>Barang masuk</p>
                    <p class="display">+<?php echo $angka($rekap['total_masuk']); ?></p>
                    <p class="small">dari <?php echo $angka($rekap['total_nota']); ?> transaksi · <?php echo rupiah($rekap['nilai_nominal_masuk']); ?></p>
                </article>
                <article class="card card--dark card--ringkas stack">
                    <p>Barang keluar</p>
                    <p class="display">−<?php echo $angka($rekap['total_keluar']); ?></p>
                    <div class="row">
                        <?php foreach (['terjual' => 'Terjual', 'rusak' => 'Rusak', 'kedaluwarsa' => 'Kedaluwarsa'] as $kunci => $label): ?>
                            <span class="chip chip--glass small"><?php echo $label; ?> <strong><?php echo $angka($rekap[$kunci]); ?></strong></span>
                        <?php endforeach; ?>
                        <?php if ($rekap['total_penyesuaian']): ?>
                            <span class="chip chip--glass small">Opname <strong><?php echo ($rekap['total_penyesuaian'] > 0 ? '+' : '') . $angka($rekap['total_penyesuaian']); ?></strong></span>
                        <?php endif; ?>
                    </div>
                    <p class="small"><?php echo rupiah($rekap['nilai_nominal_keluar']); ?> nilai jual</p>
                </article>
                <article class="card card--soft card--ringkas stack">
                    <p class="muted">Stok akhir</p>
                    <p class="display"><?php echo $angka($rekap['stok_akhir']); ?></p>
                    <p class="muted small">unit per <?php echo $tanggal($sampai) . $catatan_stok; ?><?php echo $rekap['stok_produk_baru'] ? ' · +' . $angka($rekap['stok_produk_baru']) . ' stok awal produk baru' : ''; ?></p>
                </article>
            </section>

            <section class="card card--soft stack fill">
                <div class="row between">
                    <h3>Riwayat Pergerakan Stok</h3>
                    <p class="muted small"><?php echo count($riwayat) < $rekap['total_transaksi'] ? $angka(count($riwayat)) . ' terbaru dari ' . $angka($rekap['total_transaksi']) . ' catatan · unduh untuk semua' : $angka(count($riwayat)) . ' catatan'; ?></p>
                </div>

                <div class="scroll" data-paginasi="7">
                <table class="table">
                    <thead>
                        <tr><th>Waktu</th><th>No. Transaksi</th><th>Produk</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th><th>Pencatat</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$riwayat): ?>
                            <tr data-baris-kosong>
                                <td colspan="7" class="muted text-center">Tidak ada pergerakan stok pada filter ini. Coba ubah rentang tanggal, jenis pergerakan, kategori, atau pencatat.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($riwayat as $r): ?>
                            <?php [$label, $ikon, $warna] = $label_jenis[$r['jenis']] ?? [$r['jenis'], 'file-text', 'badge--abu']; ?>
                            <?php $jumlah = $r['jenis'] === 'keluar' ? -(int) $r['jumlah'] : (int) $r['jumlah']; ?>
                            <?php $ket = trim(($r['keterangan'] ?? '') . (in_array($r['alasan'], ['stock opname', null], true) ? '' : ($r['keterangan'] ? ' · ' : '') . ($r['alasan'] === 'terjual' ? 'Terjual' : ucfirst((string) $r['alasan'])))); ?>
                            <tr>
                                <td class="muted"><?php echo date('j', strtotime($r['tanggal'])) . ' ' . $bulan[date('n', strtotime($r['tanggal'])) - 1] . ' · ' . $r['jam']; ?></td>
                                <td><strong><?php echo e($r['no_transaksi']); ?></strong></td>
                                <td>
                                    <h4><?php echo e($r['nama_produk']); ?></h4>
                                    <p class="muted small"><?php echo e($r['kode_produk'] . ' · ' . $r['nama_kategori'] . ' · stok ' . (int) $r['stok_sebelum'] . '→' . (int) $r['stok_setelah']); ?></p>
                                </td>
                                <td><span class="badge <?php echo $warna; ?>"><?php echo ikon($ikon, 14) . $label; ?></span></td>
                                <td><?php echo e($ket); ?></td>
                                <td class="<?php echo $jumlah > 0 ? 'text-primary' : ''; ?>"><strong><?php echo ($jumlah > 0 ? '+' : '') . $jumlah . ' ' . e($r['satuan']); ?></strong></td>
                                <td><?php echo e($r['nama']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <footer class="row between push">
                    <p class="muted small" data-info-halaman="catatan"><?php echo $angka(count($riwayat)); ?> catatan</p>
                    <nav class="row" aria-label="Halaman" data-nav-halaman></nav>
                </footer>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
