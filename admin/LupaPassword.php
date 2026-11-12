<?php
session_start();
require __DIR__ . '/koneksi.php';
require __DIR__ . '/kirim_email.php';

$pesan = '';
$tipe  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $tipe  = 'error';
    } else {
        // Berlaku untuk semua role: admin, penjaga_toko, user
        $stmt = $pdo->prepare("SELECT nama, email, role FROM pengguna WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $akun = $stmt->fetch();

        if ($akun) {
            $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // hapus kode lama, simpan kode baru (di-hash)
            $pdo->prepare("DELETE FROM password_resets WHERE email = :email")->execute([':email' => $email]);
            $pdo->prepare("INSERT INTO password_resets (email, token_hash, expires_at)
                           VALUES (:email, :hash, NOW() + INTERVAL '15 minutes')")
                ->execute([':email' => $email, ':hash' => password_hash($kode, PASSWORD_DEFAULT)]);

            kirimKodeReset($akun['email'], $akun['nama'], $akun['role'], $kode);
        }

        // Pesan sama baik email ada maupun tidak (supaya email tidak bisa ditebak)
        $_SESSION['reset_email'] = $email;
        header('Location: reset_password.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa Password</title>
<style>
    *{box-sizing:border-box}
    body{font-family:Arial,sans-serif;background:#f1f5f9;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0}
    .card{background:#fff;padding:32px;border-radius:12px;width:100%;max-width:400px;box-shadow:0 4px 16px rgba(0,0,0,.08)}
    h2{margin-top:0}
    label{display:block;margin:16px 0 6px;font-weight:bold;font-size:14px}
    input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
    button{width:100%;margin-top:20px;padding:12px;background:#16a34a;color:#fff;border:0;border-radius:8px;font-size:15px;cursor:pointer}
    button:hover{background:#15803d}
    .alert{padding:10px 12px;border-radius:8px;margin-bottom:12px;font-size:14px}
    .error{background:#fee2e2;color:#b91c1c}
    .link{text-align:center;margin-top:16px;font-size:14px}
    a{color:#16a34a;text-decoration:none}
</style>
</head>
<body>
<div class="card">
    <h2>Lupa Password</h2>
    <p style="font-size:14px;color:#555">Masukkan email akunmu. Kami akan mengirim kode 6 digit untuk reset password.</p>

    <?php if ($pesan): ?>
        <div class="alert <?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="nama@email.com" required>
        <button type="submit">Kirim Kode</button>
    </form>
    <div class="link"><a href="login.php">&larr; Kembali ke login</a></div>
</div>
</body>
</html>