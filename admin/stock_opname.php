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
    } elseif ($tanggal > date('Y-m-d')) {
        $galat = 'Tanggal transaksi tidak boleh melebihi hari ini.';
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
                $_SESSION['draft_selesai'] = 'opname';
                header('Location: stock_opname.php');
                exit;
            } catch (RuntimeException $e) {
                if ($e instanceof RuntimeException && !$e instanceof PDOException) {
                    $galat = $e->getMessage();
                } else {
                    error_log('Gagal menyimpan stock opname: ' . $e->getMessage());
                    $galat = 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.';
                }
            }
        }
    }
}

$q = get_teks('q');
$kategori_aktif = get_teks('kategori');
$halaman = halaman_produk($q, $kategori_aktif, 10, (int) get_teks('hal'));
$barang = $halaman['baris'];
$kategori = ambil_kategori();
// Produk yang masih menyimpan batch expired aktif, agar petugas ingat
// memisahkan barang kedaluwarsa saat hitung fisik.
$expired = [];
foreach (ambil_pantauan_expired() as $b) {
    if ((int) $b['sudah_expired'] === 1) {
        $expired[(int) $b['id_produk']] = ($expired[(int) $b['id_produk']] ?? 0) + (int) $b['sisa_batch'];
    }
}
$total_produk = jumlah_produk();
$riwayat = riwayat_opname(10, (int) get_teks('rhal'));
if (get_teks('potongan') !== '') {
    include __DIR__ . '/../includes/riwayat_opname.php';
    exit;
}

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
// Fallback tanpa JavaScript: sisa produk di halaman lain dianggap belum dihitung.
$ringkas['belum'] = max(0, $total_produk - $ringkas['terverifikasi']);

$draft_halaman = 'opname';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <p class="muted small">Produk › Penyesuaian stok</p>
                    <h1>Stock Opname</h1>
                </div>
                <div class="row">
                    <p class="muted small" data-ajax-refresh="jumlah-produk"><?php echo $halaman['total']; ?> produk · <?php echo count($kategori); ?> kategori</p>
                    <form class="row" id="filter-opname" action="stock_opname.php" method="get" data-cari-server>
                        <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" name="q" value="<?php echo e($q); ?>" placeholder="Cari nama atau kode produk..." aria-label="Cari produk"></label>
                        <input type="hidden" name="hal" value="1">
                    </form>
                </div>
            </header>

            <?php if ($galat !== ''): ?>
                <p class="alert" role="alert"><?php echo e($galat); ?></p>
            <?php endif; ?>

            <form class="stack" action="stock_opname.php" method="post" data-opname data-draft="opname" data-total-produk="<?php echo $total_produk; ?>">
                <?php echo csrf_field(); ?>

                <section class="card card--soft stack">
                    <div class="cols">
                        <label>Tanggal opname
                            <span class="input"><?php echo ikon('calendar'); ?><input type="date" name="tanggal" value="<?php echo e($tanggal); ?>" max="<?php echo e(date('Y-m-d')); ?>" required></span>
                        </label>
                        <label>Target kategori
                            <span class="input"><?php echo ikon('tag'); ?>
                                <select data-opname-kategori name="kategori" form="filter-opname">
                                    <option value="">Semua kategori</option>
                                    <?php foreach ($kategori as $k): ?>
                                        <option value="<?php echo e($k['nama_kategori']); ?>"<?php echo $kategori_aktif === $k['nama_kategori'] ? ' selected' : ''; ?>><?php echo e($k['nama_kategori']); ?></option>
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

                    <div class="stack" data-paginasi-ajax id="area-daftar">
                    <div class="scroll">
                        <table class="table table--kartu">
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
                                    <tr data-opname-baris data-stok="<?php echo (int) $p['stok']; ?>" data-kategori="<?php echo e($p['nama_kategori']); ?>" data-id-produk="<?php echo $id; ?>">
                                        <td>
                                            <div class="row">
                                                <span class="icon icon--soft center"><?php echo ikon('box'); ?></span>
                                                <div>
                                                    <h4><?php echo e($p['nama_produk']); ?></h4>
                                                    <p class="muted small"><?php echo e($p['kode_produk']); ?></p>
                                                    <?php if (isset($expired[$id])): ?>
                                                        <p class="small text-danger"><?php echo ikon('alert', 14); ?><?php echo (int) $expired[$id]; ?> unit expired</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Kategori"><?php echo e($p['nama_kategori']); ?></td>
                                        <td data-label="Stok sistem"><strong><?php echo (int) $p['stok']; ?></strong> <?php echo e($p['satuan']); ?></td>
                                        <td data-label="Stok fisik">
                                            <div class="row stepper">
                                                <button class="btn btn--icon" type="button" data-step="-" aria-label="Kurangi">–</button>
                                                <input type="number" name="stok_fisik[<?php echo $id; ?>]" min="0" step="1" value="<?php echo e($t['nilai']); ?>" data-opname-fisik aria-label="Stok fisik <?php echo e($p['nama_produk']); ?>">
                                                <button class="btn btn--icon btn--primary" type="button" data-step="+" aria-label="Tambah">+</button>
                                            </div>
                                        </td>
                                        <td data-label="Selisih"><strong class="<?php echo $selisih === null ? 'muted' : ($selisih === 0 ? '' : ($selisih > 0 ? 'text-primary' : 'text-danger')); ?>" data-opname-selisih><?php echo e($teksSelisih); ?></strong></td>
                                        <td data-label="Status"><span class="status <?php echo $badge; ?>" data-opname-status><?php echo $label; ?></span></td>
                                        <td data-label="Catatan selisih">
                                            <span class="input"><input type="text" name="keterangan[<?php echo $id; ?>]" maxlength="255" value="<?php echo e($t['keterangan']); ?>" placeholder="Wajib jika selisih" data-opname-ket aria-label="Catatan <?php echo e($p['nama_produk']); ?>"<?php echo $selisih !== null && $selisih !== 0 ? ' required' : ''; ?>></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="row between"><?php echo nav_halaman($halaman, 'produk'); ?></div>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?><span data-opname-progress><?php echo $ringkas['terverifikasi']; ?> / <?php echo $total_produk; ?> terverifikasi</span> · Catatan wajib diisi bila ada selisih.</p>
                        <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan Penyesuaian</button>
                    </footer>
                </section>
            </form>

            <dialog class="card modal" id="dialog-opname" aria-labelledby="dialog-opname-judul">
                <form class="stack" method="dialog">
                    <span class="modal__ikon modal__ikon--primary"><?php echo ikon('clipboard-check', 24); ?></span>
                    <h2 id="dialog-opname-judul">Simpan penyesuaian?</h2>
                    <p class="muted">Stok sistem akan diubah sesuai stok fisik.</p>
                    <div class="row">
                        <button class="btn" value="batal" autofocus>Batal</button>
                        <button class="btn btn--primary" value="simpan">Simpan Opname</button>
                    </div>
                </form>
            </dialog>

<?php include __DIR__ . '/../includes/riwayat_opname.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
