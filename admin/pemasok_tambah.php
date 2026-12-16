<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');
$page_title = 'Pemasok';

// ?id= membuka form dalam mode ubah, terisi data lama.
$lama = ambil_pemasok_id((int) get_teks('id'));
$id_lama = (int) ($lama['id_pemasok'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['id_pemasok'] ?? 0);
    try {
        $nama = trim((string) ($_POST['nama_pemasok'] ?? ''));
        $kontak = trim((string) ($_POST['nama_kontak'] ?? ''));
        $telp = trim((string) ($_POST['no_telp'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));

        if ($nama === '') {
            throw new RuntimeException('Nama pemasok wajib diisi.');
        }
        if ($telp !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $telp)) {
            throw new RuntimeException('Nomor telepon tidak valid.');
        }

        // Cek + tulis dalam satu transaksi dengan advisory lock: dua permintaan
        // bersamaan diproses berurutan sehingga yang kedua melihat baris pertama
        // dan ditolak validasi (bukan baris kembar/error 500).
        $pdo->beginTransaction();
        $pdo->query("SELECT pg_advisory_xact_lock(hashtext('pemasok_identik'))")->fetchColumn();

        [$identik, $nama_sama] = pemasok_duplikat($nama, $kontak ?: null, $telp ?: null, $alamat ?: null, $id);
        if ($identik) {
            throw new RuntimeException('Pemasok dengan data yang sama sudah ada.');
        }

        $diubah = $id > 0;
        if ($diubah) {
            if (!ubah_pemasok($id, $nama, $kontak ?: null, $telp ?: null, $alamat ?: null)) {
                throw new RuntimeException('Pemasok tidak ditemukan.');
            }
        } else {
            $id = tambah_pemasok($nama, $kontak ?: null, $telp ?: null, $alamat ?: null);
        }
        $pdo->commit();

        $_SESSION['flash'] = 'Pemasok ' . $nama . ($diubah ? ' diperbarui.' : ' tersimpan.')
            . ($nama_sama ? ' Catatan: nama pemasok serupa sudah terdaftar.' : '');
        $_SESSION['flash_ok'] = true;
        header('Location: pemasok.php?id=' . $id);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && $e->getCode() === '23505') {
            // Kunci unik database menangkap sisa balapan yang lolos cek.
            $_SESSION['flash'] = 'Pemasok dengan data yang sama sudah ada.';
        } elseif ($e instanceof RuntimeException && !$e instanceof PDOException) {
            $_SESSION['flash'] = $e->getMessage();
        } else {
            error_log('Gagal menyimpan pemasok: ' . $e->getMessage());
            $_SESSION['flash'] = 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.';
        }
        $_SESSION['draf_pemasok'] = array_intersect_key($_POST, array_flip(['nama_pemasok', 'nama_kontak', 'no_telp', 'alamat']));
        // Kembali ke mode ubah walau ?id= tidak ada di URL (POST dari form ubah).
        $id_kembali = $id_lama ?: (int) ($_POST['id_pemasok'] ?? 0);
        header('Location: pemasok_tambah.php' . ($id_kembali ? '?id=' . $id_kembali : ''));
        exit;
    }
}
$isi = array_merge($lama ?: [], $_SESSION['draf_pemasok'] ?? []);
unset($_SESSION['draf_pemasok']);
$judul = $lama ?'Ubah Pemasok' : 'Tambah Pemasok';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <p class="muted small"><a href="pemasok.php">Pemasok</a> › <?php echo $judul; ?></p>
                    <h1><?php echo $judul; ?></h1>
                </div>
                <a class="btn btn--icon" href="pemasok.php" aria-label="Tutup"><?php echo ikon('x'); ?></a>
            </header>

            <form class="card card--soft stack fill" action="" method="post">
                <?php echo csrf_field(); ?>
                <?php if ($lama): ?><input type="hidden" name="id_pemasok" value="<?php echo (int) $lama['id_pemasok']; ?>"><?php endif; ?>

                <div>
                    <h3>Informasi pemasok</h3>
                    <p class="muted small">Pemasok dipilih saat mencatat barang masuk.</p>
                </div>

                <div class="cols cols--2">
                    <label>Nama pemasok
                        <span class="input"><?php echo ikon('truck'); ?><input type="text" name="nama_pemasok" value="<?php echo e($isi['nama_pemasok'] ?? ''); ?>" placeholder="Contoh: CV Sumber Rejeki" maxlength="255" required></span>
                    </label>
                    <label>Nama kontak
                        <span class="input"><?php echo ikon('user'); ?><input type="text" name="nama_kontak" value="<?php echo e($isi['nama_kontak'] ?? ''); ?>" placeholder="Contoh: Pak Hendra" maxlength="255"></span>
                    </label>
                    <label>No. telepon
                        <span class="input"><?php echo ikon('phone'); ?><input type="tel" name="no_telp" value="<?php echo e($isi['no_telp'] ?? ''); ?>" placeholder="Contoh: 0812-3456-7890" maxlength="30"></span>
                    </label>
                    <label>Alamat
                        <span class="input"><?php echo ikon('map-pin'); ?><input type="text" name="alamat" value="<?php echo e($isi['alamat'] ?? ''); ?>" placeholder="Contoh: Jl. Pasar Besar 12, Malang" maxlength="255"></span>
                    </label>
                </div>

                <footer class="row between push">
                    <p class="row muted small"><?php echo ikon('alert', 16); ?>Pemasok yang sudah punya riwayat barang masuk tidak bisa dihapus.</p>
                    <div class="row">
                        <a class="btn" href="pemasok.php">Batal</a>
                        <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan Pemasok</button>
                    </div>
                </footer>
            </form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
