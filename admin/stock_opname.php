<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/mutasi.php';
require_once __DIR__ . '/../includes/query.php';

wajib_peran('pemilik');
$page_title = 'Stock Opname';

$galat = '';
$tanggal = date('Y-m-d');
$fisikPost = [];
$ketPost = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    $tanggalPost = $_POST['tanggal'] ?? '';
    $tanggal = is_string($tanggalPost) ? trim($tanggalPost) : '';
    $fisikPost = is_array($_POST['stok_fisik'] ?? null) ? $_POST['stok_fisik'] : [];
    $ketPost = is_array($_POST['keterangan'] ?? null) ? $_POST['keterangan'] : [];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $galat = 'Tanggal tidak valid.';
    } else {
        $baris = [];
        foreach ($fisikPost as $id => $nilai) {
            if (!is_string($nilai) || trim($nilai) === '') {
                continue;
            }
            $ket = $ketPost[$id] ?? '';
            $baris[] = [
                'id_produk' => (int) $id,
                'stok_fisik' => trim($nilai),
                'keterangan' => is_string($ket) ? $ket : '',
            ];
        }

        if (!$baris) {
            $galat = 'Isi minimal satu stok fisik.';
        } else {
            try {
                $hasil = catat_opname([
                    'tanggal' => $tanggal,
                    'id_user' => (int) $_SESSION['user_id'],
                ], $baris);

                if ($hasil['nomor'] === null) {
                    $_SESSION['flash'] = 'Tidak ada selisih. Stok tidak berubah.';
                } else {
                    $tanda = $hasil['selisih'] > 0 ? '+' : '';
                    $_SESSION['flash'] = "Stock opname {$hasil['nomor']} tersimpan: {$hasil['produk']} produk disesuaikan, total selisih {$tanda}{$hasil['selisih']}.";
                }
                $_SESSION['flash_ok'] = true;
                header('Location: stock_opname.php');
                exit;
            } catch (RuntimeException $e) {
                $galat = $e->getMessage();
            }
        }
    }
}

$barang = ambil_produk();
$kategori = ambil_kategori();
$riwayat = riwayat_opname();

// Nilai isian dipertahankan saat validasi gagal; status dihitung dari stok
// sistem saat ini agar tampilan awal tetap benar tanpa JavaScript.
$ringkas = ['sesuai' => 0, 'selisih' => 0, 'belum' => 0, 'terverifikasi' => 0];
$tampilan = [];
foreach ($barang as $p) {
    $id = (int) $p['id_produk'];
    $nilai = isset($fisikPost[$id]) && is_string($fisikPost[$id]) ? trim($fisikPost[$id]) : '';
    $ket = isset($ketPost[$id]) && is_string($ketPost[$id]) ? trim($ketPost[$id]) : '';

    $fisik = null;
    if ($nilai !== '' && preg_match('/^\d+$/', $nilai) && strlen($nilai) <= 10) {
        $fisik = (int) $nilai;
    }
    $selisih = $fisik === null ? null : $fisik - (int) $p['stok'];

    if ($fisik === null) {
        $ringkas['belum']++;
    } else {
        $ringkas['terverifikasi']++;
        if ($selisih === 0) {
            $ringkas['sesuai']++;
        } else {
            $ringkas['selisih']++;
        }
    }

    $tampilan[$id] = [
        'nilai' => $nilai,
        'keterangan' => $ket,
        'selisih' => $selisih,
    ];
}

