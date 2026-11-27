<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');

// Hapus pemasok: POST + CSRF, diproses sebelum header dikirim agar bisa
// redirect PRG. Validasi (ada/tidak, riwayat pasokan) ada di hapus_pemasok().
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    $id_hapus = (int) ($_POST['hapus'] ?? 0);
    [$berhasil, $pesan] = hapus_pemasok($id_hapus);

    $_SESSION['flash'] = $pesan;
    if ($berhasil) {
        $_SESSION['flash_ok'] = true;
    }

    header('Location: pemasok.php');
    exit;
}

$page_title = 'Pemasok';
include __DIR__ . '/../includes/header_admin.php';

$pemasok = ambil_pemasok();
$dipilih = array_column($pemasok, null, 'id_pemasok')[(int) get_teks('id')] ?? ($pemasok[0] ?? null);

$produk_bulan_ini = $dipilih ? array_slice(ambil_produk_pasokan_bulan_ini((int) $dipilih['id_pemasok']), 0, 3) : [];
$riwayat_pasokan = $dipilih ? ambil_riwayat_pasokan((int) $dipilih['id_pemasok'], 3) : [];
?>
            <header class="row between">
                <h1>Pemasok</h1>
                <div class="row">
                    <label class="input"><?php echo ikon('search'); ?><input type="search" id="search-input" placeholder="Cari pemasok..." aria-label="Cari pemasok"></label>
                    <a class="btn btn--primary" href="pemasok_tambah.php"><?php echo ikon('plus'); ?>Tambah Pemasok</a>
                </div>
            </header>

            <div class="split fill">
                <section class="grid cols--2" data-grid-cari>
                    <?php foreach ($pemasok as $p): ?>
                        <?php $aktif = $dipilih && $p['id_pemasok'] === $dipilih['id_pemasok']; ?>
                        <article class="card card--soft stack kartu-tautan"<?php echo $aktif ? ' aria-current="true"' : ''; ?>>
                            <div class="row">
                                <span class="avatar center"><?php echo e(inisial($p['nama_pemasok'])); ?></span>
                                <div>
                                    <h4><a href="<?php echo e(url_query(['id' => $p['id_pemasok']])); ?>#panel"><?php echo e($p['nama_pemasok']); ?></a></h4>
                                    <p class="muted small"><?php echo e(implode(' · ', array_filter([$p['nama_kontak'], $p['no_telp']]))); ?></p>
                                </div>
                            </div>
                            <footer class="row between push muted small">
                                <span class="row"><?php echo ikon('truck', 16); ?>Pasokan terakhir: <?php echo waktu_login($p['pasokan_terakhir'] ?? null, false); ?></span>
                                <span class="text-primary"><?php echo (int) ($p['transaksi_bulan_ini'] ?? 0); ?>× bulan ini</span>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                    <p class="muted small" data-kosong-cari<?php echo $pemasok ? ' hidden' : ''; ?>>Belum ada pemasok yang cocok.</p>
                </section>

                <?php if ($dipilih): ?>
                <aside class="card card--soft stack aside" id="panel">
                    <div class="row">
                        <span class="avatar center"><?php echo e(inisial($dipilih['nama_pemasok'])); ?></span>
                        <div>
                            <h3><?php echo e($dipilih['nama_pemasok']); ?></h3>
                        </div>
                    </div>

                    <div class="tile stack">
                        <?php foreach (['user' => ['Kontak', 'nama_kontak'], 'phone' => ['Telepon', 'no_telp'], 'map-pin' => ['Alamat', 'alamat']] as $ikon => [$label, $kolom]): ?>
                            <div class="row start">
                                <span class="muted"><?php echo ikon($ikon); ?></span>
                                <div>
                                    <p class="muted small"><?php echo $label; ?></p>
                                    <p><?php echo e($dipilih[$kolom] ?: '—'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <h3>Produk dipasok bulan ini</h3>
                    <?php foreach ($produk_bulan_ini as $b): ?>
                        <div class="tile row">
                            <span class="icon icon--soft center"><?php echo ikon('image', 16); ?></span>
                            <h4><?php echo e($b['nama_produk']); ?></h4>
                            <span class="muted small push-left">+<?php echo (int) $b['jumlah'] . ' ' . e(strtolower($b['satuan'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$produk_bulan_ini): ?><p class="muted small">Belum ada pasokan bulan ini.</p><?php endif; ?>

                    <h3>Riwayat pasokan</h3>
                    <?php foreach ($riwayat_pasokan as $r): ?>
                        <div class="tile row">
                            <div>
                                <h4>#<?php echo e($r['no_transaksi']); ?></h4>
                                <p class="muted small"><?php echo waktu_login($r['tanggal'], false); ?> · <?php echo (int) $r['jml_produk']; ?> produk</p>
                            </div>
                            <strong class="text-primary small push-left">+<?php echo (int) $r['total_unit']; ?> unit</strong>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$riwayat_pasokan): ?><p class="muted small">Belum ada riwayat pasokan.</p><?php endif; ?>

                    <footer class="row push">
                        <?php if (!$dipilih['pasokan_terakhir']): ?>
                            <form class="form-hapus" method="post" action="pemasok.php" data-nama="<?php echo e($dipilih['nama_pemasok']); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="hapus" value="<?php echo (int) $dipilih['id_pemasok']; ?>">
                                <button class="btn btn--icon" type="submit" aria-label="Hapus <?php echo e($dipilih['nama_pemasok']); ?>"><?php echo ikon('trash'); ?></button>
                            </form>
                        <?php endif; ?>
                        <a class="btn fill" href="pemasok_tambah.php?id=<?php echo (int) $dipilih['id_pemasok']; ?>"><?php echo ikon('pencil'); ?>Ubah</a>
                        <a class="btn btn--primary fill" href="barang_masuk.php?pemasok=<?php echo (int) $dipilih['id_pemasok']; ?>"><?php echo ikon('masuk'); ?>Catat Masuk</a>
                    </footer>
                </aside>
                <?php endif; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
