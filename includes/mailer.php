<?php
// Pengiriman email verifikasi. Konfigurasi SMTP diambil dari
// includes/mailer_config.local.php (salin dari mailer_config.example.php);
// tanpa berkas itu dipakai includes/mailer_config.example.php yang berisi
// placeholder — pengiriman lalu gagal dengan pesan jelas, bukan diam-diam.
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/otp.php';

function konfigurasi_mailer(): array
{
    $lokal = __DIR__ . '/mailer_config.local.php';
    return require (is_file($lokal) ? $lokal : __DIR__ . '/mailer_config.example.php');
}

// Melempar RuntimeException bila konfigurasi belum diisi atau pengiriman gagal.
// Pemanggil (proses_lupa_password.php) menangkapnya dan mengembalikan 500.
function kirim_kode_verifikasi(string $emailTujuan, string $kode): void
{
    $cfg = konfigurasi_mailer();

    if ($cfg['user'] === '' || str_starts_with($cfg['user'], 'emailkamu') || str_starts_with($cfg['pass'], 'xxxx')) {
        throw new RuntimeException('Konfigurasi SMTP belum diisi (lihat includes/mailer_config.example.php).');
    }
    if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
        throw new RuntimeException('PHPMailer belum terpasang (jalankan: composer install).');
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['user'];
        $mail->Password = $cfg['pass'];
        $mail->SMTPSecure = $cfg['secure'] === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : ($cfg['secure'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        $mail->Port = (int) $cfg['port'];
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = (int) $cfg['debug'];
        $mail->Debugoutput = 'error_log';

        $mail->setFrom($cfg['user'], $cfg['from_name']);
        $mail->addAddress($emailTujuan);

        $mail->isHTML(true);
        $mail->Subject = 'Kode Reset Password - ' . $cfg['from_name'];
        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto'>
                <h2>Reset password</h2>
                <p>Masukkan kode berikut untuk melanjutkan:</p>
                <div style='font-size:32px;letter-spacing:8px;font-weight:bold;background:#f1f5f9;
                            padding:16px;text-align:center;border-radius:8px'>" . htmlspecialchars($kode) . "</div>
                <p>Kode berlaku <b>" . (OTP_TTL / 60) . " menit</b>.</p>
                <p style='color:#888'>Abaikan email ini bila kamu tidak meminta reset password.</p>
            </div>";
        $mail->AltBody = "Kode reset password kamu: $kode (berlaku " . (OTP_TTL / 60) . " menit).";

        $mail->send();
    } catch (Throwable $e) {
        error_log('PHPMailer gagal: ' . $e->getMessage() . ' | ErrorInfo: ' . $mail->ErrorInfo);
        throw new RuntimeException('Email verifikasi gagal dikirim.', 0, $e);
    }
}
