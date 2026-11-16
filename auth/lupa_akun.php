<?php
session_start();
include __DIR__ . '/../config/koneksi.php';

$mail_config_path = __DIR__ . '/../config/mail_config.php';
if (file_exists($mail_config_path)) {
    include $mail_config_path;
}

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'super_admin' || $_SESSION['role'] == 'admin') {
        header("Location: ../dashboard_admin/index.php");
    } else {
        header("Location: ../dashboard_fasyankes/index.php");
    }
    exit;
}

// Pastikan kolom email ada di tabel fasyankes
$cek_col_faskes = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'email'");
if ($cek_col_faskes && mysqli_num_rows($cek_col_faskes) == 0) {
    mysqli_query($koneksi, "ALTER TABLE fasyankes ADD COLUMN email VARCHAR(150) NULL AFTER nama_pimpinan");
}

// Helper cari data akun berdasarkan email (cek fasyankes.email, lalu fallback ke pengajuan_izin_baru.kontak)
function cariAkunByEmail($koneksi, $email) {
    $stmt = mysqli_prepare($koneksi, "SELECT u.id_user, u.username, f.id_fasyankes, f.nama_fasyankes, f.nama_pimpinan, f.email 
                                      FROM fasyankes f 
                                      JOIN users u ON f.id_user = u.id_user 
                                      WHERE LOWER(TRIM(f.email)) = LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $data = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
        return $data;
    }
    mysqli_stmt_close($stmt);

    // Fallback: cari dari kolom 'kontak' pada tabel pengajuan_izin_baru
    $stmt2 = mysqli_prepare($koneksi, "SELECT u.id_user, u.username, f.id_fasyankes, f.nama_fasyankes, f.nama_pimpinan, TRIM(p.kontak) AS email 
                                       FROM fasyankes f 
                                       JOIN users u ON f.id_user = u.id_user 
                                       JOIN pengajuan_izin_baru p ON TRIM(f.no_surat_izin) = TRIM(p.nomor_surat_izin)
                                       WHERE LOWER(TRIM(p.kontak)) = LOWER(?) LIMIT 1");
    mysqli_stmt_bind_param($stmt2, "s", $email);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);
    if ($res2 && mysqli_num_rows($res2) > 0) {
        $data2 = mysqli_fetch_assoc($res2);
        mysqli_stmt_close($stmt2);
        // Sinkronkan email ke tabel fasyankes
        $id_f = intval($data2['id_fasyankes']);
        $em_esc = mysqli_real_escape_string($koneksi, $data2['email']);
        mysqli_query($koneksi, "UPDATE fasyankes SET email = '$em_esc' WHERE id_fasyankes = '$id_f'");
        return $data2;
    }
    mysqli_stmt_close($stmt2);

    return null;
}

