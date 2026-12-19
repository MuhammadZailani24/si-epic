<?php
include __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/akun_fasyankes.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
    // Validasi input dasar; identitas klinik, email dan tanggal izin tetap dari database.
    $no_surat_izin = epic_akun_post($_POST,'no_surat_izin');
    $nama_pimpinan = epic_akun_post($_POST,'nama_pimpinan');
    $id_kabupaten = filter_var($_POST['id_kabupaten'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $username = epic_akun_post($_POST,'username');
    $password_raw = $_POST['password'] ?? '';
    if ($no_surat_izin === '' || $nama_pimpinan === '' || $username === '' || !is_string($password_raw) || $password_raw === '' || !$id_kabupaten) {
        header("Location: register.php?pesan=gagal_validasi");
        exit;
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

    // Satu transaksi yang sama dengan pembuatan manual, termasuk sinkronisasi tanggal legacy NAS.
    epic_akun_buat($koneksi, [
        'username'=>$username, 'password'=>$password_raw, 'nama_fasyankes'=>$nama_fasyankes,
        'nama_pimpinan'=>$nama_pimpinan, 'email'=>$email_fasyankes, 'id_kabupaten'=>$id_kabupaten,
        'no_surat_izin'=>$no_surat_izin, 'masa_berlaku_izin'=>$masa_berlaku_izin
    ], 'mandiri');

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

        // Kegagalan WhatsApp tidak mengubah hasil pendaftaran yang sudah committed.
        try {
            require_once __DIR__ . '/../config/wa_fonnte.php';
            if (function_exists('kirimNotifWAGrup')) kirimNotifWAGrup($pesan_wa);
        } catch (Throwable $e) {
            error_log('SI-EPIC V8: notifikasi WA registrasi gagal.');
        }

        header("Location: login.php?pesan=registrasi_berhasil");
        exit;

    } catch (Throwable $e) {
        $reason = $e instanceof EpicAkunException ? $e->reason() : '';
        if (!($e instanceof EpicAkunException)) error_log('SI-EPIC V8: registrasi gagal ('.get_class($e).' / '.(int)$e->getCode().').');
        $pesan = in_array($reason,['duplicate','orphan'],true) ? 'username_sudah_ada' : ($reason==='date' ? 'izin_tidak_valid' : ($reason==='validation' ? 'gagal_validasi' : 'gagal'));
        header("Location: register.php?pesan=".$pesan);
        exit;
    }
} else {
    header("Location: register.php");
    exit;
}
?>