<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');
$page_title = 'Pemasok';

// ?id= membuka form dalam mode ubah, terisi data lama.
$lama = array_column(ambil_pemasok(), null, 'id_pemasok')[(int) get_teks('id')] ?? null;
$judul = $lama ? 'Ubah Pemasok' : 'Tambah Pemasok';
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
                        <span class="input"><?php echo ikon('truck'); ?><input type="text" name="nama_pemasok" value="<?php echo e($lama['nama_pemasok'] ?? ''); ?>" placeholder="Contoh: CV Sumber Rejeki" maxlength="255" required></span>
                    </label>
                    <label>Nama kontak
                        <span class="input"><?php echo ikon('user'); ?><input type="text" name="nama_kontak" value="<?php echo e($lama['nama_kontak'] ?? ''); ?>" placeholder="Contoh: Pak Hendra" maxlength="255"></span>
                    </label>
                    <label>No. telepon
                        <span class="input"><?php echo ikon('phone'); ?><input type="tel" name="no_telp" value="<?php echo e($lama['no_telp'] ?? ''); ?>" placeholder="Contoh: 0812-3456-7890" maxlength="30"></span>
                    </label>
                </div>

                <div class="cols">
                    <label>Alamat
                        <span class="input input--area"><?php echo ikon('map-pin'); ?><textarea name="alamat" rows="3" maxlength="255" placeholder="Contoh: Jl. Pasar Besar 12, Malang"><?php echo e($lama['alamat'] ?? ''); ?></textarea></span>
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