// =========================================================================
// 1. BLOK AJAX: CEK AKUN BERDASARKAN EMAIL TERDAFTAR
// =========================================================================
if (isset($_GET['aksi']) && $_GET['aksi'] == 'cek_akun') {
    header('Content-Type: application/json');
    $email = trim($_GET['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'invalid', 'pesan' => 'Format email tidak valid.']);
        exit;
    }

    $data = cariAkunByEmail($koneksi, $email);
    if ($data) {
        echo json_encode([
            'status' => 'valid',
            'pesan'  => '✅ Email terdaftar ditemukan! Silakan kirim kode OTP ke Gmail Anda.',
            'data'   => [
                'nama_fasyankes' => $data['nama_fasyankes'],
                'nama_pimpinan'  => $data['nama_pimpinan'],
                'email'          => $data['email'],
                'username'       => $data['username']
            ]
        ]);
    } else {
        echo json_encode([
            'status' => 'invalid',
            'pesan'  => '❌ Email tidak ditemukan atau belum terdaftar pada akun manapun.'
        ]);
    }
    exit;
}

// =========================================================================
// 2. BLOK AJAX: KIRIM KODE OTP KE GMAIL TERKAIT
// =========================================================================
if (isset($_POST['aksi']) && $_POST['aksi'] == 'kirim_otp') {
    header('Content-Type: application/json');

    if (!function_exists('kirimEmailOTP')) {
        echo json_encode([
            'status' => 'error',
            'pesan'  => 'File config/mail_config.php belum ditemukan. Pastikan file sudah dibuat di folder config/.'
        ]);
        exit;
    }

    $email = trim($_POST['email'] ?? '');

    $akun = cariAkunByEmail($koneksi, $email);
    if (!$akun) {
        echo json_encode(['status' => 'error', 'pesan' => 'Email tidak terdaftar dalam sistem.']);
        exit;
    }

    // Batasi jeda pengiriman ulang OTP minimal 30 detik
    if (isset($_SESSION['reset_otp']['last_sent']) && (time() - $_SESSION['reset_otp']['last_sent']) < 30) {
        $sisa = 30 - (time() - $_SESSION['reset_otp']['last_sent']);
        echo json_encode(['status' => 'error', 'pesan' => "Tunggu $sisa detik sebelum mengirim ulang kode OTP."]);
        exit;
    }

    $kode_otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $kirim = kirimEmailOTP($akun['email'], $akun['nama_fasyankes'], $kode_otp);

    if ($kirim['status']) {
        $_SESSION['reset_otp'] = [
            'id_user'    => $akun['id_user'],
            'email'      => strtolower(trim($akun['email'])),
            'kode_hash'  => password_hash($kode_otp, PASSWORD_DEFAULT),
            'expires_at' => time() + 300, // Berlaku 5 menit
            'last_sent'  => time(),
            'verified'   => false
        ];
        echo json_encode([
            'status' => 'ok',
            'pesan'  => '📩 Kode OTP 6 digit telah dikirim ke Gmail (' . $akun['email'] . '). Periksa Kotak Masuk atau folder Spam.'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'pesan'  => '❌ ' . $kirim['pesan']
        ]);
    }
    exit;
}

// =========================================================================
// 3. BLOK AJAX: VERIFIKASI KODE OTP DARI GMAIL
// =========================================================================
if (isset($_POST['aksi']) && $_POST['aksi'] == 'verifikasi_otp') {
    header('Content-Type: application/json');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $kode_otp = trim($_POST['kode_otp'] ?? '');

    if (!isset($_SESSION['reset_otp'])) {
        echo json_encode(['status' => 'error', 'pesan' => 'Silakan klik tombol Kirim Kode OTP terlebih dahulu.']);
        exit;
    }

    $sesi = $_SESSION['reset_otp'];
    if ($sesi['email'] !== $email) {
        echo json_encode(['status' => 'error', 'pesan' => 'Email tidak sesuai dengan permintaan OTP.']);
        exit;
    }

    if (time() > $sesi['expires_at']) {
        unset($_SESSION['reset_otp']);
        echo json_encode(['status' => 'error', 'pesan' => 'Kode OTP sudah kedaluwarsa (lebih dari 5 menit). Silakan kirim ulang OTP.']);
        exit;
    }

    if (password_verify($kode_otp, $sesi['kode_hash'])) {
        $_SESSION['reset_otp']['verified'] = true;
        echo json_encode(['status' => 'ok', 'pesan' => '✅ Kode OTP valid! Silakan buat password baru Anda di bawah ini.']);
    } else {
        echo json_encode(['status' => 'error', 'pesan' => '❌ Kode OTP salah! Periksa kembali kode 6 digit di Gmail Anda.']);
    }
    exit;
}

// =========================================================================
// 4. PROSES SUBMIT RESET PASSWORD BARU
// =========================================================================
$pesan_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_akun'])) {
    $email               = strtolower(trim($_POST['email'] ?? ''));
    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (empty($email) || empty($password_baru) || empty($konfirmasi_password)) {
        $pesan_error = "Semua kolom wajib diisi!";
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = "Konfirmasi password baru tidak cocok!";
    } elseif (strlen($password_baru) < 5) {
        $pesan_error = "Password baru minimal terdiri dari 5 karakter!";
    } elseif (
        !isset($_SESSION['reset_otp']) ||
        empty($_SESSION['reset_otp']['verified']) ||
        $_SESSION['reset_otp']['email'] !== $email ||
        time() > $_SESSION['reset_otp']['expires_at']
    ) {
        $pesan_error = "Sesi verifikasi OTP tidak valid atau telah kedaluwarsa. Silakan ulangi verifikasi OTP!";
    } else {
        $id_user_target  = intval($_SESSION['reset_otp']['id_user']);
        $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);

        $stmt_update = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_update, "si", $password_hashed, $id_user_target);

        if (mysqli_stmt_execute($stmt_update)) {
            mysqli_stmt_close($stmt_update);
            unset($_SESSION['reset_otp']);
            header("Location: login.php?pesan=reset_berhasil");
            exit;
        } else {
            $pesan_error = "Gagal memperbarui password pada database. Silakan coba lagi.";
        }
        mysqli_stmt_close($stmt_update);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Akun & Reset Password | SI-EPIC</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="stylesheet" href="../assets/css/style_landing.css">
    <link rel="stylesheet" href="../assets/css/style_auth.css">
    <style>
        .info-akun-box {
            display: none;
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            border-left: 5px solid #10b981;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 18px;
            font-size: 13.5px;
            color: #1e293b;
        }
        .info-akun-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-akun-box td {
            padding: 4px 0;
            vertical-align: top;
        }
        .info-akun-box td:first-child {
            width: 135px;
            color: #475569;
            font-weight: 600;
        }
        .username-badge {
            display: inline-block;
            background: #0d9488;
            color: #ffffff;
            padding: 2px 10px;
            border-radius: 5px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .otp-section {
            display: none;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 18px;
        }
        .btn-otp-send {
            width: 100%;
            padding: 11px;
            background: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-otp-send:hover:not(:disabled) {
            background: #0369a1;
        }
        .btn-otp-send:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .otp-verify-row {
            display: none;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
        }
        .otp-input-group {
            display: flex;
            gap: 8px;
            margin-top: 6px;
        }
        .otp-input-group input {
            flex: 1;
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 6px;
            padding: 10px;
            border: 2px solid #0284c7;
            border-radius: 8px;
        }
        .btn-otp-verify {
            padding: 10px 16px;
            background: #10b981;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-otp-verify:hover:not(:disabled) {
            background: #059669;
        }
        .input-disabled {
            background-color: #f1f5f9 !important;
            cursor: not-allowed;
        }
    </style>
</head>
<body>

<div class="auth-container" style="padding: 40px 20px;">
    <div class="auth-card" style="max-width: 520px;">
        <div class="auth-header">
            <h2>SI-<span>EPIC</span></h2>
            <p>Pemulihan Akun & Reset Password Fasyankes</p>
        </div>

        <?php if (!empty($pesan_error)): ?>
            <div class="alert-error" style="background-color: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">
                <?php echo htmlspecialchars($pesan_error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" id="form_lupa_akun">
            <!-- Input Syarat Utama: Email Terdaftar -->
            <div class="form-group">
                <label style="color: #047857; font-weight: 700;">Masukkan Email / Gmail Terdaftar Fasyankes *</label>
                <input type="email" name="email" id="email_akun" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       placeholder="Contoh: klinikanda@gmail.com" 
                       style="border: 2px solid #10b981;">
                <div id="status_msg" style="min-height: 20px; margin-top: 6px;"></div>
            </div>

            <!-- Box Info Akun yang Ditemukan (Menampilkan Data & Username) -->
            <div class="info-akun-box" id="info_akun_box">
                <div style="font-weight: 700; color: #065f46; margin-bottom: 8px; border-bottom: 1px dashed #a7f3d0; padding-bottom: 5px;">
                    Detail Akun Terdaftar
                </div>
                <table>
                    <tr>
                        <td>Nama Fasyankes</td>
                        <td>: <strong id="disp_faskes">-</strong></td>
                    </tr>
                    <tr>
                        <td>Nama Pimpinan</td>
                        <td>: <span id="disp_pimpinan">-</span></td>
                    </tr>
                    <tr>
                        <td>Email Gmail</td>
                        <td>: <span id="disp_email">-</span></td>
                    </tr>
                    <tr>
                        <td>Username Anda</td>
                        <td>: <span class="username-badge" id="disp_username">-</span></td>
                    </tr>
                </table>
            </div>

            <!-- Bagian Kirim & Verifikasi Kode OTP Gmail -->
            <div class="otp-section" id="otp_section">
                <button type="button" id="btn_kirim_otp" class="btn-otp-send">
                    📩 Kirim Kode OTP ke Gmail Terkait
                </button>
                <div id="otp_send_msg" style="margin-top: 8px; font-size: 13px;"></div>

                <div class="otp-verify-row" id="otp_verify_row">
                    <label style="font-size: 13px; font-weight: 700; color: #1e293b;">Masukkan 6 Digit Kode OTP dari Gmail:</label>
                    <div class="otp-input-group">
                        <input type="text" id="input_kode_otp" maxlength="6" inputmode="numeric" placeholder="000000">
                        <button type="button" id="btn_verifikasi_otp" class="btn-otp-verify">Verifikasi OTP</button>
                    </div>
                    <div id="otp_verify_msg" style="margin-top: 6px; font-size: 13px;"></div>
                </div>
            </div>

            <hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 18px 0;">

            <!-- Input Password Baru (Terbuka hanya setelah OTP valid) -->
            <div class="form-group">
                <label>Password Baru *</label>
                <input type="password" name="password_baru" id="password_baru" required disabled class="input-disabled" placeholder="Masukkan password baru (minimal 5 karakter)">
            </div>

            <div class="form-group">
                <label>Konfirmasi Password Baru *</label>
                <input type="password" name="konfirmasi_password" id="konfirmasi_password" required disabled class="input-disabled" placeholder="Ulangi password baru">
            </div>

            <div style="margin-bottom: 18px; display: flex; align-items: center; gap: 8px; font-size: 13px; color: #475569;">
                <input type="checkbox" id="toggle_pass" disabled style="width: auto; cursor: pointer;">
                <label for="toggle_pass" style="margin: 0; cursor: pointer; font-weight: normal;">Tampilkan password</label>
            </div>

            <button type="submit" name="reset_akun" id="btn_submit_reset" class="btn-submit" style="opacity: 0.5; cursor: not-allowed;" disabled>
                Simpan Password Baru
            </button>
        </form>

        <div class="auth-footer">
            <p>Sudah ingat akun Anda? <a href="login.php">Kembali ke Login</a></p>
            <p style="margin-top: 10px;"><a href="../index.php">&larr; Kembali ke Beranda Utama</a></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const emailInput    = document.getElementById('email_akun');
    const statusMsg     = document.getElementById('status_msg');
    const infoBox       = document.getElementById('info_akun_box');
    const dispFaskes    = document.getElementById('disp_faskes');
    const dispPimpinan  = document.getElementById('disp_pimpinan');
    const dispEmail     = document.getElementById('disp_email');
    const dispUsername  = document.getElementById('disp_username');

    const otpSection    = document.getElementById('otp_section');
    const btnKirimOtp   = document.getElementById('btn_kirim_otp');
    const otpSendMsg    = document.getElementById('otp_send_msg');
    const otpVerifyRow  = document.getElementById('otp_verify_row');
    const inputKodeOtp  = document.getElementById('input_kode_otp');
    const btnVerifOtp   = document.getElementById('btn_verifikasi_otp');
    const otpVerifyMsg  = document.getElementById('otp_verify_msg');

    const passBaruInput = document.getElementById('password_baru');
    const passKonfInput = document.getElementById('konfirmasi_password');
    const togglePass    = document.getElementById('toggle_pass');
    const btnSubmit     = document.getElementById('btn_submit_reset');

    let countdownTimer = null;

    function cekEmailAkun() {
        const email = emailInput.value.trim();

        if (email.length > 5 && email.includes('@')) {
            statusMsg.innerHTML = '<span style="color:#f59e0b; font-size: 13px; font-weight: bold;">⏳ Memeriksa email pada database...</span>';

            fetch(`lupa_akun.php?aksi=cek_akun&email=${encodeURIComponent(email)}`)
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'valid') {
                        statusMsg.innerHTML = `<span style="color:#10b981; font-size: 13.5px; font-weight: bold;">${res.pesan}</span>`;
                        
                        dispFaskes.textContent   = res.data.nama_fasyankes;
                        dispPimpinan.textContent = res.data.nama_pimpinan;
                        dispEmail.textContent    = res.data.email;
                        dispUsername.textContent = res.data.username;
                        
                        infoBox.style.display    = 'block';
                        otpSection.style.display = 'block';
                    } else {
                        statusMsg.innerHTML = `<span style="color:#ef4444; font-size: 13.5px; font-weight: bold;">${res.pesan}</span>`;
                        resetSemuaState();
                    }
                })
                .catch(() => {
                    statusMsg.innerHTML = '<span style="color:#ef4444; font-size: 13px;">Terjadi kesalahan koneksi ke server.</span>';
                    resetSemuaState();
                });
        } else {
            statusMsg.innerHTML = '';
            resetSemuaState();
        }
    }

    // Kirim Kode OTP ke Gmail
    btnKirimOtp.addEventListener('click', function() {
        const email = emailInput.value.trim();
        if (!email) return;

        btnKirimOtp.disabled = true;
        btnKirimOtp.textContent = '⏳ Mengirim Kode OTP ke Gmail...';
        otpSendMsg.innerHTML = '';

        const formData = new FormData();
        formData.append('aksi', 'kirim_otp');
        formData.append('email', email);

        fetch('lupa_akun.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'ok') {
                otpSendMsg.innerHTML = `<span style="color:#047857; font-weight:600;">${res.pesan}</span>`;
                otpVerifyRow.style.display = 'block';
                inputKodeOtp.value = '';
                inputKodeOtp.disabled = false;
                btnVerifOtp.disabled = false;
                inputKodeOtp.focus();
                mulaiHitungMundur(30);
            } else {
                otpSendMsg.innerHTML = `<span style="color:#dc2626; font-weight:600;">${res.pesan}</span>`;
                btnKirimOtp.disabled = false;
                btnKirimOtp.textContent = '📩 Kirim Kode OTP ke Gmail Terkait';
            }
        })
        .catch(() => {
            otpSendMsg.innerHTML = '<span style="color:#dc2626; font-weight:600;">Gagal menghubungi server pengiriman OTP.</span>';
            btnKirimOtp.disabled = false;
            btnKirimOtp.textContent = '📩 Kirim Kode OTP ke Gmail Terkait';
        });
    });

    function mulaiHitungMundur(detik) {
        clearInterval(countdownTimer);
        let sisa = detik;
        btnKirimOtp.disabled = true;
        btnKirimOtp.textContent = `Kirim Ulang OTP (${sisa}d)`;

        countdownTimer = setInterval(() => {
            sisa--;
            if (sisa <= 0) {
                clearInterval(countdownTimer);
                btnKirimOtp.disabled = false;
                btnKirimOtp.textContent = '🔄 Kirim Ulang Kode OTP ke Gmail';
            } else {
                btnKirimOtp.textContent = `Kirim Ulang OTP (${sisa}d)`;
            }
        }, 1000);
    }

    // Verifikasi Kode OTP
    btnVerifOtp.addEventListener('click', function() {
        const email   = emailInput.value.trim();
        const kodeOtp = inputKodeOtp.value.trim();

        if (kodeOtp.length !== 6) {
            otpVerifyMsg.innerHTML = '<span style="color:#dc2626; font-weight:600;">Masukkan 6 digit kode OTP dari Gmail Anda.</span>';
            return;
        }

        btnVerifOtp.disabled = true;
        btnVerifOtp.textContent = 'Memeriksa...';

        const formData = new FormData();
        formData.append('aksi', 'verifikasi_otp');
        formData.append('email', email);
        formData.append('kode_otp', kodeOtp);

        fetch('lupa_akun.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'ok') {
                otpVerifyMsg.innerHTML = `<span style="color:#10b981; font-weight:700;">${res.pesan}</span>`;
                inputKodeOtp.disabled = true;
                btnVerifOtp.textContent = 'Terverifikasi ✓';
                aktifkanFormPassword(true);
            } else {
                otpVerifyMsg.innerHTML = `<span style="color:#dc2626; font-weight:600;">${res.pesan}</span>`;
                btnVerifOtp.disabled = false;
                btnVerifOtp.textContent = 'Verifikasi OTP';
                aktifkanFormPassword(false);
            }
        })
        .catch(() => {
            otpVerifyMsg.innerHTML = '<span style="color:#dc2626; font-weight:600;">Terjadi kesalahan saat memverifikasi OTP.</span>';
            btnVerifOtp.disabled = false;
            btnVerifOtp.textContent = 'Verifikasi OTP';
        });
    });

    function aktifkanFormPassword(aktif) {
        if (aktif) {
            passBaruInput.disabled = false;
            passKonfInput.disabled = false;
            togglePass.disabled    = false;
            passBaruInput.classList.remove('input-disabled');
            passKonfInput.classList.remove('input-disabled');

            btnSubmit.disabled      = false;
            btnSubmit.style.opacity = '1';
            btnSubmit.style.cursor  = 'pointer';
        } else {
            passBaruInput.value    = '';
            passKonfInput.value    = '';
            passBaruInput.disabled = true;
            passKonfInput.disabled = true;
            togglePass.disabled    = true;
            togglePass.checked     = false;
            passBaruInput.type     = 'password';
            passKonfInput.type     = 'password';
            passBaruInput.classList.add('input-disabled');
            passKonfInput.classList.add('input-disabled');

            btnSubmit.disabled      = true;
            btnSubmit.style.opacity = '0.5';
            btnSubmit.style.cursor  = 'not-allowed';
        }
    }

    function resetSemuaState() {
        clearInterval(countdownTimer);
        infoBox.style.display      = 'none';
        otpSection.style.display   = 'none';
        otpVerifyRow.style.display = 'none';
        otpSendMsg.innerHTML       = '';
        otpVerifyMsg.innerHTML     = '';
        inputKodeOtp.value         = '';
        inputKodeOtp.disabled      = false;
        btnKirimOtp.disabled       = false;
        btnKirimOtp.textContent    = '📩 Kirim Kode OTP ke Gmail Terkait';
        btnVerifOtp.disabled       = false;
        btnVerifOtp.textContent    = 'Verifikasi OTP';
        aktifkanFormPassword(false);
    }

    togglePass.addEventListener('change', function() {
        const tipe = this.checked ? 'text' : 'password';
        passBaruInput.type = tipe;
        passKonfInput.type = tipe;
    });

    let typingTimer;
    emailInput.addEventListener('input', function() {
        clearTimeout(typingTimer);
        resetSemuaState();
        typingTimer = setTimeout(cekEmailAkun, 600);
    });

    if (emailInput.value.trim().length > 5) {
        cekEmailAkun();
    }
});
</script>

</body>
</html>