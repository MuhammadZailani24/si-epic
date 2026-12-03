<?php
// =========================================================================
// KONFIGURASI PENGIRIMAN EMAIL OTP VIA GMAIL SMTP
// =========================================================================
// 1. Aktifkan Verifikasi 2 Langkah (2-Step Verification) di Akun Google pengirim.
// 2. Buat Sandi Aplikasi (App Password) di: https://myaccount.google.com/apppasswords
// 3. Masukkan alamat Gmail dan 16 karakter App Password di bawah ini:

if (!defined('SMTP_GMAIL_USER')) {
    define('SMTP_GMAIL_USER', 'timker4bkkbjm@gmail.com');       // Gmail pengirim
}
if (!defined('SMTP_GMAIL_PASS')) {
    define('SMTP_GMAIL_PASS', 'vngn iiju uwao wltx');          // 16 digit App Password Gmail
}
if (!defined('SMTP_SENDER_NAME')) {
    define('SMTP_SENDER_NAME', 'SI-EPIC BKK Banjarmasin');
}

// Muat juga file notifikasi aktivasi akun agar selalu tersedia
$mail_notif_path = __DIR__ . '/mail_notif.php';
if (file_exists($mail_notif_path)) {
    include_once $mail_notif_path;
}

/**
 * Mengirim email HTML berisi Kode OTP ke Gmail penerima via SMTP SSL (Port 465)
 */
if (!function_exists('kirimEmailOTP')) {
    function kirimEmailOTP($tujuan_email, $nama_fasyankes, $kode_otp) {
        $smtp_host = 'ssl://smtp.gmail.com';
        $smtp_port = 465;
        $smtp_user = trim(SMTP_GMAIL_USER);
        $smtp_pass = str_replace(' ', '', trim(SMTP_GMAIL_PASS));
        $from_name = SMTP_SENDER_NAME;

        if (empty($smtp_user) || $smtp_user === 'emailanda@gmail.com' || empty($smtp_pass) || $smtp_pass === 'xxxx xxxx xxxx xxxx') {
            return [
                'status' => false,
                'pesan'  => 'Konfigurasi Gmail SMTP belum diisi pada file config/mail_config.php.'
            ];
        }

        $subject = "Kode OTP Pemulihan Akun SI-EPIC: $kode_otp";
        $html_body = "
        <div style='font-family: Arial, sans-serif; max-width: 520px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;'>
            <div style='background: #0d9488; color: #ffffff; padding: 20px; text-align: center;'>
                <h2 style='margin: 0; letter-spacing: 1px;'>SI-EPIC BKK BANJARMASIN</h2>
                <p style='margin: 5px 0 0 0; font-size: 13px;'>Sistem Informasi Electronic Pelayanan Vaksinasi Dan ICV Clinic</p>
            </div>
            <div style='padding: 25px; color: #1e293b; line-height: 1.6;'>
                <p>Halo <strong>" . htmlspecialchars($nama_fasyankes) . "</strong>,</p>
                <p>Kami menerima permintaan pemulihan akun / reset password untuk akun SI-EPIC Anda. Gunakan kode OTP berikut untuk melanjutkan:</p>
                <div style='background: #f0fdf4; border: 2px dashed #10b981; border-radius: 8px; padding: 16px; text-align: center; margin: 20px 0;'>
                    <span style='font-size: 32px; font-weight: 800; letter-spacing: 6px; color: #065f46;'>$kode_otp</span>
                </div>
                <p style='font-size: 13px; color: #64748b;'>Kode OTP ini bersifat rahasia dan hanya berlaku selama <strong>5 menit</strong>. Abaikan email ini jika Anda tidak merasa melakukan permintaan reset password.</p>
            </div>
            <div style='background: #f8fafc; padding: 12px 20px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0;'>
                &copy; " . date('Y') . " Balai Kekarantinaan Kesehatan Kelas I Banjarmasin
            </div>
        </div>";

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]
        ]);

        $socket = @stream_socket_client("$smtp_host:$smtp_port", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return [
                'status' => false,
                'pesan'  => "Gagal terhubung ke server Gmail SMTP ($errstr)."
            ];
        }

        $bacaRespon = function($sock) {
            $respon = '';
            while ($line = fgets($sock, 515)) {
                $respon .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $respon;
        };

        $kirimPerintah = function($sock, $cmd) use ($bacaRespon) {
            fwrite($sock, $cmd . "\r\n");
            return $bacaRespon($sock);
        };

        $res = $bacaRespon($socket);
        if (substr($res, 0, 3) !== '220') {
            fclose($socket);
            return ['status' => false, 'pesan' => 'Server SMTP tidak merespons (220).'];
        }

        $kirimPerintah($socket, "EHLO localhost");
        $res_auth = $kirimPerintah($socket, "AUTH LOGIN");
        if (substr($res_auth, 0, 3) !== '334') {
            fclose($socket);
            return ['status' => false, 'pesan' => 'Gagal memulai autentikasi SMTP.'];
        }

        $kirimPerintah($socket, base64_encode($smtp_user));
        $res_pass = $kirimPerintah($socket, base64_encode($smtp_pass));
        if (substr($res_pass, 0, 3) !== '235') {
            fclose($socket);
            return ['status' => false, 'pesan' => 'Login Gmail SMTP gagal. Periksa Email dan App Password pada config/mail_config.php.'];
        }

        $kirimPerintah($socket, "MAIL FROM:<$smtp_user>");
        $res_rcpt = $kirimPerintah($socket, "RCPT TO:<$tujuan_email>");
        if (substr($res_rcpt, 0, 3) !== '250') {
            fclose($socket);
            return ['status' => false, 'pesan' => 'Alamat email tujuan ditolak oleh server SMTP.'];
        }

        $kirimPerintah($socket, "DATA");

        $encoded_from    = "=?UTF-8?B?" . base64_encode($from_name) . "?=";
        $encoded_subject = "=?UTF-8?B?" . base64_encode($subject) . "?=";

        $headers  = "Date: " . date('r') . "\r\n";
        $headers .= "From: $encoded_from <$smtp_user>\r\n";
        $headers .= "To: <$tujuan_email>\r\n";
        $headers .= "Subject: $encoded_subject\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: 8bit\r\n";

        // Escape baris yang diawali tanda titik sesuai standar RFC SMTP
        $safe_body = preg_replace('/^\./m', '..', $html_body);

        $res_send = $kirimPerintah($socket, $headers . "\r\n" . $safe_body . "\r\n.");
        $kirimPerintah($socket, "QUIT");
        fclose($socket);

        if (substr($res_send, 0, 3) === '250') {
            return ['status' => true, 'pesan' => 'Kode OTP berhasil dikirim ke Gmail Anda.'];
        }

        return ['status' => false, 'pesan' => 'Gagal mengirim email OTP.'];
    }
}
?>