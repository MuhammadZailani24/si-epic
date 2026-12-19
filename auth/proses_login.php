<?php
session_start();
include __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// =========================================================================
// VALIDASI CAPTCHA BAHASA BANJAR (SEKALI PAKAI)
// =========================================================================
$captcha_input   = isset($_POST['captcha']) ? trim($_POST['captcha']) : '';
$captcha_session = isset($_SESSION['captcha_banjar']) ? trim($_SESSION['captcha_banjar']) : '';
unset($_SESSION['captcha_banjar']);

if ($captcha_input === '' || $captcha_session === '' || strcasecmp($captcha_input, $captcha_session) !== 0) {
    header("Location: login.php?pesan=captcha_salah");
    exit;
}

$username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
$password = $_POST['password'];

$query = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username' LIMIT 1");
if ($query && mysqli_num_rows($query) > 0) {
    $user = mysqli_fetch_assoc($query);
    
    // CEK PASSWORD
    if (password_verify($password, $user['password']) || $password === $user['password']) {
        
        $status_akun = isset($user['status_akun']) ? $user['status_akun'] : 'aktif';

        // BLOKIR LOGIN UNTUK INTERNAL BKK (SUPER ADMIN, ADMIN, ARSIPARIS) JIKA DIBEKUKAN
        // Akun Fasyankes yang dibekukan ATAU izinnya habis TETAP BISA MASUK (agar bisa akses menu Permohonan)
        if (in_array($user['role'], ['super_admin', 'admin', 'arsiparis']) && $status_akun == 'dibekukan') {
            $alasan = (isset($user['alasan_blokir']) && !empty($user['alasan_blokir'])) ? $user['alasan_blokir'] : 'Melanggar ketentuan sistem.';
            $alasan_url = urlencode($alasan);
            header("Location: login.php?pesan=dibekukan&alasan=$alasan_url");
            exit;
        }

        // CEK MASA BERLAKU IZIN FASYANKES
        $izin_habis = false;
        if ($user['role'] == 'fasyankes') {
            $id_u = intval($user['id_user']);
            $q_faskes = mysqli_query($koneksi, "SELECT id_fasyankes, masa_berlaku_izin, status_aktif FROM fasyankes WHERE id_user = '$id_u' LIMIT 1");
            if ($q_faskes && mysqli_num_rows($q_faskes) > 0) {
                $d_faskes = mysqli_fetch_assoc($q_faskes);
                $tgl_izin = $d_faskes['masa_berlaku_izin'] ?? '';
                if (epic_izin_habis($tgl_izin)) {
                    $izin_habis = true;
                    // Sinkronkan status_aktif menjadi nonaktif jika sebelumnya masih aktif
                    if ($d_faskes['status_aktif'] === 'aktif') {
                        $id_f = intval($d_faskes['id_fasyankes']);
                        mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = '".epic_status_nonaktif($koneksi)."' WHERE id_fasyankes = '$id_f' AND status_aktif='aktif' AND masa_berlaku_izin < CURDATE()");
                    }
                }
            } else {
                // Akun parsial dari kegagalan versi lama tidak mempunyai profil klinik.
                unset($_SESSION['id_user'], $_SESSION['username'], $_SESSION['role'], $_SESSION['status_akun'], $_SESSION['izin_habis']);
                header("Location: login.php?pesan=profil_belum_lengkap");
                exit;
            }
        }
        
        $_SESSION['id_user']     = $user['id_user'];
        $_SESSION['username']    = $user['username'];
        $_SESSION['role']        = $user['role'];
        $_SESSION['status_akun'] = $status_akun;
        $_SESSION['izin_habis']  = $izin_habis;

        // Redirect sesuai hak akses
        if (in_array($user['role'], ['super_admin', 'admin', 'arsiparis'])) {
            header("Location: ../dashboard_admin/index.php");
        } else {
            $pp_tracking=$_SESSION['pp_tracking_after_login']??'';
            unset($_SESSION['pp_tracking_after_login']);
            if(is_string($pp_tracking)&&preg_match('/^PP-(?:[A-F0-9]{16}|[0-9]+)$/D',$pp_tracking)){
                header('Location: ../dashboard_fasyankes/index.php?menu=permohonan&kategori=perpanjangan&tracking='.rawurlencode($pp_tracking));
            }else header("Location: ../dashboard_fasyankes/index.php");
        }
        exit;
    }
}

// Jika username atau password salah
header("Location: login.php?pesan=gagal");
exit;
?>