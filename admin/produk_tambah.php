<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
require_once __DIR__ . '/../includes/mutasi.php';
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

// Mode ubah kalau ada ?edit=<id>; tanpa itu halaman berperan sebagai tambah.
$id_edit = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$lama = $id_edit > 0 ? ambil_produk_id($id_edit) : null;
if ($id_edit > 0 && $lama === null) {
    $_SESSION['flash'] = 'Produk yang ingin diubah tidak ditemukan.';
    header('Location: produk.php');
    exit;
}

$nilai = [
    'nama' => $lama['nama_produk'] ?? '',
    'kategori' => $lama ? (string) $lama['id_kategori'] : '',
    'satuan' => $lama['satuan'] ?? 'Pcs',
    'harga_beli' => $lama ? (string) $lama['harga_beli'] : '',
    'harga_jual' => $lama ? (string) $lama['harga_jual'] : '',
    'stok_awal' => $lama ? (string) $lama['stok'] : '0',
    'stok_min' => $lama ? (string) $lama['stok_minimum'] : '0',
];
$galat = [];
$kode = $lama['kode_produk'] ?? kode_produk_berikut();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    foreach (array_keys($nilai) as $kolom) {
        $nilai[$kolom] = is_string($_POST[$kolom] ?? null) ? trim($_POST[$kolom]) : '';
    }
    // Stok lama tidak ikut dikirim formulir ubah; pakai nilai dari DB.
    if ($lama !== null) {
        $nilai['stok_awal'] = (string) $lama['stok'];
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
    $beli = str_replace(',', '.', $nilai['harga_beli']);
    $jual = str_replace(',', '.', $nilai['harga_jual']);
    if (is_numeric($beli) && is_numeric($jual) && (float) $jual <= (float) $beli) {
        $galat[] = 'Harga jual harus lebih tinggi daripada harga beli.';
    }

    // Stok awal hanya divalidasi saat menambah; saat mengubah stok dikunci.
    $kolom_stok = $lama === null
        ? ['stok_awal' => 'Stok awal', 'stok_min' => 'Stok minimum']
        : ['stok_min' => 'Stok minimum'];
    foreach ($kolom_stok as $kolom => $label) {
        $angka = filter_var($nilai[$kolom], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($angka === false) {
            $galat[] = $label . ' harus berupa bilangan bulat 0 atau lebih.';
        }
    }

    if (!$galat) {
        $foto_baru = null;
        try {
            $pdo->beginTransaction();
            if ($lama === null) {
                $pdo->query("SELECT pg_advisory_xact_lock(hashtext('produk_kode'))")->fetchColumn();
                $kode = kode_produk_berikut();
            }

            $foto_baru = simpan_foto($_FILES['foto'] ?? []);

            if ($lama === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO produk
                        (id_kategori, kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum, foto)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                     RETURNING id_produk'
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
                    $foto_baru,
                ]);
                $id_baru = (int) $stmt->fetchColumn();

                // Stok awal ikut dicatat sebagai mutasi supaya laporan dapat
                // menelusuri asal stok (awal + arus = akhir).
                if ((int) $nilai['stok_awal'] > 0) {
                    $pdo->prepare(
                        "INSERT INTO mutasi_stok
                            (id_produk, id_user, id_pemasok, no_transaksi, jenis, alasan,
                             jumlah, stok_sebelum, stok_sesudah, keterangan)
                         VALUES (?, ?, NULL, ?, 'opname', 'stock opname', ?, 0, ?, 'Stok awal produk baru')"
                    )->execute([
                        $id_baru,
                        (int) $_SESSION['user_id'],
                        nomor_transaksi('opname'),
                        (int) $nilai['stok_awal'],
                        (int) $nilai['stok_awal'],
                    ]);
                }
            } else {
                // Stok dan kode sengaja tidak di-update.
                $stmt = $pdo->prepare(
                    'UPDATE produk
                        SET id_kategori = ?, nama_produk = ?, satuan = ?,
                            harga_beli = ?, harga_jual = ?, stok_minimum = ?, foto = ?
                      WHERE id_produk = ?'
                );
                $stmt->execute([
                    (int) $id_kategori,
                    $nilai['nama'],
                    $nilai['satuan'],
                    str_replace(',', '.', $nilai['harga_beli']),
                    str_replace(',', '.', $nilai['harga_jual']),
                    (int) $nilai['stok_min'],
                    $foto_baru ?? $lama['foto'],
                    (int) $lama['id_produk'],
                ]);
            }

            $pdo->commit();

            // Berkas lama dihapus setelah transaksi sukses, bukan sebelumnya.
            if ($foto_baru !== null && ($lama['foto'] ?? null)) {
                @unlink(__DIR__ . '/../assets/img/produk/' . $lama['foto']);
            }

            $_SESSION['flash'] = 'Produk ' . $kode . ($lama ? ' diperbarui.' : ' tersimpan.');
            $_SESSION['flash_ok'] = true;
            header('Location: produk.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($foto_baru !== null) {
                @unlink(__DIR__ . '/../assets/img/produk/' . $foto_baru);
            }
            error_log('Gagal menyimpan produk: ' . $e->getMessage());
            $galat[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : ($lama ? 'Produk gagal diperbarui. Coba lagi.' : 'Produk gagal disimpan. Coba lagi.');
        }
    }
}

