<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/akses.php';
mulai_sesi();
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/storage.php';
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; img-src 'self' blob:" . storage_csp_sumber() . "; font-src https://fonts.gstatic.com; frame-ancestors 'self'");

$menu = [
    'Dashboard'     => ['admin/index.php', 'house'],
    'Produk'        => ['admin/produk.php', 'box'],
    'Barang Masuk'  => ['admin/barang_masuk.php', 'masuk'],
    'Barang Keluar' => ['admin/barang_keluar.php', 'keluar'],
    'Stock Opname'  => ['admin/stock_opname.php', 'clipboard-check'],
    'Pemasok'       => ['admin/pemasok.php', 'truck'],
    'Laporan'       => ['admin/laporan.php', 'file-text'],
    'Pengguna'      => ['admin/pengguna.php', 'users'],
];

// Penjaga hanya melihat menu yang boleh diaksesnya (PRD CHK-5).
if (peran_sekarang() !== 'pemilik') {
    $menu = [
        'Cek Harga'     => ['admin/cek_harga.php', 'search'],
        'Barang Masuk'  => ['admin/barang_masuk.php', 'masuk'],
        'Barang Keluar' => ['admin/barang_keluar.php', 'keluar'],
    ];
}

$nama = $_SESSION['nama'] ?? '';
$label_peran = ['pemilik' => 'Pemilik Toko', 'penjaga' => 'Penjaga Toko'][peran_sekarang()] ?? 'Petugas';
$flash = $_SESSION['flash'] ?? null;
$flash_ok = !empty($_SESSION['flash_ok']);
$draft_selesai = '';
if (isset($draft_halaman) && ($_SESSION['draft_selesai'] ?? null) === $draft_halaman) {
    $draft_selesai = $draft_halaman;
    unset($_SESSION['draft_selesai']);
}
unset($_SESSION['flash'], $_SESSION['flash_ok']);
$inisial = inisial($nama);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Toko Sembako A1<?php echo isset($page_title) ? ' | ' . $page_title : ''; ?></title>
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
</head>

<body data-user="<?php echo (int) ($_SESSION['user_id'] ?? 0); ?>"<?php echo $draft_selesai !== '' ? ' data-draft-selesai="' . e($draft_selesai) . '"' : ''; ?>>
    <div class="shell shell--admin split">
        <aside class="sidebar stack between">
            <div class="stack">
                <div class="row between">
                    <a class="brand row" href="<?php echo $base; ?>admin/index.php"><span class="logo"></span>Sembako A1</a>
                    <button type="button" id="nav-toggle-btn" class="btn btn--icon nav-toggle" aria-label="Menu" aria-expanded="false">&#9776;</button>
                </div>
                <nav class="menu stack">
                    <?php foreach ($menu as $label => [$url, $ikon]): ?>
                        <?php $aktif = ($page_title ?? '') === $label; ?>
                        <a class="row<?php echo $aktif ? ' active' : ''; ?>" href="<?php echo $base . $url; ?>"<?php echo $aktif ? ' aria-current="page"' : ''; ?>>
                            <?php echo ikon($ikon, 22); ?>
                            <?php echo $label; ?>
                            <?php if ($aktif): ?><span class="chevron center"><?php echo ikon('chevron'); ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <footer class="row">
                <span class="avatar center"><?php echo e($inisial); ?></span>
                <div>
                    <h4><?php echo e($nama); ?></h4>
                    <p class="muted small"><?php echo e($label_peran); ?></p>
                </div>
                <a class="logout muted" href="<?php echo $base; ?>auth/logout.php" aria-label="Logout"><?php echo ikon('log-out', 22); ?></a>
            </footer>
        </aside>

        <main class="stack">
            <?php if (is_string($flash) && $flash !== ''): ?>
                <p class="alert<?php echo $flash_ok ? ' alert--ok' : ''; ?>" role="alert"><?php echo e($flash); ?></p>
            <?php endif; ?>
