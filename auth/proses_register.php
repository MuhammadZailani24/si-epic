<?php
include __DIR__ . '/../config/koneksi.php';
include_once __DIR__ . '/../config/wa_fonnte.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Input dari form
    $no_surat_izin = trim($_POST['no_surat_izin']);
    $nama_pimpinan = trim($_POST['nama_pimpinan']);
    $id_kabupaten  = filter_var($_POST['id_kabupaten'], FILTER_VALIDATE_INT);
    $username      = trim($_POST['username']);
    $password_raw  = $_POST['password'];

    if (empty($no_surat_izin) || empty($username) || empty($password_raw) || !$id_kabupaten) {
        header("Location: register.php?pesan=gagal_validasi");
        exit;
    }

    // =========================================================================
    // AUTO-PATCH: Pastikan tabel fasyankes memiliki kolom 'email'
    // =========================================================================
    $cek_col_faskes = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'email'");
    if ($cek_col_faskes && mysqli_num_rows($cek_col_faskes) == 0) {
        mysqli_query($koneksi, "ALTER TABLE fasyankes ADD COLUMN email VARCHAR(150) NULL AFTER nama_pimpinan");
    }

    // =========================================================================
    // PROTEKSI BACKEND OTOMATIS: TARIK DATA (Mencegah manipulasi Inspect Element)
    // =========================================================================
    $stmt_cek_izin = mysqli_prepare($koneksi, "SELECT nama_instansi, kontak, masa_kadaluarsa_izin 
                                               FROM pengajuan_izin_baru 
                                               WHERE TRIM(nomor_surat_izin) = ? AND status_pengajuan = 'diterima' LIMIT 1");
    mysqli_stmt_bind_param($stmt_cek_izin, "s", $no_surat_izin);
    mysqli_stmt_execute($stmt_cek_izin);
    $result_izin = mysqli_stmt_get_result($stmt_cek_izin);
    
    if (mysqli_num_rows($result_izin) == 0) {
        header("Location: register.php?pesan=izin_tidak_valid");
        exit;
    }
    
    // Tarik nama fasyankes, email (dari kolom kontak), dan masa kadaluarsa murni dari database
    $data_admin        = mysqli_fetch_assoc($result_izin);
    $nama_fasyankes    = $data_admin['nama_instansi'];
    $kontak_db         = trim((string)($data_admin['kontak'] ?? ''));
    $email_fasyankes   = filter_var($kontak_db, FILTER_VALIDATE_EMAIL) ? $kontak_db : trim($_POST['email'] ?? '');
    $masa_berlaku_izin = $data_admin['masa_kadaluarsa_izin'];
    
    mysqli_stmt_close($stmt_cek_izin);

    // Ambil nama Kabupaten/Kota untuk informasi di notifikasi WA Petugas
    $nama_kabupaten = '-';
    $stmt_kab = mysqli_prepare($koneksi, "SELECT nama_kabupaten FROM kabupaten_kota WHERE id_kabupaten = ? LIMIT 1");
    if ($stmt_kab) {
        mysqli_stmt_bind_param($stmt_kab, "i", $id_kabupaten);
        mysqli_stmt_execute($stmt_kab);
        $res_kab = mysqli_stmt_get_result($stmt_kab);
        if ($res_kab && mysqli_num_rows($res_kab) > 0) {
            $row_kab = mysqli_fetch_assoc($res_kab);
            $nama_kabupaten = $row_kab['nama_kabupaten'];
        }
        mysqli_stmt_close($stmt_kab);
    }

    // =========================================================================
    // CEK USERNAME GANDA
    // =========================================================================
    $stmt_check = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt_check, "s", $username);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        header("Location: register.php?pesan=username_sudah_ada");
        exit;
    }
    mysqli_stmt_close($stmt_check);

    $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

    // =========================================================================
    // EKSEKUSI PENYIMPANAN
    // =========================================================================
    mysqli_begin_transaction($koneksi);
    try {
        $stmt_user = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, status_akun) VALUES (?, ?, 'fasyankes', 'aktif')");
        mysqli_stmt_bind_param($stmt_user, "ss", $username, $password_hashed);
        mysqli_stmt_execute($stmt_user);
        $id_user_baru = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt_user);

        // Simpan Data Profil Fasyankes beserta email
        $stmt_faskes = mysqli_prepare($koneksi, "INSERT INTO fasyankes (id_user, id_kabupaten, nama_fasyankes, nama_pimpinan, email, no_surat_izin, masa_berlaku_izin, status_aktif) VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu_verifikasi')");
        mysqli_stmt_bind_param($stmt_faskes, "iisssss", $id_user_baru, $id_kabupaten, $nama_fasyankes, $nama_pimpinan, $email_fasyankes, $no_surat_izin, $masa_berlaku_izin);
        mysqli_stmt_execute($stmt_faskes);
        mysqli_stmt_close($stmt_faskes);

        mysqli_commit($koneksi);

        // =====================================================================
        // KIRIM NOTIFIKASI WA KE GRUP PETUGAS (FONNTE ANTI-SPAM)
        // =====================================================================
        $jam_wita = date('d M Y, H:i') . ' WITA';
        $email_tampil = !empty($email_fasyankes) ? $email_fasyankes : '-';

        $pesan_wa = "*[PERMINTAAN DAFTAR AKUN BARU]*\n\n"
                  . "Nama Fasyankes : *{$nama_fasyankes}*\n"
                  . "Kabupaten/Kota : {$nama_kabupaten}\n"
                  . "Nama Pimpinan : {$nama_pimpinan}\n"
                  . "No. Surat Izin : {$no_surat_izin}\n"
                  . "Username : {$username}\n"
                  . "Email Gmail : {$email_tampil}\n"
                  . "Waktu Daftar : {$jam_wita}\n\n"
                  . "Mohon petugas segera melakukan verifikasi & aktivasi akun melalui Dashboard Admin.";

        if (function_exists('kirimNotifWAGrup')) {
            kirimNotifWAGrup($pesan_wa);
        }

        header("Location: login.php?pesan=registrasi_berhasil");
        exit;

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        header("Location: register.php?pesan=gagal");
        exit;
    }
} else {
    header("Location: register.php");
    exit;
}
?>