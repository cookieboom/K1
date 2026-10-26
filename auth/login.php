<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/akses.php';
mulai_sesi();
if (isset($_SESSION["user_id"])) {
    header('location: ' . $base . beranda(peran_sekarang()));
    exit;
}

require_once __DIR__ . '/../includes/csrf.php';
$page_title = 'Login';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Toko Sembako A1<?php echo isset($page_title) ? ' | ' . $page_title : ''; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <main class="shell split">
        <section class="card card--gradient stack between">
            <p class="brand row"><span class="logo"></span>Sembako A1</p>
            <div class="stack">
                <h1 class="display">Catat stok toko<br>jadi lebih rapi.</h1>
                <p>Barang masuk dan keluar tercatat otomatis, harga jual selalu bisa dicek, dan stok menipis langsung kelihatan.</p>
                <ul class="stack start">
                    <li class="chip chip--glass row">
                        <span class="icon center"><?php echo ikon('alert'); ?></span>
                        <h4>Stock terpantau</h4>
                    </li>
                    <li class="chip chip--glass row">
                        <span class="icon center"><?php echo ikon('masuk'); ?></span>
                        <h4>Laporan mudah</h4>
                    </li>
                    <li class="chip chip--glass row">
                        <span class="icon center"><?php echo ikon('tag'); ?></span>
                        <h4>Harga terbaru</h4>
                    </li>
                </ul>
            </div>
            <p class="row small"><?php echo ikon('clock'); ?>Buka 07.00–12.00 &amp; 19.00–21.00 WIB</p>
        </section>

        <section class="center">
            <div class="stack narrow">
                <div>
                    <h1>Masuk ke akun</h1>
                    <p class="muted">Khusus Admin/Pemilik dan Penjaga Toko.</p>
                </div>

                <?php if (is_string($flash) && $flash !== ''): ?>
                    <p class="alert" role="alert"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form class="stack" method="post" action="proses_login.php">
                    <?php echo csrf_field(); ?>
                    <label for="username">Username</label>
                    <div class="input">
                        <?php echo ikon('user'); ?>
                        <input type="text" id="username" name="username" placeholder="Masukkan username" autocomplete="username" required>
                    </div>
                    <label for="password">Password</label>
                    <div class="input">
                        <?php echo ikon('lock'); ?>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>
                    <label class="row"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
                    <button class="btn btn--primary" type="submit">Masuk</button>
                </form>

                <p class="divider muted small">atau</p>
                <a class="btn" href="../index.php">
                    <?php echo ikon('basket'); ?>
                    Lihat katalog barang
                </a>
                <p class="muted small text-center">Pembeli tidak perlu login untuk melihat ketersediaan barang.</p>
            </div>
        </section>
    </main>
</body>

</html>
