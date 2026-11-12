<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function kirimKodeReset(string $emailTujuan, string $nama, string $role, string $kode): bool
{
    // ====== ISI BAGIAN INI ======
    $smtpHost  = 'smtp.gmail.com';
    $smtpUser  = 'emailkamu@gmail.com';      // email pengirim
    $smtpPass  = 'xxxx xxxx xxxx xxxx';      // App Password Gmail (bukan password biasa)
    $namaToko  = 'Toko Sembako A1';
    // ============================

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($smtpUser, $namaToko);
        $mail->addAddress($emailTujuan, $nama);

        $mail->isHTML(true);
        $mail->Subject = "Kode Reset Password - $namaToko";
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto'>
                <h2>Halo, " . htmlspecialchars($nama) . "</h2>
                <p>Kami menerima permintaan reset password untuk akun <b>" . htmlspecialchars($role) . "</b> kamu.</p>
                <p>Masukkan kode berikut untuk melanjutkan:</p>
                <div style='font-size:32px;letter-spacing:8px;font-weight:bold;background:#f1f5f9;
                            padding:16px;text-align:center;border-radius:8px'>$kode</div>
                <p>Kode berlaku selama <b>15 menit</b> dan hanya bisa dipakai sekali.</p>
                <p style='color:#888'>Kalau kamu tidak meminta reset password, abaikan email ini.</p>
            </div>";
        $mail->AltBody = "Kode reset password kamu: $kode (berlaku 15 menit).";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer error: ' . $mail->ErrorInfo);
        return false;
    }
}