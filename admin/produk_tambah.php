<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/query.php';
require_once __DIR__ . '/../includes/mutasi.php';
require_once __DIR__ . '/../includes/storage.php';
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

// Cadangan server: perkecil foto besar yang lolos tanpa kompresi dari client.
// Mengembalikan nama berkas hasil kompresi, atau null kalau GD tidak tersedia/gagal.
function kompres_gambar(string $tmp, string $folder, int $lebar, int $tinggi, string $mime): ?string
{
    if (!extension_loaded('gd')) {
        error_log('Foto produk: ekstensi GD tidak tersedia; berkas asli diunggah.');
        return null;
    }
    $muat = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime] ?? null;
    if ($muat === null || !function_exists($muat)) {
        return null;
    }
    $sumber = @$muat($tmp);
    if (!$sumber) {
        return null;
    }

    $skala = min(1, 1000 / max($lebar, $tinggi));
    $w = max(1, (int) round($lebar * $skala));
    $h = max(1, (int) round($tinggi * $skala));
    $hasil = imagecreatetruecolor($w, $h);
    imagealphablending($hasil, false);
    imagesavealpha($hasil, true);
    imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 255, 255, 255, 127));
    imagecopyresampled($hasil, $sumber, 0, 0, 0, 0, $w, $h, $lebar, $tinggi);
    imagedestroy($sumber);

    // WebP menjaga transparansi sekaligus jauh lebih kecil dari PNG. Bila
    // encoder WebP tidak tersedia/gagal, turun ke PNG (sumber PNG) atau JPEG.
    $kandidat = function_exists('imagewebp')
        ? ['webp', 'jpg']
        : ($mime === 'image/png' ? ['png', 'jpg'] : ['jpg']);
    foreach ($kandidat as $ekstensi) {
        $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
        $tujuan = $folder . '/' . $nama;
        $ok = match ($ekstensi) {
            'webp' => @imagewebp($hasil, $tujuan, 85),
            'png' => @imagepng($hasil, $tujuan, 8),
            default => @imagejpeg($hasil, $tujuan, 85),
        };
        if ($ok) {
            imagedestroy($hasil);
            return $nama;
        }
        @unlink($tujuan);
    }
    imagedestroy($hasil);
    error_log('Foto produk: kompresi GD gagal untuk MIME ' . $mime . '; memakai berkas asli.');
    return null;
}