include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <p class="muted small">Produk › Penyesuaian stok</p>
                    <h1>Stock Opname</h1>
                </div>
                <div class="row">
                    <p class="muted small"><?php echo count($barang); ?> produk · <?php echo count($kategori); ?> kategori</p>
                    <label class="input"><?php echo ikon('search'); ?><input type="search" placeholder="Cari nama atau kode produk..." aria-label="Cari produk" data-opname-cari></label>
                </div>
            </header>

            <?php if ($galat !== ''): ?>
                <p class="alert" role="alert"><?php echo e($galat); ?></p>
            <?php endif; ?>

            <form class="stack" action="stock_opname.php" method="post" data-opname>
                <?php echo csrf_field(); ?>

                <section class="card card--soft stack">
                    <div class="cols">
                        <label>Tanggal opname
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo e($tanggal); ?>" required></span>
                        </label>
                        <label>Target kategori
                            <span class="input"><?php echo ikon('tag'); ?>
                                <select data-opname-kategori>
                                    <option value="">Semua kategori</option>
                                    <?php foreach ($kategori as $k): ?>
                                        <option value="<?php echo e($k['nama_kategori']); ?>"><?php echo e($k['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </label>
                        <label>Petugas pemeriksa
                            <span class="input"><?php echo ikon('user'); ?><input type="text" value="<?php echo e($nama); ?>" readonly><span class="row small"><?php echo ikon('lock', 14); ?>otomatis</span></span>
                        </label>
                    </div>

                    <div class="grid grid--3">
                        <article class="tile row status_available">
                            <span class="icon center text-success"><?php echo ikon('check', 18); ?></span>
                            <div>
                                <p class="small">Sesuai</p>
                                <p class="price"><span data-opname-sesuai><?php echo $ringkas['sesuai']; ?></span> <span class="small">produk</span></p>
                            </div>
                        </article>
                        <article class="tile row status_low">
                            <span class="icon center text-warning"><?php echo ikon('alert', 18); ?></span>
                            <div>
                                <p class="small">Ada selisih</p>
                                <p class="price"><span data-opname-selisih><?php echo $ringkas['selisih']; ?></span> <span class="small">produk</span></p>
                            </div>
                        </article>
                        <article class="tile row status_belum">
                            <span class="icon center "><?php echo ikon('clock', 18); ?></span>
                            <div>
                                <p class="small">Belum dihitung</p>
                                <p class="price"><span data-opname-belum><?php echo $ringkas['belum']; ?></span> <span class="small">produk</span></p>
                            </div>
                        </article>
                    </div>

                    <p class="muted small">Filter kategori dan pencarian hanya menyaring tampilan; semua isian stok fisik yang tidak kosong tetap disimpan, termasuk di halaman lain.</p>

                    <div class="scroll" data-paginasi="10">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Kategori</th>
                                    <th>Stok sistem</th>
                                    <th>Stok fisik</th>
                                    <th>Selisih</th>
                                    <th>Status</th>
                                    <th>Catatan selisih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr data-baris-kosong<?php echo $barang ? ' hidden' : ''; ?>>
                                    <td colspan="7" class="muted text-center"><?php echo $barang ? 'Tidak ada produk yang cocok dengan pencarian atau kategori.' : 'Belum ada produk. Tambahkan produk dulu di menu Produk.'; ?></td>
                                </tr>
                                <?php foreach ($barang as $p): ?>
                                    <?php
                                    $id = (int) $p['id_produk'];
                                    $t = $tampilan[$id];
                                    $selisih = $t['selisih'];
                                    if ($selisih === null) {
                                        [$label, $badge] = ['Belum', 'status_belum'];
                                        $teksSelisih = '—';
                                    } elseif ($selisih === 0) {
                                        [$label, $badge] = ['Sesuai', 'status_available'];
                                        $teksSelisih = '0';
                                    } else {
                                        [$label, $badge] = ['Selisih', 'status_low'];
                                        $teksSelisih = ($selisih > 0 ? '+' : '') . $selisih;
                                    }
                                    ?>
                                    <tr data-opname-baris data-stok="<?php echo (int) $p['stok']; ?>" data-kategori="<?php echo e($p['nama_kategori']); ?>">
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
                                        <td><strong><?php echo (int) $p['stok']; ?></strong> <?php echo e($p['satuan']); ?></td>
                                        <td>
                                            <div class="row stepper">
                                                <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                                <input type="number" name="stok_fisik[<?php echo $id; ?>]" min="0" step="1" value="<?php echo e($t['nilai']); ?>" data-opname-fisik aria-label="Stok fisik <?php echo e($p['nama_produk']); ?>">
                                                <button class="btn btn--icon btn--primary" type="button" data-step="+" aria-label="Tambah">+</button>
                                            </div>
                                        </td>
                                        <td><strong class="<?php echo $selisih === null ? 'muted' : ($selisih === 0 ? '' : ($selisih > 0 ? 'text-primary' : 'text-danger')); ?>" data-opname-selisih><?php echo e($teksSelisih); ?></strong></td>
                                        <td><span class="status <?php echo $badge; ?>" data-opname-status><?php echo $label; ?></span></td>
                                        <td>
                                            <span class="input"><input type="text" name="keterangan[<?php echo $id; ?>]" maxlength="255" value="<?php echo e($t['keterangan']); ?>" placeholder="Wajib jika selisih" data-opname-ket aria-label="Catatan <?php echo e($p['nama_produk']); ?>"<?php echo $selisih !== null && $selisih !== 0 ? ' required' : ''; ?>></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?><span data-opname-progress><?php echo $ringkas['terverifikasi']; ?> / <?php echo count($barang); ?> terverifikasi</span> · Catatan wajib diisi bila ada selisih.</p>
                        <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan Penyesuaian</button>
                    </footer>
                </section>
            </form>

            <section class="card card--soft stack">
                <div class="row between">
                    <div>
                        <h3>Riwayat Opname</h3>
                        <p class="muted small">Penyesuaian stok terakhir, dikelompokkan per nomor SO.</p>
                    </div>
                    <span class="muted small">10 terakhir</span>
                </div>

                <div class="scroll">
                    <table class="table">
                        <thead>
                            <tr><th>No. transaksi</th><th>Tanggal</th><th>Petugas</th><th>Item disesuaikan</th><th>Total selisih</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$riwayat): ?>
                                <tr data-baris-kosong>
                                    <td colspan="5" class="muted text-center">Belum ada penyesuaian stock opname.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($riwayat as $r): ?>
                                <?php $total = (int) $r['total_selisih']; ?>
                                <tr>
                                    <td><strong><?php echo e($r['no_transaksi']); ?></strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($r['tanggal'])); ?></td>
                                    <td><?php echo e($r['nama']); ?></td>
                                    <td><?php echo (int) $r['jml_item']; ?> produk</td>
                                    <td class="<?php echo $total > 0 ? 'text-primary' : ($total < 0 ? 'text-danger' : ''); ?>"><strong><?php echo $total > 0 ? '+' : ''; ?><?php echo $total; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