$kategori = ambil_kategori();
$foto_lama = $lama['foto'] ?? null;
$ada_foto_lama = $foto_lama && is_file(__DIR__ . '/../assets/img/produk/' . $foto_lama);
$page_title = 'Produk';
include __DIR__ . '/../includes/header_admin.php';
?>
            <header class="row between">
                <div>
                    <p class="muted small"><a href="produk.php">Produk</a> › <?php echo $lama ? 'Ubah Produk' : 'Tambah Produk'; ?></p>
                    <h1><?php echo $lama ? 'Ubah Produk' : 'Tambah Produk'; ?></h1>
                </div>
                <a class="btn btn--icon" href="produk.php" aria-label="Tutup"><?php echo ikon('x'); ?></a>
            </header>

            <form class="card card--soft stack fill" action="" method="post" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <?php foreach ($galat as $pesan): ?>
                    <p class="alert" role="alert"><?php echo e($pesan); ?></p>
                <?php endforeach; ?>

                <div class="split">
                <section class="stack">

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
                            <span class="muted small"><?php echo $lama ? 'Kode tidak dapat diubah' : 'Dibuat otomatis saat disimpan'; ?></span>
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
                        <label><?php echo $lama ? 'Stok saat ini' : 'Stok awal'; ?>
                            <?php if ($lama): ?>
                                <span class="input"><input type="number" value="<?php echo e($nilai['stok_awal']); ?>" readonly></span>
                                <span class="muted small">Koreksi stok lewat Stock Opname, bukan di sini</span>
                            <?php else: ?>
                                <span class="input"><input type="number" name="stok_awal" value="<?php echo e($nilai['stok_awal']); ?>" min="0" required></span>
                            <?php endif; ?>
                        </label>
                        <label>Stok minimum
                            <span class="input"><input type="number" name="stok_min" value="<?php echo e($nilai['stok_min']); ?>" min="0" required></span>
                        </label>
                    </div>
                </section>

                <section class="stack aside">
                    <div>
                        <h3>Foto produk</h3>
                        <p class="muted small">Tampil di katalog pembeli dan data produk.</p>
                    </div>
                    <label class="tile drop center">
                        <img alt="Preview foto produk"<?php echo $ada_foto_lama ? ' src="' . e($base . 'assets/img/produk/' . $foto_lama) . '"' : ' hidden'; ?> data-preview>
                        <span class="text-primary" data-ikon-unggah<?php echo $ada_foto_lama ? ' hidden' : ''; ?>><?php echo ikon('upload', 24); ?></span>
                        <span data-info-file><?php echo $ada_foto_lama ? 'Foto saat ini · pilih berkas untuk mengganti' : 'Klik untuk memilih foto<br><span class="muted small">JPG atau PNG, maks. 2 MB</span>'; ?></span>
                        <input type="file" name="foto" accept="image/jpeg,image/png">
                    </label>
                    <ul class="muted small">
                        <li>• Gunakan foto kemasan asli dengan latar polos.</li>
                        <li>• Rasio 1:1 agar rapi di kartu katalog.</li>
                    </ul>
                </section>
                </div>

                <footer class="row between push">
                    <p class="row muted small"><?php echo ikon('alert', 16); ?><?php echo $lama ? 'Stok tidak dapat diubah dari halaman ini.' : 'Kode dan stok awal tidak bisa diubah setelah disimpan; koreksi stok lewat Stock Opname.'; ?></p>
                    <div class="row push-left">
                        <a class="btn" href="produk.php">Batal</a>
                        <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?><?php echo $lama ? 'Simpan Perubahan' : 'Simpan Produk'; ?></button>
                    </div>
                </footer>
            </form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