// Validasi + simpan berkas foto; mengembalikan nama/URL atau null bila tidak
// ada berkas. Kegagalan simpan melempar RuntimeException untuk flash UI.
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
    if (!is_array($info)) {
        throw new RuntimeException('Foto harus berformat JPG, PNG, atau WEBP.');
    }
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if ($ekstensi === null) {
        throw new RuntimeException('Foto harus berformat JPG, PNG, atau WEBP.');
    }

    // Kompres ke folder sementara: folder aset deployment read-only di Vercel.
    $tmpSimpan = $berkas['tmp_name'];
    $mimeSimpan = $info['mime'];
    $sementara = false;
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;

    // Sama dengan aturan client: >1000px atau >200 KB dikompres ulang.
    if ($info[0] > 1000 || $info[1] > 1000 || ($berkas['size'] ?? 0) > 200 * 1024) {
        $namaKompres = kompres_gambar($tmpSimpan, sys_get_temp_dir(), $info[0], $info[1], $info['mime']);
        if ($namaKompres !== null) {
            $tmpSimpan = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $namaKompres;
            $mimeSimpan = ['webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg'][pathinfo($namaKompres, PATHINFO_EXTENSION)] ?? $mimeSimpan;
            $nama = $namaKompres;
            $sementara = true;
        }
        // GD tidak tersedia: simpan apa adanya.
    }

    try {
        $hasil = simpan_foto_produk($tmpSimpan, $nama, $mimeSimpan);
    } finally {
        if ($sementara) {
            @unlink($tmpSimpan);
        }
    }
    if ($hasil === null) {
        throw new RuntimeException('Foto gagal disimpan. Coba lagi.');
    }

    return $hasil;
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
    'stok_min' => $lama ? (string) $lama['stok_minimum'] : '0',
];
$galat = [];
$kode = $lama['kode_produk'] ?? kode_produk_berikut();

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
    $beli = str_replace(',', '.', $nilai['harga_beli']);
    $jual = str_replace(',', '.', $nilai['harga_jual']);
    if (is_numeric($beli) && is_numeric($jual) && (float) $jual <= (float) $beli) {
        $galat[] = 'Harga jual harus lebih tinggi daripada harga beli.';
    }

    if (filter_var($nilai['stok_min'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]) === false) {
        $galat[] = 'Stok minimum harus berupa angka antara 0 sampai 2.147.483.647.';
    }

    if (!$galat) {
        $foto_baru = null;
        try {
            $pdo->beginTransaction();
            // Kunci advisory + cek di dalam transaksi: dua permintaan bersamaan
            // diproses berurutan. Indeks unik (LOWER(TRIM(nama_produk))) menjadi
            // pengaman terakhir dan ditangkap sebagai pesan validasi (23505).
            $pdo->query("SELECT pg_advisory_xact_lock(hashtext('produk_nama'))")->fetchColumn();
            $cek = $pdo->prepare('SELECT 1 FROM produk WHERE LOWER(TRIM(nama_produk)) = LOWER(TRIM(?)) AND id_produk <> ?');
            $cek->execute([$nilai['nama'], $id_edit]);
            if ($cek->fetchColumn()) {
                throw new RuntimeException('Produk dengan nama ini sudah ada.');
            }
            if ($lama === null) {
                $pdo->query("SELECT pg_advisory_xact_lock(hashtext('produk_kode'))")->fetchColumn();
                $kode = kode_produk_berikut();
            }

            $foto_baru = simpan_foto($_FILES['foto'] ?? []);

            if ($lama === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO produk
                        (id_kategori, kode_produk, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum, foto)
                     VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)'
                );
                $stmt->execute([
                    (int) $id_kategori,
                    $kode,
                    $nilai['nama'],
                    $nilai['satuan'],
                    str_replace(',', '.', $nilai['harga_beli']),
                    str_replace(',', '.', $nilai['harga_jual']),
                    (int) $nilai['stok_min'],
                    $foto_baru,
                ]);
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
                hapus_foto_produk($lama['foto']);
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
                hapus_foto_produk($foto_baru);
            }
            error_log('Gagal menyimpan produk: ' . $e->getMessage());
            $galat[] = $e instanceof PDOException && $e->getCode() === '23505'
                ? 'Produk dengan nama ini sudah ada.'
                : ($e instanceof RuntimeException && !$e instanceof PDOException
                    ? $e->getMessage()
                    : 'Terjadi kesalahan pada basis data. Silakan periksa kembali data yang dimasukkan.');
        }
    }
}

$kategori = ambil_kategori();
$foto_lama = $lama['foto'] ?? null;
$ada_foto_lama = foto_produk_ada($foto_lama);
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
                        <img alt="Preview foto produk"<?php echo $ada_foto_lama ? ' src="' . e(url_foto_produk($foto_lama, $base)) . '"' : ' hidden'; ?> data-preview>
                        <span class="text-primary" data-ikon-unggah<?php echo $ada_foto_lama ? ' hidden' : ''; ?>><?php echo ikon('upload', 24); ?></span>
                        <span data-info-file><?php echo $ada_foto_lama ? 'Foto saat ini · pilih berkas untuk mengganti' : 'Klik untuk memilih foto<br><span class="muted small">JPG, PNG, atau WEBP · foto besar otomatis diperkecil</span>'; ?></span>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <ul class="muted small">
                        <li>• Gunakan foto kemasan asli dengan latar polos.</li>
                        <li>• Rasio 1:1 agar rapi di kartu katalog.</li>
                        <li>• Maks. 2 MB setelah diperkecil otomatis.</li>
                    </ul>
                </section>
                </div>

                <footer class="row between push">
                    <p class="row muted small"><?php echo ikon('alert', 16); ?>Stok hanya berubah lewat Barang Masuk dan Barang Keluar.</p>
                    <div class="row push-left">
                        <a class="btn" href="produk.php">Batal</a>
                        <button class="btn btn--primary" type="submit"><?php echo ikon('check'); ?><?php echo $lama ? 'Simpan Perubahan' : 'Simpan Produk'; ?></button>
                    </div>
                </footer>
            </form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
