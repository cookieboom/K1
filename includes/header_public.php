<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
mulai_sesi();
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/storage.php';
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; img-src 'self'" . storage_csp_sumber() . "; font-src https://fonts.gstatic.com; frame-ancestors 'self'");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Toko Sembako A1<?php echo isset($page_title) ? ' | ' . $page_title : ''; ?></title>
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
</head>

<body>
    <div class="shell">
        <header class="row between">
            <a class="brand row" href="<?php echo $base; ?>index.php"><span class="logo"></span>Sembako A1</a>
            <a class="btn btn--dark" href="<?php echo $base; ?>auth/login.php">
                <?php echo ikon('user'); ?>
                Masuk Petugas
            </a>
        </header>
        <main class="stack">
