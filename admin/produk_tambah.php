<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
wajib_peran('pemilik');

// Nomor urut kode produk dari data yang sudah ada (PRD-###).
// Saat menyimpan, pemanggilan dilakukan di dalam transaksi + advisory lock.
function kode_produk_berikut(): string
{
    global $pdo;

    $urut = (int) $pdo->query(
        "SELECT COALESCE(MAX(NULLIF(regexp_replace(kode_produk, '[^0-9]', '', 'g'), '')::int), 0) + 1
           FROM produk"
    )->fetchColumn();

    return sprintf('PRD-%03d', $urut);
}

// Validasi + simpan berkas foto; mengembalikan nama berkas atau null.
// Ekstensi ditentukan dari isi gambar, bukan dari nama kiriman pengguna.
function simpan_foto(array $berkas): ?string
{
    $kode = $berkas['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Ukuran foto melebihi 2 MB.');
    }
    if ($kode !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Foto gagal diunggah. Coba lagi.');
    }
    if (($berkas['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto melebihi 2 MB.');
    }

    $info = @getimagesize($berkas['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$info['mime'] ?? ''] ?? null;
    if ($ekstensi === null) {
        throw new RuntimeException('Foto harus berformat JPG atau PNG.');
    }

    $folder = __DIR__ . '/../assets/img/produk';
    if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
        throw new RuntimeException('Folder foto tidak dapat dibuat.');
    }

    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
    if (!move_uploaded_file($berkas['tmp_name'], $folder . '/' . $nama)) {
        throw new RuntimeException('Foto gagal disimpan. Coba lagi.');
    }

    return $nama;
}

$nilai = [
    'nama' => '',
    'kategori' => '',
    'satuan' => 'Pcs',
    'harga_beli' => '',
    'harga_jual' => '',
    'stok_awal' => '0',
    'stok_min' => '0',
];
$galat = [];
$kode = kode_produk_berikut();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    foreach (array_keys($nilai) as $kolom) {
        $nilai[$kolom] = is_string($_POST[$kolom] ?? null) ? trim($_POST[$kolom]) : '';
    }

    if ($nilai['nama'] === '' || strlen($nilai['nama']) > 255) {
        $galat[] = 'Nama produk wajib diisi (maksimal 255 karakter).';
    }

    $id_kategori = filter_var($nilai['kategori'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id_kategori === false
        || !$pdo->query('SELECT 1 FROM kategori WHERE id_kategori = ' . (int) $id_kategori)->fetchColumn()) {
        $galat[] = 'Kategori yang dipilih tidak ditemukan.';
    }

    if ($nilai['satuan'] === '' || strlen($nilai['satuan']) > 30) {
        $galat[] = 'Satuan wajib diisi (maksimal 30 karakter).';
    }

    foreach (['harga_beli' => 'Harga beli', 'harga_jual' => 'Harga jual'] as $kolom => $label) {
        $angka = str_replace(',', '.', $nilai[$kolom]);
        if (!is_numeric($angka) || (float) $angka < 0 || (float) $angka >= 1e10) {
            $galat[] = $label . ' harus berupa angka 0 atau lebih.';
        }
    }

    foreach (['stok_awal' => 'Stok awal', 'stok_min' => 'Stok minimum'] as $kolom => $label) {
        $angka = filter_var($nilai[$kolom], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($angka === false) {
            $galat[] = $label . ' harus berupa bilangan bulat 0 atau lebih.';
        }
    }

    if (!$galat) {
        $nama_foto = null;
        try {
            $pdo->beginTransaction();
            $pdo->query("SELECT pg_advisory_xact_lock(hashtext('produk_kode'))")->fetchColumn();
            $kode = kode_produk_berikut();

            $nama_foto = simpan_foto($_FILES['foto'] ?? []);

            $stmt = $pdo->prepare(
                'INSERT INTO produk
                    (id_kategori, kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum, foto)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $id_kategori,
                $kode,
                $nilai['nama'],
                $nilai['satuan'],
                str_replace(',', '.', $nilai['harga_beli']),
                str_replace(',', '.', $nilai['harga_jual']),
                (int) $nilai['stok_awal'],
                (int) $nilai['stok_min'],
                $nama_foto,
            ]);

            $pdo->commit();

            $_SESSION['flash'] = 'Produk ' . $kode . ' tersimpan.';
            $_SESSION['flash_ok'] = true;
            header('Location: produk.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($nama_foto !== null) {
                @unlink(__DIR__ . '/../assets/img/produk/' . $nama_foto);
            }
            error_log('Gagal menyimpan produk: ' . $e->getMessage());
            $galat[] = $e instanceof RuntimeException ? $e->getMessage() : 'Produk gagal disimpan. Coba lagi.';
        }
    }
}

$kategori = ambil_kategori();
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
                    <?php foreach ($galat as $pesan): ?>
                        <p class="alert" role="alert"><?php echo e($pesan); ?></p>
                    <?php endforeach; ?>

                    <div>
                        <h3>Informasi produk</h3>
                        <p class="muted small">Nama dan pengelompokan barang.</p>
                    </div>
                    <div class="cols cols--2">
                        <label>Nama produk
                            <span class="input"><input type="text" name="nama" value="<?php echo e($nilai['nama']); ?>" maxlength="255" required></span>
                        </label>
                        <label>Kode produk
                            <span class="input"><input type="text" value="<?php echo e($kode); ?>" readonly></span>
                            <span class="muted small">Dibuat otomatis saat disimpan</span>
                        </label>
                        <label>Kategori
                            <span class="input">
                                <select name="kategori" required>
                                    <?php foreach ($kategori as $k): ?>
                                        <option value="<?php echo (int) $k['id_kategori']; ?>"<?php echo (string) $k['id_kategori'] === $nilai['kategori'] ? ' selected' : ''; ?>><?php echo e($k['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </label>
                        <label>Satuan
                            <span class="input">
                                <select name="satuan" required>
                                    <?php foreach (['Karung', 'Pcs', 'Kg', 'Dus', 'Renceng'] as $satuan): ?>
                                        <option<?php echo $satuan === $nilai['satuan'] ? ' selected' : ''; ?>><?php echo $satuan; ?></option>
                                    <?php endforeach; ?>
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
                            <span class="input">Rp<input type="number" name="harga_beli" value="<?php echo e($nilai['harga_beli']); ?>" min="0" step="0.01" required></span>
                        </label>
                        <label>Harga jual
                            <span class="input">Rp<input type="number" name="harga_jual" value="<?php echo e($nilai['harga_jual']); ?>" min="0" step="0.01" required></span>
                        </label>
                    </div>

                    <div>
                        <h3>Stok</h3>
                        <p class="muted small">Peringatan muncul ketika stok di bawah batas minimum.</p>
                    </div>
                    <div class="cols cols--2">
                        <label>Stok awal
                            <span class="input"><input type="number" name="stok_awal" value="<?php echo e($nilai['stok_awal']); ?>" min="0" required></span>
                        </label>
                        <label>Stok minimum
                            <span class="input"><input type="number" name="stok_min" value="<?php echo e($nilai['stok_min']); ?>" min="0" required></span>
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
