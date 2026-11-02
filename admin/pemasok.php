<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/pemasok.php';

// ---------- PROSES FORM (tambah / ubah / hapus) ----------
$form = ['nama_pemasok' => '', 'nama_kontak' => '', 'no_telp' => '', 'alamat' => ''];
$id_form = null; // id yang sedang diubah bila form gagal disimpan

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    if (isset($_POST['hapus'])) {
        $hasil = hapus_pemasok((int) $_POST['hapus']);
        $_SESSION['flash'] = $hasil['pesan'];
        $_SESSION['flash_ok'] = $hasil['ok'];
        header('Location: pemasok.php');
        exit;
    }

    $id_form = (int) ($_POST['id_pemasok'] ?? 0) ?: null;
    $hasil = simpan_pemasok($id_form, $_POST);

    if ($hasil['ok']) {
        $_SESSION['flash'] = $hasil['pesan'];
        $_SESSION['flash_ok'] = true;
        header('Location: pemasok.php?id=' . (int) $hasil['id']);
        exit;
    }

    // Gagal: tampilkan lagi form dengan isian tadi supaya tidak mengetik ulang.
    $_SESSION['flash'] = $hasil['pesan'];
    $_SESSION['flash_ok'] = false;
    foreach ($form as $kolom => $_) {
        $form[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
    }
}

$kata = get_teks('q');
$daftar = ambil_daftar_pemasok($kata);
$total_pemasok = count($daftar);

$metode_post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
// Sampai di sini lewat POST berarti simpan gagal: form dibuka lagi dengan isian tadi.
$id_ubah = $metode_post ? $id_form : ((int) ($_GET['edit'] ?? 0) ?: null);
$pilih = null;

if ($id_ubah !== null && !$metode_post) {
    $sedang_diubah = ambil_pemasok_id($id_ubah);
    if ($sedang_diubah) {
        $form = [
            'nama_pemasok' => (string) $sedang_diubah['nama_pemasok'],
            'nama_kontak' => (string) ($sedang_diubah['nama_kontak'] ?? ''),
            'no_telp' => (string) ($sedang_diubah['no_telp'] ?? ''),
            'alamat' => (string) ($sedang_diubah['alamat'] ?? ''),
        ];
    } else {
        $id_ubah = null; // id tidak ada: perlakukan sebagai form tambah
    }
}

$mode_form = $metode_post || isset($_GET['tambah']) || $id_ubah !== null;

if (!$mode_form && (int) ($_GET['id'] ?? 0) > 0) {
    $pilih = ambil_pemasok_id((int) $_GET['id']);
}

if ($pilih) {
    $pasokan = pasokan_bulan_ini((int) $pilih['id_pemasok']);
    $riwayat = riwayat_pasokan((int) $pilih['id_pemasok']);
    $punya_riwayat = pemasok_punya_riwayat((int) $pilih['id_pemasok']);
}

