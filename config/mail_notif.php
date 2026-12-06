<?php
// config/mail_notif.php

/**
 * Mengirim notifikasi email ke Gmail Fasyankes saat akun disetujui & diaktifkan Admin.
 * Menggunakan koneksi SMTP SSL Gmail langsung (tanpa perlu Composer/PHPMailer).
 */
if (!function_exists('kirimNotifEmailAktif')) {
    function kirimNotifEmailAktif($email_tujuan, $nama_fasyankes, $username_login = '', $catatan_admin = '') {
        $gmail_pengirim = "timker4bkkbjm@gmail.com";     // Gmail pengirim sistem
        $app_password   = "vngn iiju uwao wltx";          // 16-digit App Password Gmail
        $nama_pengirim  = "SI-EPIC BKK BANJARMASIN";
        $url_login      = "http://localhost/sistem_fasyankes/login.php"; // Sesuaikan dengan URL login aplikasi Anda

        $email_tujuan = trim($email_tujuan);
        if (!filter_var($email_tujuan, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (empty($gmail_pengirim) || $gmail_pengirim === "emailpetugasbkk@gmail.com") {
            return false;
        }

        $subjek = "Akun Fasyankes Telah Disetujui & Aktif - " . $nama_fasyankes;
        $waktu_aktif = date('d F Y, H:i') . " WITA";

        $info_username = !empty($username_login)
            ? "<tr><td style='padding:8px 0; color:#64748b;'>Username Login</td><td style='padding:8px 0; font-weight:700; color:#0f172a;'>: " . htmlspecialchars($username_login) . "</td></tr>"
            : "";

        $info_catatan = !empty($catatan_admin)
            ? "<div style='background:#f8fafc; border-left:4px solid #0d9488; padding:12px 14px; margin:16px 0; font-size:13.5px; color:#334155;'><strong>Catatan Petugas:</strong><br>" . nl2br(htmlspecialchars($catatan_admin)) . "</div>"
            : "";

        $html_body = "
        <!DOCTYPE html>
        <html>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif;'>
            <table width='100%' cellpadding='0' cellspacing='0' style='padding:24px 12px;'>
                <tr>
                    <td align='center'>
                        <table width='600' cellpadding='0' cellspacing='0' style='max-width:600px; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.06);'>
                            <tr>
                                <td style='background:linear-gradient(135deg, #0d9488, #0284c7); padding:24px 28px; color:#ffffff;'>
                                    <h2 style='margin:0; font-size:20px;'>Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h2>
                                    <p style='margin: 5px 0 0 0; font-size: 13px;'>Sistem Informasi Electronic Pelayanan Vaksinasi Dan ICV Clinic</p>
                                </td>
                            </tr>
                            <tr>
                                <td style='padding:28px; color:#1e293b; font-size:14.5px; line-height:1.6;'>
                                    <p style='margin-top:0;'>Yth. Pimpinan / Admin <strong>" . htmlspecialchars($nama_fasyankes) . "</strong>,</p>
                                    <p>Selamat! Pengajuan pendaftaran dan verifikasi akun Fasyankes Anda telah <strong>DISETUJUI</strong> dan saat ini berstatus <span style='background:#dcfce7; color:#166534; padding:3px 10px; border-radius:999px; font-weight:700; font-size:12.5px;'>AKTIF</span>.</p>
                                    
                                    <table width='100%' cellpadding='0' cellspacing='0' style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px 18px; margin:18px 0; font-size:13.5px;'>
                                        <tr>
                                            <td width='38%' style='padding:8px 0; color:#64748b;'>Nama Fasyankes</td>
                                            <td style='padding:8px 0; font-weight:700; color:#0f172a;'>: " . htmlspecialchars($nama_fasyankes) . "</td>
                                        </tr>
                                        {$info_username}
                                        <tr>
                                            <td style='padding:8px 0; color:#64748b;'>Status Akun</td>
                                            <td style='padding:8px 0; font-weight:700; color:#059669;'>: Aktif (Dapat Digunakan)</td>
                                        </tr>
                                        <tr>
                                            <td style='padding:8px 0; color:#64748b;'>Waktu Aktivasi</td>
                                            <td style='padding:8px 0; color:#0f172a;'>: {$waktu_aktif}</td>
                                        </tr>
                                    </table>

                                    {$info_catatan}

                                    <p>Anda sudah dapat masuk ke dashboard fasyankes untuk mengirimkan laporan bulanan, memperbarui stok harian ICV, maupun mengajukan permohonan layanan lainnya.</p>

                                    <div style='text-align:center; margin:26px 0 10px 0;'>
                                        <a href='{$url_login}' style='background:#0d9488; color:#ffffff; text-decoration:none; padding:12px 26px; border-radius:8px; font-weight:700; font-size:14px; display:inline-block;'>Masuk ke Dashboard Fasyankes</a>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td style='background:#f8fafc; padding:16px 28px; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b; text-align:center;'>
                                    Email ini dikirim secara otomatis oleh sistem. Mohon tidak membalas langsung ke email ini.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>";

        return kirimSmtpGmailSSL($gmail_pengirim, $app_password, $nama_pengirim, $email_tujuan, $subjek, $html_body);
    }
}

/**
 * Helper internal koneksi SMTP SSL port 465 ke smtp.gmail.com
 */
if (!function_exists('kirimSmtpGmailSSL')) {
    function kirimSmtpGmailSSL($user, $pass, $fromName, $to, $subject, $htmlBody) {
        $pass_clean = str_replace(' ', '', $pass);
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]
        ]);

        $socket = @stream_socket_client("ssl://smtp.gmail.com:465", $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return false;
        }

        stream_set_timeout($socket, 10);
        $bacaResp = function() use ($socket) {
            $data = '';
            while ($str = fgets($socket, 515)) {
                $data .= $str;
                if (substr($str, 3, 1) === ' ') {
                    break;
                }
            }
            return $data;
        };

        $kirimCmd = function($cmd) use ($socket, $bacaResp) {
            fwrite($socket, $cmd . "\r\n");
            return $bacaResp();
        };

        $bacaResp(); // 220 greeting
        $kirimCmd("EHLO localhost");
        $auth = $kirimCmd("AUTH LOGIN");
        if (strpos($auth, '334') === false) {
            fclose($socket);
            return false;
        }

        $kirimCmd(base64_encode($user));
        $auth_pass = $kirimCmd(base64_encode($pass_clean));
        if (strpos($auth_pass, '235') === false) {
            fclose($socket);
            return false;
        }

        $kirimCmd("MAIL FROM:<{$user}>");
        $rcpt = $kirimCmd("RCPT TO:<{$to}>");
        if (strpos($rcpt, '250') === false) {
            fclose($socket);
            return false;
        }

        $data_cmd = $kirimCmd("DATA");
        if (strpos($data_cmd, '354') === false) {
            fclose($socket);
            return false;
        }

        $headers  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$user}>\r\n";
        $headers .= "To: <{$to}>\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: base64\r\n";

        $payload = $headers . "\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        $sent    = $kirimCmd($payload);
        $kirimCmd("QUIT");
        fclose($socket);

        return (strpos($sent, '250') !== false);
    }
}
?>