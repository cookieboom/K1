<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_peran('pemilik');
$page_title = 'Produk';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <p class="muted small"><a href="produk.php">Produk</a> › Tambah Produk</p>
                    <h1>Tambah Produk</h1>
                </div>
                <a class="btn btn--icon" href="produk.php" aria-label="Tutup"><?php echo ikon('x'); ?></a>
            </header>

            <form class="split fill" action="" method="post" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <section class="card card--soft stack">
                    <div>
                        <h3>Informasi produk</h3>
                        <p class="muted small">Nama dan pengelompokan barang.</p>
                    </div>
                    <div class="cols cols--2">
                        <label>Nama produk
                            <span class="input"><input type="text" name="nama" required></span>
                        </label>
                        <label>Kode produk
                            <span class="input"><input type="text" name="kode" value="PRD-072" readonly></span>
                            <span class="muted small">Dibuat otomatis</span>
                        </label>
                        <label>Kategori
                            <span class="input">
                                <select name="kategori" required>
                                    <option>Beras &amp; Tepung</option>
                                    <option>Minyak</option>
                                    <option>Mi Instan</option>
                                    <option>Minuman</option>
                                    <option>Bumbu</option>
                                </select>
                            </span>
                        </label>
                        <label>Satuan
                            <span class="input">
                                <select name="satuan" required>
                                    <option>Karung</option>
                                    <option>Pcs</option>
                                    <option>Kg</option>
                                    <option>Dus</option>
                                    <option>Renceng</option>
                                </select>
                            </span>
                        </label>
                    </div>

                    <div>
                        <h3>Harga</h3>
                        <p class="muted small">Harga jual menjadi acuan penjaga toko dan tampil di katalog.</p>
                    </div>
                    <div class="cols cols--2">
                        <label>Harga beli
                            <span class="input">Rp<input type="number" name="harga_beli" min="0" required></span>
                        </label>
                        <label>Harga jual
                            <span class="input">Rp<input type="number" name="harga_jual" min="0" required></span>
                        </label>
                    </div>

                    <div>
                        <h3>Stok</h3>
                        <p class="muted small">Peringatan muncul ketika stok di bawah batas minimum.</p>
                    </div>
                    <div class="cols cols--2">
                        <label>Stok awal
                            <span class="input"><input type="number" name="stok_awal" min="0" required></span>
                        </label>
                        <label>Stok minimum
                            <span class="input"><input type="number" name="stok_min" min="0" required></span>
                        </label>
                    </div>

                    <footer class="row between push">
                        <p class="row muted small"><?php echo ikon('alert', 16); ?>Kode dan stok awal tidak bisa diubah setelah disimpan; koreksi stok lewat Stock Opname.</p>
                        <div class="row">
                            <a class="btn" href="produk.php">Batal</a>
                            <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?>Simpan Produk</button>
                        </div>
                    </footer>
                </section>

                <aside class="card card--soft stack aside">
                    <div>
                        <h3>Foto produk</h3>
                        <p class="muted small">Tampil di katalog pembeli dan data produk.</p>
                    </div>
                    <label class="tile drop center">
                        <img alt="Preview foto produk" hidden data-preview>
                        <span class="text-primary" data-ikon-unggah><?php echo ikon('upload', 24); ?></span>
                        <span data-info-file>Klik untuk memilih foto<br><span class="muted small">JPG atau PNG, maks. 2 MB</span></span>
                        <input type="file" name="foto" accept="image/jpeg,image/png">
                    </label>
                    <ul class="muted small push">
                        <li>• Gunakan foto kemasan asli dengan latar polos.</li>
                        <li>• Rasio 1:1 agar rapi di kartu katalog.</li>
                    </ul>
                </aside>
            </form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