$page_title = 'Pemasok';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <h1>Pemasok</h1>
                    <p class="muted small">Data pemasok dan riwayat barang masuk dari tiap pemasok.</p>
                </div>
                <a class="btn btn--primary" href="pemasok.php?tambah=1#nama_pemasok"><?php echo ikon('plus'); ?>Tambah Pemasok</a>
            </header>

            <div class="split fill">
                <section class="card card--soft stack">
                    <div class="row between">
                        <div>
                            <h3>Daftar Pemasok</h3>
                            <p class="muted small" data-jumlah-hasil><?php echo $total_pemasok; ?> hasil</p>
                        </div>
                        <form class="row" action="pemasok.php" method="get">
                            <label class="input">
                                <?php echo ikon('search'); ?>
                                <input type="search" id="search-input" name="q" value="<?php echo e($kata); ?>" placeholder="Cari pemasok atau kontak..." aria-label="Cari pemasok">
                            </label>
                            <button class="btn btn--primary" type="submit">Cari</button>
                        </form>
                    </div>

                    <div class="grid grid--2" data-grid-cari>
                        <?php foreach ($daftar as $p): ?>
                            <article class="card card--soft stack">
                                <a class="stack" href="<?php echo e(url_query(['id' => $p['id_pemasok'], 'edit' => null, 'tambah' => null])); ?>">
                                    <div class="row">
                                        <span class="icon icon--soft center"><?php echo ikon('truck'); ?></span>
                                        <div>
                                            <h4><?php echo e($p['nama_pemasok']); ?></h4>
                                            <p class="muted small"><?php echo e($p['nama_kontak'] ?? 'Kontak belum diisi'); ?><?php echo $p['no_telp'] ? ' · ' . e($p['no_telp']) : ''; ?></p>
                                        </div>
                                    </div>
                                    <p class="small"><?php echo $p['kategori_pasokan'] ? e($p['kategori_pasokan']) : '<span class="muted">Belum pernah memasok</span>'; ?></p>
                                    <div class="row between">
                                        <span class="muted small">Kirim terakhir: <?php echo $p['terakhir_kirim'] ? e(date('d-m-Y', strtotime($p['terakhir_kirim']))) : '-'; ?></span>
                                        <strong class="text-primary small"><?php echo (int) $p['transaksi_bulan_ini']; ?> transaksi bulan ini</strong>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="muted text-center" data-kosong-cari<?php echo $daftar ? ' hidden' : ''; ?>>
                        <?php echo $kata !== '' ? 'Tidak ada pemasok yang cocok.' : 'Belum ada pemasok. Klik "Tambah Pemasok" untuk mulai.'; ?>
                    </p>
                </section>

                <?php if ($mode_form): ?>
                    <form class="card card--soft stack aside" action="pemasok.php" method="post">
                        <?php echo csrf_field(); ?>
                        <?php if ($id_ubah): ?><input type="hidden" name="id_pemasok" value="<?php echo (int) $id_ubah; ?>"><?php endif; ?>
                        <div class="row between">
                            <h3><?php echo $id_ubah ? 'Ubah Pemasok' : 'Tambah Pemasok'; ?></h3>
                            <a class="btn btn--icon" href="<?php echo $id_ubah ? 'pemasok.php?id=' . (int) $id_ubah : 'pemasok.php'; ?>" aria-label="Tutup"><?php echo ikon('x'); ?></a>
                        </div>
                        <label class="stack">Nama pemasok
                            <span class="input"><input type="text" id="nama_pemasok" name="nama_pemasok" maxlength="255" value="<?php echo e($form['nama_pemasok']); ?>" required></span>
                        </label>
                        <label class="stack">
                            <span>Nama kontak <span class="muted">(opsional)</span></span>
                            <span class="input"><input type="text" name="nama_kontak" maxlength="255" value="<?php echo e($form['nama_kontak']); ?>"></span>
                        </label>
                        <label class="stack">
                            <span>No. telepon <span class="muted">(opsional)</span></span>
                            <span class="input"><input type="text" name="no_telp" maxlength="30" inputmode="tel" value="<?php echo e($form['no_telp']); ?>"></span>
                        </label>
                        <label class="stack">
                            <span>Alamat <span class="muted">(opsional)</span></span>
                            <span class="input input--area"><textarea name="alamat" rows="3" maxlength="255"><?php echo e($form['alamat']); ?></textarea></span>
                        </label>
                        <div class="row push">
                            <a class="btn" href="<?php echo $id_ubah ? 'pemasok.php?id=' . (int) $id_ubah : 'pemasok.php'; ?>">Batal</a>
                            <button class="btn btn--primary fill" type="submit"><?php echo ikon('check'); ?><?php echo $id_ubah ? 'Simpan Perubahan' : 'Simpan Pemasok'; ?></button>
                        </div>
                    </form>

                <?php elseif ($pilih): ?>
                    <aside class="card card--soft stack aside">
                        <div class="row between">
                            <h3><?php echo e($pilih['nama_pemasok']); ?></h3>
                            <a class="btn btn--icon" href="pemasok.php" aria-label="Tutup"><?php echo ikon('x'); ?></a>
                        </div>

                        <div class="stack">
                            <p class="row small"><?php echo ikon('user', 16); ?><?php echo e($pilih['nama_kontak'] ?? '-'); ?></p>
                            <p class="row small"><?php echo ikon('clock', 16); ?><?php echo e($pilih['no_telp'] ?? '-'); ?></p>
                            <p class="row small"><?php echo ikon('map-pin', 16); ?><?php echo e($pilih['alamat'] ?? '-'); ?></p>
                        </div>

                        <h4>Pasokan bulan ini</h4>
                        <?php if (!$pasokan): ?>
                            <p class="muted small">Belum ada barang masuk dari pemasok ini bulan ini.</p>
                        <?php endif; ?>
                        <?php foreach ($pasokan as $s): ?>
                            <div class="tile row">
                                <div>
                                    <h4><?php echo e($s['nama_produk']); ?></h4>
                                </div>
                                <strong class="text-primary small push-left">+<?php echo (int) $s['total']; ?> <?php echo e($s['satuan']); ?></strong>
                            </div>
                        <?php endforeach; ?>

                        <h4>Riwayat pasokan</h4>
                        <?php if (!$riwayat): ?>
                            <p class="muted small">Belum ada riwayat pasokan.</p>
                        <?php endif; ?>
                        <?php foreach ($riwayat as $r): ?>
                            <div class="tile row">
                                <span class="icon icon--dark center"><?php echo ikon('truck', 16); ?></span>
                                <div>
                                    <h4><?php echo e($r['no_transaksi']); ?></h4>
                                    <p class="muted small"><?php echo e(date('d-m-Y', strtotime($r['tanggal']))); ?> · <?php echo (int) $r['ragam_produk']; ?> produk</p>
                                </div>
                                <strong class="text-primary small push-left">+<?php echo (int) $r['total_unit']; ?> unit</strong>
                            </div>
                        <?php endforeach; ?>

                        <div class="row push">
                            <a class="btn btn--primary fill" href="barang_masuk.php?pemasok=<?php echo (int) $pilih['id_pemasok']; ?>"><?php echo ikon('masuk'); ?>Catat Masuk</a>
                            <a class="btn btn--icon" href="pemasok.php?edit=<?php echo (int) $pilih['id_pemasok']; ?>#nama_pemasok" aria-label="Ubah <?php echo e($pilih['nama_pemasok']); ?>"><?php echo ikon('pencil'); ?></a>
                            <?php if (!$punya_riwayat): ?>
                                <form class="form-hapus" method="post" action="pemasok.php" data-nama="<?php echo e($pilih['nama_pemasok']); ?>">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="hapus" value="<?php echo (int) $pilih['id_pemasok']; ?>">
                                    <button class="btn btn--icon" type="submit" aria-label="Hapus <?php echo e($pilih['nama_pemasok']); ?>"><?php echo ikon('trash'); ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($punya_riwayat): ?>
                            <p class="row muted small"><?php echo ikon('alert', 16); ?>Pemasok yang punya riwayat barang masuk tidak bisa dihapus.</p>
                        <?php endif; ?>
                    </aside>

                <?php else: ?>
                    <aside class="card card--soft stack aside">
                        <h3>Detail Pemasok</h3>
                        <p class="muted small">Klik salah satu pemasok untuk melihat kontak, pasokan bulan ini, dan riwayat barang masuknya.</p>
                    </aside>
                <?php endif; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
