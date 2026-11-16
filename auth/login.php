<?php
session_start();
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'super_admin' || $_SESSION['role'] == 'admin') {
        header("Location: ../dashboard_admin/index.php");
    } else {
        header("Location: ../dashboard_fasyankes/index.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SI-EPIC BKK Banjarmasin</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="stylesheet" href="../assets/css/style_landing.css">
    <link rel="stylesheet" href="../assets/css/style_auth.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h2>SI-<span>EPIC</span></h2>
            <p>Silakan masuk menggunakan akun terdaftar</p>
        </div>

        <?php if(isset($_GET['pesan'])): ?>
            <?php if($_GET['pesan'] == 'gagal'): ?>
                <div class="alert-error">Username atau Password salah!</div>
                
            <?php elseif($_GET['pesan'] == 'dibekukan'): ?>
                <div style="background-color: #ffebee; color: #c62828; padding: 15px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; border: 1px solid #ef5350;">
                    <strong>AKUN ANDA DIBEKUKAN / DINONAKTIFKAN!</strong><br><br>
                    <span style="color: #424242;">Alasan Penonaktifan:</span><br>
                    <span style="font-weight: bold; font-style: italic;">
                        "<?php echo isset($_GET['alasan']) ? htmlspecialchars(urldecode($_GET['alasan'])) : 'Tidak ada alasan spesifik'; ?>"
                    </span><br><br>
                    Hubungi Super Admin BKK untuk informasi lebih lanjut.
                </div>
                
            <?php elseif($_GET['pesan'] == 'registrasi_berhasil'): ?>
                <div style="background-color: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">
                    Registrasi berhasil! Akun Anda sedang menunggu verifikasi Admin.
                </div>

            <?php elseif($_GET['pesan'] == 'reset_berhasil'): ?>
                <div style="background-color: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600; border: 1px solid #a5d6a7;">
                    Password akun berhasil diperbarui! Silakan masuk menggunakan username dan password baru Anda.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>
            
            <div style="text-align: right; margin-top: -10px; margin-bottom: 18px; font-size: 13px;">
                <a href="lupa_akun.php" style="color: #0d9488; font-weight: 600; text-decoration: none;">Lupa Username / Password?</a>
            </div>

            <button type="submit" class="btn-submit">Masuk Sistem</button>
        </form>

        <div class="auth-footer">
            <p>Belum punya akun Fasyankes? <a href="register.php">Daftar di sini</a></p>
            <p style="margin-top: 10px;"><a href="../index.php">&larr; Kembali ke Beranda Utama</a></p>
        </div>
    </div>
</div>
</body>
</html>