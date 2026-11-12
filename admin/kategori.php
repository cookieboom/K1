<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
require_once __DIR__ . '/../includes/query.php';
$page_title = 'Produk';
include __DIR__ . '/../includes/header_admin.php';

$kategori = ambil_kategori();

$keyword = get_teks('q');

$hasil = array_values(array_filter($kategori, fn($k) =>
    $keyword === '' || stripos($k['nama_kategori'], $keyword) !== false));

// Pagination berjalan di browser (data-paginasi); server mengirim semua hasil terfilter.
$totalRows = count($hasil);
$daftarKategori = $hasil;

$edit = array_column($kategori, null, 'id_kategori')[(int) get_teks('edit')] ?? null;
$panel = $edit || get_teks('tambah') !== '';
$tutup = url_query(['tambah' => null, 'edit' => null]);
?>
            <header class="row between">
                <div>
                    <p class="muted small"><a href="produk.php">Produk</a> › Kategori</p>
                    <h1>Kategori</h1>
                </div>
                <div class="row">
                    <a class="btn" href="produk.php"><?php echo ikon('box'); ?>Kembali ke Produk</a>
                    <a class="btn btn--primary" href="<?php echo e(url_query(['tambah' => 1, 'edit' => null])); ?>"><?php echo ikon('plus'); ?>Tambah Kategori</a>
                </div>
            </header>

            <div class="split fill">
                <section class="card card--soft stack">
                    <div class="row between">
                        <div>
                            <h3>Daftar Kategori</h3>
                            <p class="muted small"><?php echo count($kategori); ?> kategori · <?php echo array_sum(array_column($kategori, 'jumlah_produk')); ?> produk</p>
                        </div>
                        <form class="row" action="kategori.php" method="get">
                            <label class="input">
                                <?php echo ikon('search'); ?>
                                <input type="search" id="search-input" name="q" value="<?php echo e($keyword); ?>" placeholder="Cari kategori..." aria-label="Cari kategori">
                            </label>
                            <button class="btn btn--primary" type="submit">Cari</button>
                        </form>
                    </div>

                    <div class="scroll" data-paginasi="5">
                    <table class="table">
                        <thead>
                            <tr><th>Kategori</th><th>Jumlah produk</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$daftarKategori): ?>
                                <tr data-baris-kosong>
                                    <td colspan="3" class="muted text-center">Tidak ada kategori yang cocok.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($daftarKategori as $k): ?>
                                <tr>
                                    <td>
                                        <div class="row">
                                            <span class="icon icon--soft center"><?php echo ikon('tag'); ?></span>
                                            <div>
                                                <h4><?php echo e($k['nama_kategori']); ?></h4>
                                                <p class="muted small"><?php echo e($k['deskripsi']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $k['jumlah_produk']; ?> produk</td>
                                    <td>
                                        <div class="row">
                                            <a class="btn btn--icon" href="<?php echo e(url_query(['edit' => $k['id_kategori'], 'tambah' => null])); ?>" aria-label="Edit <?php echo e($k['nama_kategori']); ?>"><?php echo ikon('pencil'); ?></a>
                                            <form class="form-hapus" method="post" action="kategori.php" data-nama="<?php echo e($k['nama_kategori']); ?>">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="hapus" value="<?php echo (int) $k['id_kategori']; ?>">
                                                <button class="btn btn--icon" type="submit" aria-label="Hapus <?php echo e($k['nama_kategori']); ?>"><?php echo ikon('trash'); ?></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Kategori yang masih dipakai produk tidak bisa dihapus. Pindahkan dulu produknya.</p>
                        <div class="row">
                            <p class="muted small" data-info-halaman="kategori"><?php echo $totalRows; ?> kategori</p>
                            <nav class="row" aria-label="Halaman" data-nav-halaman></nav>
                        </div>
                    </footer>
                </section>

                <?php if ($panel): ?>
                <form class="card card--soft stack aside" action="kategori.php" method="post">
                    <?php echo csrf_field(); ?>
                    <?php if ($edit): ?><input type="hidden" name="id_kategori" value="<?php echo (int) $edit['id_kategori']; ?>"><?php endif; ?>
                    <div class="row between">
                        <div>
                            <h3><?php echo $edit ? 'Edit Kategori' : 'Tambah Kategori'; ?></h3>
                            <p class="muted small">Pilihan saat menambah produk.</p>
                        </div>
                        <a class="btn btn--icon" href="<?php echo e($tutup); ?>" aria-label="Tutup"><?php echo ikon('x'); ?></a>
                    </div>
                    <label class="stack">Nama kategori
                        <span class="input"><input type="text" id="nama" name="nama" value="<?php echo e($edit['nama_kategori'] ?? ''); ?>" required autofocus></span>
                    </label>
                    <label class="stack">
                        <span>Deskripsi <span class="muted">(opsional)</span></span>
                        <span class="input input--area"><textarea name="deskripsi" rows="3" placeholder="Contoh: kecap, saus, garam, penyedap"><?php echo e($edit['deskripsi'] ?? ''); ?></textarea></span>
                    </label>
                    <div class="row push">
                        <a class="btn" href="<?php echo e($tutup); ?>">Batal</a>
                        <button class="btn btn--primary fill" type="submit"><?php echo ikon('check'); ?><?php echo $edit ? 'Simpan Perubahan' : 'Simpan Kategori'; ?></button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
