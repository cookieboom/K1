<?php
session_start();
require __DIR__ . '/koneksi.php';

if (empty($_SESSION['reset_email'])) {
    header('Location: lupa_password.php');
    exit;
}

$email = $_SESSION['reset_email'];
$pesan = '';
$tipe  = 'error';
$MAX_PERCOBAAN = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode      = trim($_POST['kode'] ?? '');
    $passBaru  = $_POST['password'] ?? '';
    $passUlang = $_POST['password2'] ?? '';

    if (!preg_match('/^\d{6}$/', $kode)) {
        $pesan = 'Kode harus 6 digit angka.';
    } elseif (strlen($passBaru) < 8) {
        $pesan = 'Password minimal 8 karakter.';
    } elseif ($passBaru !== $passUlang) {
        $pesan = 'Konfirmasi password tidak sama.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM password_resets
                               WHERE email = :email AND used = FALSE AND expires_at > NOW()
                               ORDER BY id DESC LIMIT 1");
        $stmt->execute([':email' => $email]);
        $reset = $stmt->fetch();

        if (!$reset) {
            $pesan = 'Kode tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.';
        } elseif ($reset['attempts'] >= $MAX_PERCOBAAN) {
            $pesan = 'Terlalu banyak percobaan. Silakan minta kode baru.';
        } elseif (!password_verify($kode, $reset['token_hash'])) {
            $pdo->prepare("UPDATE password_resets SET attempts = attempts + 1 WHERE id = :id")
                ->execute([':id' => $reset['id']]);
            $pesan = 'Kode salah.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE pengguna SET password = :pass WHERE email = :email")
                ->execute([':pass' => password_hash($passBaru, PASSWORD_DEFAULT), ':email' => $email]);
            $pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id = :id")
                ->execute([':id' => $reset['id']]);
            $pdo->commit();

            unset($_SESSION['reset_email']);
            $tipe  = 'success';
            $pesan = 'Password berhasil diubah. Silakan login dengan password baru.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password</title>
<style>
    *{box-sizing:border-box}
    body{font-family:Arial,sans-serif;background:#f1f5f9;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0}
    .card{background:#fff;padding:32px;border-radius:12px;width:100%;max-width:400px;box-shadow:0 4px 16px rgba(0,0,0,.08)}
    h2{margin-top:0}
    label{display:block;margin:16px 0 6px;font-weight:bold;font-size:14px}
    input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
    input.kode{text-align:center;letter-spacing:8px;font-size:22px}
    button{width:100%;margin-top:20px;padding:12px;background:#16a34a;color:#fff;border:0;border-radius:8px;font-size:15px;cursor:pointer}
    button:hover{background:#15803d}
    .alert{padding:10px 12px;border-radius:8px;margin-bottom:12px;font-size:14px}
    .error{background:#fee2e2;color:#b91c1c}
    .success{background:#dcfce7;color:#166534}
    .link{text-align:center;margin-top:16px;font-size:14px}
    a{color:#16a34a;text-decoration:none}
</style>
</head>
<body>
<div class="card">
    <h2>Reset Password</h2>

    <?php if ($tipe === 'success'): ?>
        <div class="alert success"><?= htmlspecialchars($pesan) ?></div>
        <div class="link"><a href="login.php">Ke halaman login</a></div>
    <?php else: ?>
        <p style="font-size:14px;color:#555">Jika email terdaftar, kode 6 digit sudah dikirim ke <b><?= htmlspecialchars($email) ?></b>.</p>

        <?php if ($pesan): ?>
            <div class="alert error"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <label for="kode">Kode Verifikasi</label>
            <input class="kode" type="text" id="kode" name="kode" maxlength="6" inputmode="numeric" placeholder="000000" required>

            <label for="password">Password Baru</label>
            <input type="password" id="password" name="password" minlength="8" required>

            <label for="password2">Ulangi Password Baru</label>
            <input type="password" id="password2" name="password2" minlength="8" required>

            <button type="submit">Ubah Password</button>
        </form>
        <div class="link"><a href="lupa_password.php">Kirim ulang kode</a></div>
    <?php endif; ?>
</div>
</body>
</html>