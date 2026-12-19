<?php
if (!isset($_SESSION)) {
    session_start();
}
include __DIR__ . '/../config/koneksi.php';

$mail_notif_path = __DIR__ . '/../config/mail_notif.php';
if (file_exists($mail_notif_path)) {
    include_once $mail_notif_path;
}

$js_notif = "";

// =========================================================================
// AUTO-PATCH DATABASE: Kolom verifikator, alasan blokir, email, & update_data
// =========================================================================
require_once __DIR__.'/../config/akun_fasyankes.php';
epic_akun_schema($koneksi);

$cek_col_user = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'dibuat_oleh'");
if (mysqli_num_rows($cek_col_user) == 0) {
    mysqli_query($koneksi, "ALTER TABLE users ADD dibuat_oleh VARCHAR(100) NULL DEFAULT 'Sistem / Pendaftaran Mandiri'");
}

$cek_col_faskes = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'dibuat_oleh'");
if (mysqli_num_rows($cek_col_faskes) == 0) {
    mysqli_query($koneksi, "ALTER TABLE fasyankes ADD dibuat_oleh VARCHAR(100) NULL DEFAULT 'Sistem / Pendaftaran Mandiri'");
}

$cek_col_alasan = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'alasan_blokir'");
if (mysqli_num_rows($cek_col_alasan) == 0) {
    mysqli_query($koneksi, "ALTER TABLE users ADD alasan_blokir TEXT NULL");
}

// Auto-patch kolom lengkap pada update_data_fasyankes
$cek_tbl_update = mysqli_query($koneksi, "SHOW TABLES LIKE 'update_data_fasyankes'");
if ($cek_tbl_update && mysqli_num_rows($cek_tbl_update) > 0) {
    $kolom_wajib = [
        'jenis_perubahan'         => "TEXT NULL AFTER id_fasyankes",
        'ringkasan_perubahan'     => "TEXT NULL AFTER jenis_perubahan",
        'alamat_lengkap'          => "TEXT NULL AFTER email_klinik",
        'nama_admin_2'            => "VARCHAR(150) NULL AFTER no_hp_admin",
        'no_hp_admin_2'           => "VARCHAR(50) NULL AFTER nama_admin_2",
        'file_surat_perubahan'    => "VARCHAR(255) NULL AFTER file_izin_bkk",
        'file_lampiran_perubahan' => "VARCHAR(255) NULL AFTER file_surat_perubahan",
        'status_verifikasi'       => "VARCHAR(20) NOT NULL DEFAULT 'disetujui'",
        'catatan_admin'           => "TEXT NULL",
        'diverifikasi_oleh'       => "VARCHAR(100) NULL",
        'tgl_verifikasi_admin'    => "DATETIME NULL",
    ];
    $existing_cols = [];
    $q_cols = mysqli_query($koneksi, "SHOW COLUMNS FROM update_data_fasyankes");
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $existing_cols[] = $c['Field'];
    }
    foreach ($kolom_wajib as $col => $def) {
        if (!in_array($col, $existing_cols)) {
            mysqli_query($koneksi, "ALTER TABLE update_data_fasyankes ADD COLUMN `$col` $def");
        }
    }
}

// Sinkronisasi otomatis email klinik lama dari pengajuan_izin_baru
mysqli_query($koneksi, "
    UPDATE fasyankes f
    JOIN pengajuan_izin_baru p ON TRIM(f.no_surat_izin) = TRIM(p.nomor_surat_izin)
    SET f.email = TRIM(p.kontak)
    WHERE (f.email IS NULL OR TRIM(f.email) = '')
      AND p.kontak IS NOT NULL
      AND TRIM(p.kontak) LIKE '%@%'
");

$current_admin  = isset($_SESSION['username']) ? $_SESSION['username'] : 'Super Admin';
$current_uid    = isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0;
$is_super_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin');

if (!function_exists('valDateAdmin')) {
    function valDateAdmin($val) {
        return (!empty($val) && $val !== '0000-00-00') ? htmlspecialchars($val) : '';
    }
}

if (!function_exists('getLogoExportSrc')) {
    function getLogoExportSrc($relative_path, $for_excel = false) {
        $full_path = __DIR__ . '/' . $relative_path;
        if (!file_exists($full_path)) {
            return '';
        }
        $ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
        if ($ext === 'webp') {
            if (function_exists('imagecreatefromwebp')) {
                $im = @imagecreatefromwebp($full_path);
                if ($im) {
                    ob_start();
                    imagepng($im);
                    $png_data = ob_get_clean();
                    imagedestroy($im);
                    if ($png_data) {
                        return 'data:image/png;base64,' . base64_encode($png_data);
                    }
                }
            }
            if ($for_excel) {
                return '';
            }
            $raw = @file_get_contents($full_path);
            return $raw ? 'data:image/webp;base64,' . base64_encode($raw) : $relative_path;
        }
        $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';
        $raw  = @file_get_contents($full_path);
        return $raw ? 'data:' . $mime . ';base64,' . base64_encode($raw) : $relative_path;
    }
}

// =========================================================================
// TANGKAP NOTIFIKASI DARI URL
// =========================================================================
if (isset($_GET['notif'])) {
    if ($_GET['notif'] == 'hapus_sukses')     $js_notif = "showToast('✅ Akun berhasil dihapus secara permanen!', false);";
    if ($_GET['notif'] == 'aktif_sukses')     $js_notif = "showToast('✅ Akun berhasil diaktifkan kembali!', false);";
    if ($_GET['notif'] == 'beku_sukses')      $js_notif = "showToast('🔒 Akun berhasil dinonaktifkan/dibekukan!', false);";
    if ($_GET['notif'] == 'edit_data_sukses') $js_notif = "showToast('✅ Seluruh data Fasyankes berhasil diperbarui!', false);";
    if ($_GET['notif'] == 'verif_sukses')     $js_notif = "showToast('✅ Akun Fasyankes baru berhasil diverifikasi & diaktifkan!', false);";
    if ($_GET['notif'] == 'tolak_sukses')     $js_notif = "showToast('⚠️ Permohonan akun Fasyankes baru telah ditolak.', true);";
    if ($_GET['notif'] == 'role_sukses')      $js_notif = "showToast('✅ Hak akses (role) akun pegawai berhasil diperbarui!', false);";
}

// =========================================================================
// PROSES VERIFIKASI / TOLAK PERMOHONAN AKUN FASYANKES BARU
// =========================================================================
if (isset($_GET['aksi_verif_baru']) && isset($_GET['id_faskes'])) {
    $id_f_verif = intval($_GET['id_faskes']);
    $aksi_v     = $_GET['aksi_verif_baru'];
    $verif_by   = mysqli_real_escape_string($koneksi, $current_admin);

    if ($aksi_v === 'verifikasi') {
        $q_info_faskes = mysqli_query($koneksi, "
            SELECT f.nama_fasyankes,
                   COALESCE(NULLIF(TRIM(f.email), ''), NULLIF(TRIM(p.kontak), '')) AS email_tujuan,
                   u.username
            FROM fasyankes f
            JOIN users u ON f.id_user = u.id_user
            LEFT JOIN pengajuan_izin_baru p ON TRIM(f.no_surat_izin) = TRIM(p.nomor_surat_izin)
            WHERE f.id_fasyankes = '$id_f_verif'
            LIMIT 1
        ");
        $info_faskes = ($q_info_faskes && mysqli_num_rows($q_info_faskes) > 0) ? mysqli_fetch_assoc($q_info_faskes) : null;

        mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = 'aktif', dibuat_oleh = '$verif_by' WHERE id_fasyankes = '$id_f_verif'");
        mysqli_query($koneksi, "UPDATE users u JOIN fasyankes f ON u.id_user = f.id_user SET u.status_akun = 'aktif', u.dibuat_oleh = '$verif_by' WHERE f.id_fasyankes = '$id_f_verif'");

        if ($info_faskes && !empty($info_faskes['email_tujuan']) && filter_var($info_faskes['email_tujuan'], FILTER_VALIDATE_EMAIL)) {
            $email_clean = mysqli_real_escape_string($koneksi, trim($info_faskes['email_tujuan']));
            mysqli_query($koneksi, "UPDATE fasyankes SET email = '$email_clean' WHERE id_fasyankes = '$id_f_verif' AND (email IS NULL OR TRIM(email) = '')");

            if (function_exists('kirimNotifEmailAktif')) {
                kirimNotifEmailAktif($info_faskes['email_tujuan'], $info_faskes['nama_fasyankes'], $info_faskes['username']);
            }
        }

        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=verif_sukses';</script>";
        exit;
    } elseif ($aksi_v === 'tolak') {
        mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = 'tidak_aktif', dibuat_oleh = '$verif_by' WHERE id_fasyankes = '$id_f_verif'");
        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=tolak_sukses';</script>";
        exit;
    }
}

// =========================================================================
// PROSES SIMPAN HALAMAN "EDIT DATA" LENGKAP FASYANKES
// =========================================================================
if (isset($_POST['simpan_edit_data_faskes'])) {
    $id_user_edit   = intval($_POST['id_user_edit']);
    $id_faskes_edit = intval($_POST['id_faskes_edit']);

    $username_baru  = trim($_POST['username_baru'] ?? '');
    $nama_faskes_b  = trim($_POST['nama_fasyankes'] ?? '');
    $id_kab_b       = intval($_POST['id_kabupaten'] ?? 0);
    $no_izin_b      = trim($_POST['no_surat_izin'] ?? '');
    $masa_izin_b    = trim($_POST['masa_berlaku_izin'] ?? '');
    $status_aktif_b = trim($_POST['status_aktif'] ?? 'aktif');

    $raw_email_klinik     = trim($_POST['email_klinik'] ?? '');
    $raw_alamat_lengkap   = trim($_POST['alamat_lengkap'] ?? '');
    $raw_nama_pimpinan    = trim($_POST['nama_pimpinan'] ?? '');
    $raw_no_hp_pimpinan   = trim($_POST['no_hp_pimpinan'] ?? '');
    $raw_izin_oss         = trim($_POST['masa_berlaku_izin_oss'] ?? '');

    $raw_nama_dok_1       = trim($_POST['nama_dok_1'] ?? '');
    $raw_sip_dok_1        = trim($_POST['sip_dok_1'] ?? '');
    $raw_vacc_dok_1       = trim($_POST['vacc_dok_1'] ?? '');

    $raw_nama_dok_2       = trim($_POST['nama_dok_2'] ?? '');
    $raw_sip_dok_2        = trim($_POST['sip_dok_2'] ?? '');
    $raw_vacc_dok_2       = trim($_POST['vacc_dok_2'] ?? '');

    $raw_nama_dok_3       = trim($_POST['nama_dok_3'] ?? '');
    $raw_sip_dok_3        = trim($_POST['sip_dok_3'] ?? '');
    $raw_vacc_dok_3       = trim($_POST['vacc_dok_3'] ?? '');

    $raw_nama_admin       = trim($_POST['nama_admin'] ?? '');
    $raw_no_hp_admin      = trim($_POST['no_hp_admin'] ?? '');
    $raw_nama_admin_2     = trim($_POST['nama_admin_2'] ?? '');
    $raw_no_hp_admin_2    = trim($_POST['no_hp_admin_2'] ?? '');
    $raw_grup_perwakilan  = trim($_POST['grup_perwakilan'] ?? 'Sudah');
    $raw_no_hp_perwakilan = trim($_POST['no_hp_perwakilan'] ?? '');

    $raw_limbah_pt        = trim($_POST['pihak_ketiga_limbah'] ?? '');
    $raw_limbah_tgl       = trim($_POST['masa_berlaku_limbah'] ?? '');
    $raw_tgl_permohonan   = trim($_POST['tgl_surat_permohonan_bkk'] ?? '');
    $raw_tgl_verifikasi   = trim($_POST['tgl_verifikasi_bkk'] ?? '');
    $raw_ada_penolakan    = trim($_POST['ada_penolakan'] ?? 'Tidak');
    $raw_tgl_penolakan    = trim($_POST['tgl_surat_penolakan'] ?? '');
    $raw_tgl_mou          = trim($_POST['tgl_ttd_mou'] ?? '');
    $raw_tgl_izin_bkk     = trim($_POST['tgl_berlaku_izin_bkk'] ?? '');
    $raw_tgl_apotik       = trim($_POST['masa_berlaku_kerjasama_apotik'] ?? '');

    require_once __DIR__.'/../config/akun_fasyankes.php';
    $kolom_tanggal_edit = epic_akun_columns($koneksi,'fasyankes');
    $tanggal_edit_valid = ($masa_izin_b === '' && (!isset($kolom_tanggal_edit['masa_kadaluarsa_izin']) || ($kolom_tanggal_edit['masa_kadaluarsa_izin']['Null'] ?? '') === 'YES')) || (epic_tanggal_valid($masa_izin_b) && $masa_izin_b >= '1000-01-01');
    $u_esc = mysqli_real_escape_string($koneksi, $username_baru);
    $cek_u_dup = mysqli_query($koneksi, "SELECT id_user FROM users WHERE username = '$u_esc' AND id_user != '$id_user_edit'");
    if (!$tanggal_edit_valid) {
        $js_notif = "showToast('❌ Masukkan tanggal masa berlaku izin yang valid sebelum menyimpan.', true);";
    } elseif ($cek_u_dup && mysqli_num_rows($cek_u_dup) > 0) {
        $js_notif = "showToast('❌ Username sudah digunakan akun lain!', true);";
    } else {
        mysqli_query($koneksi, "UPDATE users SET username = '$u_esc' WHERE id_user = '$id_user_edit'");

        $faskes_cols = [];
        $q_fcols = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes");
        while ($fc = mysqli_fetch_assoc($q_fcols)) {
            $faskes_cols[] = $fc['Field'];
        }

        $nf_sql   = mysqli_real_escape_string($koneksi, $nama_faskes_b);
        $em_sql   = mysqli_real_escape_string($koneksi, $raw_email_klinik);
        $ni_sql   = mysqli_real_escape_string($koneksi, $no_izin_b);
        if (in_array($status_aktif_b, ['nonaktif','tidak_aktif'], true)) $status_aktif_b = epic_status_nonaktif($koneksi);
        $sa_sql   = mysqli_real_escape_string($koneksi, $status_aktif_b);
        $pm_sql   = mysqli_real_escape_string($koneksi, $raw_nama_pimpinan);
        $al_sql   = mysqli_real_escape_string($koneksi, $raw_alamat_lengkap);
        $mi_sql   = !empty($masa_izin_b) ? "'" . mysqli_real_escape_string($koneksi, $masa_izin_b) . "'" : "NULL";

        $f_upd = [
            "nama_fasyankes = '$nf_sql'",
            "id_kabupaten = '$id_kab_b'",
            "no_surat_izin = '$ni_sql'",
            "masa_berlaku_izin = $mi_sql",
            "status_aktif = '$sa_sql'",
            "nama_pimpinan = '$pm_sql'"
        ];
        if (in_array('masa_kadaluarsa_izin', $faskes_cols)) {
            $f_upd[] = "masa_kadaluarsa_izin = $mi_sql";
        }
        if (in_array('email', $faskes_cols)) {
            $f_upd[] = "email = '$em_sql'";
        }
        if (in_array('alamat', $faskes_cols)) {
            $f_upd[] = "alamat = '$al_sql'";
        } elseif (in_array('alamat_fasyankes', $faskes_cols)) {
            $f_upd[] = "alamat_fasyankes = '$al_sql'";
        }
        mysqli_query($koneksi, "UPDATE fasyankes SET " . implode(', ', $f_upd) . " WHERE id_fasyankes = '$id_faskes_edit'");

        $target_dir = __DIR__ . '/../uploads/permohonan/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $q_old_u = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_fasyankes = '$id_faskes_edit' ORDER BY id_update DESC LIMIT 1");
        $old_u   = ($q_old_u && mysqli_num_rows($q_old_u) > 0) ? mysqli_fetch_assoc($q_old_u) : [];

        $file_izin = $old_u['file_izin_bkk'] ?? '';
        if (isset($_FILES['file_izin_bkk']) && $_FILES['file_izin_bkk']['error'] == 0) {
            $file_izin = time() . "_IZINBKK_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_izin_bkk']['name']);
            move_uploaded_file($_FILES['file_izin_bkk']['tmp_name'], $target_dir . $file_izin);
        }

        $file_surat_perubahan = $old_u['file_surat_perubahan'] ?? '';
        if (isset($_FILES['file_surat_perubahan']) && $_FILES['file_surat_perubahan']['error'] == 0) {
            $file_surat_perubahan = time() . "_SURATUBAH_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_surat_perubahan']['name']);
            move_uploaded_file($_FILES['file_surat_perubahan']['tmp_name'], $target_dir . $file_surat_perubahan);
        }

        $file_lampiran_perubahan = $old_u['file_lampiran_perubahan'] ?? '';
        if (isset($_FILES['file_lampiran_perubahan']) && $_FILES['file_lampiran_perubahan']['error'] == 0) {
            $file_lampiran_perubahan = time() . "_LAMPUBAH_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_lampiran_perubahan']['name']);
            move_uploaded_file($_FILES['file_lampiran_perubahan']['tmp_name'], $target_dir . $file_lampiran_perubahan);
        }

        $jenis_str     = mysqli_real_escape_string($koneksi, "Pembaruan Data oleh Super Admin ($current_admin)");
        $ringkasan_str = mysqli_real_escape_string($koneksi, "Data profil & kelengkapan Fasyankes diperbarui langsung oleh Super Admin ($current_admin).");
        $verif_sql     = mysqli_real_escape_string($koneksi, $current_admin);
        $now_sql       = date('Y-m-d H:i:s');

        $hp_pimp_sql   = mysqli_real_escape_string($koneksi, $raw_no_hp_pimpinan);
        $izin_oss_sql  = !empty($raw_izin_oss) ? "'" . mysqli_real_escape_string($koneksi, $raw_izin_oss) . "'" : "NULL";

        $dok1_sql      = mysqli_real_escape_string($koneksi, $raw_nama_dok_1);
        $sip1_sql      = !empty($raw_sip_dok_1) ? "'" . mysqli_real_escape_string($koneksi, $raw_sip_dok_1) . "'" : "NULL";
        $vacc1_sql     = !empty($raw_vacc_dok_1) ? "'" . mysqli_real_escape_string($koneksi, $raw_vacc_dok_1) . "'" : "NULL";

        $dok2_sql      = mysqli_real_escape_string($koneksi, $raw_nama_dok_2);
        $sip2_sql      = !empty($raw_sip_dok_2) ? "'" . mysqli_real_escape_string($koneksi, $raw_sip_dok_2) . "'" : "NULL";
        $vacc2_sql     = !empty($raw_vacc_dok_2) ? "'" . mysqli_real_escape_string($koneksi, $raw_vacc_dok_2) . "'" : "NULL";

        $dok3_sql      = mysqli_real_escape_string($koneksi, $raw_nama_dok_3);
        $sip3_sql      = !empty($raw_sip_dok_3) ? "'" . mysqli_real_escape_string($koneksi, $raw_sip_dok_3) . "'" : "NULL";
        $vacc3_sql     = !empty($raw_vacc_dok_3) ? "'" . mysqli_real_escape_string($koneksi, $raw_vacc_dok_3) . "'" : "NULL";

        $adm1_sql      = mysqli_real_escape_string($koneksi, $raw_nama_admin);
        $hpadm1_sql    = mysqli_real_escape_string($koneksi, $raw_no_hp_admin);
        $adm2_sql      = mysqli_real_escape_string($koneksi, $raw_nama_admin_2);
        $hpadm2_sql    = mysqli_real_escape_string($koneksi, $raw_no_hp_admin_2);
        $grup_sql      = mysqli_real_escape_string($koneksi, $raw_grup_perwakilan);
        $hpperw_sql    = mysqli_real_escape_string($koneksi, $raw_no_hp_perwakilan);

        $lmb_pt_sql    = mysqli_real_escape_string($koneksi, $raw_limbah_pt);
        $lmb_tgl_sql   = !empty($raw_limbah_tgl) ? "'" . mysqli_real_escape_string($koneksi, $raw_limbah_tgl) . "'" : "NULL";
        $tperm_sql     = !empty($raw_tgl_permohonan) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_permohonan) . "'" : "NULL";
        $tver_sql      = !empty($raw_tgl_verifikasi) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_verifikasi) . "'" : "NULL";
        $tolak_sql     = mysqli_real_escape_string($koneksi, $raw_ada_penolakan);
        $ttolak_sql    = !empty($raw_tgl_penolakan) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_penolakan) . "'" : "NULL";
        $tmou_sql      = !empty($raw_tgl_mou) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_mou) . "'" : "NULL";
        $tibkk_sql     = !empty($raw_tgl_izin_bkk) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_izin_bkk) . "'" : "NULL";
        $tapo_sql      = !empty($raw_tgl_apotik) ? "'" . mysqli_real_escape_string($koneksi, $raw_tgl_apotik) . "'" : "NULL";

        $f_izin_sql    = mysqli_real_escape_string($koneksi, $file_izin);
        $f_surat_sql   = mysqli_real_escape_string($koneksi, $file_surat_perubahan);
        $f_lamp_sql    = mysqli_real_escape_string($koneksi, $file_lampiran_perubahan);

        mysqli_query($koneksi, "INSERT INTO update_data_fasyankes (
            id_fasyankes, jenis_perubahan, ringkasan_perubahan, email_klinik, alamat_lengkap,
            nama_pimpinan, no_hp_pimpinan, masa_berlaku_izin_oss,
            nama_dok_1, sip_dok_1, vacc_dok_1, nama_dok_2, sip_dok_2, vacc_dok_2,
            nama_dok_3, sip_dok_3, vacc_dok_3, nama_admin, no_hp_admin, nama_admin_2, no_hp_admin_2,
            grup_perwakilan, no_hp_perwakilan, pihak_ketiga_limbah, masa_berlaku_limbah,
            tgl_surat_permohonan_bkk, tgl_verifikasi_bkk, ada_penolakan, tgl_surat_penolakan,
            tgl_ttd_mou, tgl_berlaku_izin_bkk, masa_berlaku_kerjasama_apotik,
            file_izin_bkk, file_surat_perubahan, file_lampiran_perubahan,
            status_verifikasi, diverifikasi_oleh, tgl_verifikasi_admin
        ) VALUES (
            '$id_faskes_edit', '$jenis_str', '$ringkasan_str', '$em_sql', '$al_sql',
            '$pm_sql', '$hp_pimp_sql', $izin_oss_sql,
            '$dok1_sql', $sip1_sql, $vacc1_sql, '$dok2_sql', $sip2_sql, $vacc2_sql,
            '$dok3_sql', $sip3_sql, $vacc3_sql, '$adm1_sql', '$hpadm1_sql', '$adm2_sql', '$hpadm2_sql',
            '$grup_sql', '$hpperw_sql', '$lmb_pt_sql', $lmb_tgl_sql,
            $tperm_sql, $tver_sql, '$tolak_sql', $ttolak_sql,
            $tmou_sql, $tibkk_sql, $tapo_sql,
            '$f_izin_sql', '$f_surat_sql', '$f_lamp_sql',
            'disetujui', '$verif_sql', '$now_sql'
        )");

        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&edit_faskes=$id_user_edit&notif=edit_data_sukses';</script>";
        exit;
    }
}

// =========================================================================
// PROSES EKSPOR DATA FASYANKES (EXCEL & PDF - BERSIH TANPA HEADER DASHBOARD)
// =========================================================================
if (isset($_GET['export']) && in_array($_GET['export'], ['excel', 'pdf'])) {

    $mode         = $_GET['export'];
    $is_excel     = ($mode === 'excel');
    $filter       = "";
    $nama_wilayah = "Semua Wilayah";

    if (isset($_GET['kab']) && $_GET['kab'] !== 'all' && $_GET['kab'] !== '') {
        $id_k = intval($_GET['kab']);
        $filter = " AND f.id_kabupaten = '$id_k'";
        $qk = mysqli_query($koneksi, "SELECT nama_kabupaten FROM kabupaten_kota WHERE id_kabupaten = '$id_k' LIMIT 1");
        if ($qk && ($dk = mysqli_fetch_assoc($qk))) {
            $nama_wilayah = $dk['nama_kabupaten'];
        }
    }

    $q_exp = mysqli_query($koneksi, "
        SELECT u.username, u.status_akun, f.nama_fasyankes, f.email, f.no_surat_izin, f.masa_berlaku_izin,
               k.nama_kabupaten, f.status_aktif, COALESCE(f.dibuat_oleh, u.dibuat_oleh, 'Sistem / Mandiri') AS verifikator
        FROM users u
        LEFT JOIN fasyankes f ON u.id_user = f.id_user
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        WHERE u.role = 'fasyankes' $filter
        ORDER BY k.nama_kabupaten ASC, f.nama_fasyankes ASC
    ");

    if (!$q_exp) {
        echo '<script type="application/json" id="si-epic-export-payload">{"error":"Gagal mengambil data laporan."}</script>';
        exit;
    }

    $bulan_indo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl_sekarang = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

    $logo_kiri  = getLogoExportSrc('../assets/img/logo_bkk.webp', $is_excel);
    $logo_kanan = getLogoExportSrc('../assets/img/logo_karantina.webp', $is_excel);

    $export_title = 'LAPORAN REKAPITULASI DATA AKUN FASYANKES';
    $export_prefix = 'Laporan_Akun_Fasyankes';
    $export_headers = ['NO', 'USERNAME', 'INSTANSI / KLINIK', 'EMAIL', 'WILAYAH', 'NO. SURAT IZIN', 'MASA BERLAKU', 'STATUS', 'DIBUAT OLEH'];
    $export_widths = [6, 16, 27, 26, 18, 20, 15, 14, 18];
    $export_center = [0, 6, 7, 8];
    $export_bold = 2;
    $export_empty = 'Tidak ada data akun Fasyankes pada wilayah yang dipilih.';
    $export_rows = [];

    $td_base = "border: 1px solid #000000; padding: 6px 7px; vertical-align: middle; color: #000000;";
    $th_base = "border: 1px solid #000000; padding: 8px 6px; background-color: #e9ecef; font-weight: bold; text-align: center; vertical-align: middle; color: #000000;";

    $html_body = "
    <div class=\"print-container\" style=\"font-family: 'Times New Roman', Times, serif; color: #000000; width: 100%;\">
        <table class=\"kop-table\" width=\"100%\" cellpadding=\"4\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; border: none; border-bottom: 4px double #000000; margin-bottom: 16px;\">
            <tr>
                <td width=\"16%\" align=\"center\" valign=\"middle\" style=\"border: none; padding-bottom: 10px;\">" .
                    (!empty($logo_kiri) ? "<img src=\"{$logo_kiri}\" height=\"58\" style=\"height: 58px; width: auto; max-width: 135px;\" alt=\"Logo Kemenkes\">" : "") . "
                </td>
                <td width=\"68%\" align=\"center\" valign=\"middle\" style=\"border: none; line-height: 1.25; padding-bottom: 10px;\">
                    <div style=\"font-size: 13.5pt; font-weight: normal;\">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
                    <div style=\"font-size: 15pt; font-weight: bold; margin-top: 2px;\">BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</div>
                    <div style=\"font-size: 9.5pt; margin-top: 4px;\">Jl. Belitung Darat No. 118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</div>
                    <div style=\"font-size: 9.5pt; margin-top: 2px;\">Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</div>
                </td>
                <td width=\"16%\" align=\"center\" valign=\"middle\" style=\"border: none; padding-bottom: 10px;\">" .
                    (!empty($logo_kanan) ? "<img src=\"{$logo_kanan}\" height=\"62\" style=\"height: 62px; width: auto; max-width: 80px;\" alt=\"Logo BKK\">" : "") . "
                </td>
            </tr>
        </table>

        <div class=\"report-title\" style=\"text-align: center; margin-bottom: 14px;\">
            <div style=\"font-size: 12.5pt; font-weight: bold; text-decoration: underline;\">LAPORAN REKAPITULASI DATA AKUN FASYANKES</div>
            <div style=\"font-size: 10.5pt; margin-top: 3px;\">Wilayah: <b>" . htmlspecialchars($nama_wilayah) . "</b></div>
        </div>

        <table class=\"report-table\" cellpadding=\"6\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; font-size: 9.5pt; color: #000000; border: 1px solid #000000;\">
            <colgroup><col style=\"width: 4%;\"><col style=\"width: 10%;\"><col style=\"width: 18%;\"><col style=\"width: 17%;\"><col style=\"width: 13%;\"><col style=\"width: 11%;\"><col style=\"width: 10%;\"><col style=\"width: 8%;\"><col style=\"width: 9%;\"></colgroup>
            <thead>
                <tr>
                    <th style=\"{$th_base} width: 4%;\">NO</th>
                    <th style=\"{$th_base} width: 10%;\">USERNAME</th>
                    <th style=\"{$th_base} width: 18%;\">INSTANSI / KLINIK</th>
                    <th style=\"{$th_base} width: 17%;\">EMAIL</th>
                    <th style=\"{$th_base} width: 13%;\">WILAYAH</th>
                    <th style=\"{$th_base} width: 11%;\">NO. SURAT IZIN</th>
                    <th style=\"{$th_base} width: 10%;\">MASA BERLAKU</th>
                    <th style=\"{$th_base} width: 8%;\">STATUS</th>
                    <th style=\"{$th_base} width: 9%;\">DIBUAT OLEH</th>
                </tr>
            </thead>
            <tbody>";

    if ($q_exp && mysqli_num_rows($q_exp) > 0) {
        $n = 1;
        while ($r = mysqli_fetch_assoc($q_exp)) {
            if (!empty($r['masa_berlaku_izin']) && $r['masa_berlaku_izin'] != '0000-00-00') {
                $m = (int)date('m', strtotime($r['masa_berlaku_izin']));
                $tgl_izin = date('d', strtotime($r['masa_berlaku_izin'])) . ' ' . $bulan_indo[$m] . ' ' . date('Y', strtotime($r['masa_berlaku_izin']));
            } else {
                $tgl_izin = '-';
            }

            $uname_txt   = htmlspecialchars(trim($r['username'] ?? '') !== '' ? $r['username'] : '-');
            $inst_txt    = htmlspecialchars(trim($r['nama_fasyankes'] ?? '') !== '' ? $r['nama_fasyankes'] : '-');
            $email_txt   = trim($r['email'] ?? '') !== '' ? htmlspecialchars(trim($r['email'])) : '-';
            $wil_txt     = htmlspecialchars(trim($r['nama_kabupaten'] ?? '') !== '' ? $r['nama_kabupaten'] : '-');
            $izin_txt    = trim($r['no_surat_izin'] ?? '') !== '' ? htmlspecialchars(trim($r['no_surat_izin'])) : '-';

            $status_raw  = trim($r['status_aktif'] ?? '');
            if ($status_raw === 'aktif') {
                $status_html = 'AKTIF';
            } elseif ($status_raw === 'menunggu_verifikasi') {
                $status_html = 'MENUNGGU';
            } else {
                $status_html = 'TIDAK AKTIF';
            }
            if (trim($r['status_akun'] ?? '') === 'dibekukan') {
                $status_html .= '<br><span style="font-size: 8pt; font-weight: normal;">(DIBEKUKAN)</span>';
            }

            $verif_raw   = trim($r['verifikator'] ?? '') !== '' ? trim($r['verifikator']) : 'Sistem / Mandiri';
            $verifikator = htmlspecialchars($verif_raw);

            $export_rows[] = [$n, $uname_txt, $inst_txt, $email_txt, $wil_txt, $izin_txt, $tgl_izin, $status_html, $verifikator];

            $html_body .= "
                <tr>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\">{$n}</td>
                    <td style=\"{$td_base}\">{$uname_txt}</td>
                    <td style=\"{$td_base}\"><b>{$inst_txt}</b></td>
                    <td style=\"{$td_base} font-size: 9pt;\">{$email_txt}</td>
                    <td style=\"{$td_base}\">{$wil_txt}</td>
                    <td style=\"{$td_base} mso-number-format:'\@';\">{$izin_txt}</td>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\">{$tgl_izin}</td>
                    <td align=\"center\" style=\"{$td_base} text-align: center; white-space: normal;\"><b>{$status_html}</b></td>
                    <td align=\"center\" style=\"{$td_base} text-align: center;\">{$verifikator}</td>
                </tr>";
            $n++;
        }
    } else {
        $html_body .= "
            <tr>
                <td colspan=\"9\" align=\"center\" style=\"{$td_base} text-align: center; padding: 16px;\">Tidak ada data akun Fasyankes pada wilayah yang dipilih.</td>
            </tr>";
    }

    $html_body .= "
            </tbody>
        </table>

        <div class=\"ttd-wrapper\" style=\"width: 100%; margin-top: 26px; page-break-inside: avoid; break-inside: avoid;\">
            <table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"width: 100%; border-collapse: collapse; border: none;\">
                <tr>
                    <td width=\"65%\" style=\"border: none;\"></td>
                    <td width=\"35%\" align=\"center\" style=\"border: none; text-align: center; font-size: 10.5pt; line-height: 1.4;\">
                        Banjarmasin, {$tgl_sekarang}<br>
                        <b>BKK Kelas I Banjarmasin</b>
                        <br><br><br><br>
                        <u><b>Tim Kerja 4</b></u>
                    </td>
                </tr>
            </table>
        </div>
    </div>";

    // Dokumen ekspor dipisahkan dari dashboard melalui payload JSON inert.
    // XLSX asli (Office Open XML), tanpa Composer atau ekstensi ZipArchive.
    if ($is_excel) {
        $xml = static function ($value) {
            $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value) ?? '';
            return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $plain = static function ($value) {
            return html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", (string)$value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        };
        $cell = static function ($ref, $value, $style = 0, $number = false) use ($xml) {
            if ($number) return '<c r="' . $ref . '" s="' . $style . '"><v>' . (int)$value . '</v></c>';
            return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $xml($value) . '</t></is></c>';
        };
        $row = static function ($index, $height, $cells) {
            return '<row r="' . $index . '" ht="' . $height . '" customHeight="1">' . $cells . '</row>';
        };
        $decl = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $cols = '';
        foreach ($export_widths as $i => $width) {
            $j = $i + 1;
            $cols .= '<col min="' . $j . '" max="' . $j . '" width="' . $width . '" customWidth="1"/>';
        }
        $sheet_rows = $row(1, 22, $cell('C1', 'KEMENTERIAN KESEHATAN REPUBLIK INDONESIA', 5));
        $sheet_rows .= $row(2, 30, $cell('C2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN', 6));
        $sheet_rows .= $row(3, 25, $cell('C3', 'Jl. Belitung Darat No. 118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan', 5));
        $sheet_rows .= $row(4, 23, $cell('C4', 'Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id', 5));
        $sheet_rows .= $row(5, 8, '');
        $sheet_rows .= $row(6, 27, $cell('A6', $export_title, 6));
        $sheet_rows .= $row(7, 21, $cell('A7', 'Wilayah: ' . $nama_wilayah, 5));
        $sheet_rows .= $row(8, 8, '');
        $header_cells = '';
        foreach ($export_headers as $i => $heading) {
            $header_cells .= $cell(chr(65 + $i) . '9', $heading, 1);
        }
        $sheet_rows .= $row(9, 32, $header_cells);
        $merges = ['A1:B4', 'C1:G1', 'C2:G2', 'C3:G3', 'C4:G4', 'H1:I4', 'A6:I6', 'A7:I7'];
        $rnum = 10;
        foreach ($export_rows as $values) {
            $cells = '';
            $max_lines = 1;
            foreach ($values as $i => $value) {
                $value = $plain($value);
                $style = in_array($i, $export_center, true) ? 3 : 2;
                if ($i === $export_bold) $style = 4;
                $cells .= $cell(chr(65 + $i) . $rnum, $value, $style, $i === 0);
                $lines = 0;
                foreach (explode("\n", $value) as $part) {
                    $count = preg_match_all('/./us', $part, $unused);
                    $lines += max(1, (int)ceil(($count === false ? strlen($part) : $count) / max(1, $export_widths[$i] * 0.78 - 1)));
                }
                $max_lines = max($max_lines, $lines);
            }
            $sheet_rows .= $row($rnum++, min(409, max(25, 15 * $max_lines + 12)), $cells);
        }
        if (!$export_rows) {
            $sheet_rows .= $row($rnum, 28, $cell('A' . $rnum, $export_empty, 3));
            $merges[] = 'A' . $rnum . ':I' . $rnum;
            $rnum++;
        }
        $sheet_rows .= $row($rnum++, 12, '');
        foreach (['Banjarmasin, ' . $tgl_sekarang, 'BKK Kelas I Banjarmasin', '', '', 'Tim Kerja 4'] as $i => $line) {
            $sheet_rows .= $row($rnum, $i === 2 || $i === 3 ? 20 : 23, $cell('G' . $rnum, $line, $i === 1 || $i === 4 ? 6 : 5));
            $merges[] = 'G' . $rnum . ':I' . $rnum;
            $rnum++;
        }
        $last = $rnum - 1;
        $merge_xml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $range) $merge_xml .= '<mergeCell ref="' . $range . '"/>';
        $merge_xml .= '</mergeCells>';

        $files = [];
        $image_types = '';
        $drawing_refs = '';
        $anchors = '';
        foreach ([$logo_kiri, $logo_kanan] as $i => $logo) {
            if (!preg_match('~^data:image/(png|jpeg);base64,(.+)$~s', $logo, $m)) continue;
            $raw = base64_decode($m[2], true);
            if ($raw === false) continue;
            $ext = $m[1] === 'jpeg' ? 'jpg' : 'png';
            $id = $i + 1;
            $files['xl/media/logo' . $id . '.' . $ext] = $raw;
            $image_types .= '<Default Extension="' . $ext . '" ContentType="image/' . $m[1] . '"/>';
            $drawing_refs .= '<Relationship Id="rId' . $id . '" Type="' . $rel . '/image" Target="../media/logo' . $id . '.' . $ext . '"/>';
            $size = function_exists('getimagesizefromstring') ? @getimagesizefromstring($raw) : false;
            $w = 100; $h = 62;
            if ($size && $size[0] > 0 && $size[1] > 0) {
                $ratio = min(110 / $size[0], 65 / $size[1]);
                $w = max(1, (int)round($size[0] * $ratio));
                $h = max(1, (int)round($size[1] * $ratio));
            }
            $col = $i === 0 ? 0 : 7;
            $cx = $w * 9525; $cy = $h * 9525;
            $anchors .= '<xdr:oneCellAnchor><xdr:from><xdr:col>' . $col . '</xdr:col><xdr:colOff>95250</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>152400</xdr:rowOff></xdr:from><xdr:ext cx="' . $cx . '" cy="' . $cy . '"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="' . $id . '" name="Logo ' . $id . '"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId' . $id . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
        }
        $drawing_type = '';
        $drawing_tag = '';
        if ($anchors !== '') {
            $files['xl/drawings/drawing1.xml'] = $decl . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="' . $rel . '">' . $anchors . '</xdr:wsDr>';
            $files['xl/drawings/_rels/drawing1.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '">' . $drawing_refs . '</Relationships>';
            $files['xl/worksheets/_rels/sheet1.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
            $drawing_type = '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            $drawing_tag = '<drawing r:id="rId1"/>';
        }
        // Hindari deklarasi tipe gambar ganda bila kedua logo memiliki format sama.
        preg_match_all('~<Default [^>]+/>~', $image_types, $types);
        $image_types = implode('', array_unique($types[0]));
        $files['[Content_Types].xml'] = $decl . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>' . $image_types . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $drawing_type . '</Types>';
        $files['_rels/.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $files['xl/workbook.xml'] = $decl . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Area" localSheetId="0">Laporan!$A$1:$I$' . $last . '</definedName><definedName name="_xlnm.Print_Titles" localSheetId="0">Laporan!$9:$9</definedName></definedNames></workbook>';
        $files['xl/_rels/workbook.xml.rels'] = $decl . '<Relationships xmlns="' . $pkg . '"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>';
        $files['xl/styles.xml'] = $decl . '<styleSheet xmlns="' . $ns . '"><fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><b/><sz val="13"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE9ECEF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="7"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="49" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $files['xl/worksheets/sheet1.xml'] = $decl . '<worksheet xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:I' . $last . '"/><sheetViews><sheetView showGridLines="0" workbookViewId="0"/></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>' . $cols . '</cols><sheetData>' . $sheet_rows . '</sheetData>' . $merge_xml . '<printOptions horizontalCentered="1"/><pageMargins left="0.31" right="0.31" top="0.39" bottom="0.47" header="0.15" footer="0.2"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/><headerFooter><oddFooter>&amp;CHalaman &amp;P / &amp;N</oddFooter></headerFooter>' . $drawing_tag . '</worksheet>';
        // ZIP metode store: kompatibel dengan XAMPP walau ekstensi ZIP tidak aktif.
        $zip = ''; $central = ''; $offset = 0;
        $dos_time = ((int)date('G') << 11) | ((int)date('i') << 5) | ((int)date('s') >> 1);
        $dos_date = ((max(1980, (int)date('Y')) - 1980) << 9) | ((int)date('n') << 5) | (int)date('j');
        foreach ($files as $name => $data) {
            $len = strlen($data); $nl = strlen($name); $crc = crc32($data);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dos_time, $dos_date, $crc, $len, $len, $nl, 0) . $name . $data;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dos_time, $dos_date, $crc, $len, $len, $nl, 0, 0, 0, 0, 0, $offset) . $name;
            $zip .= $local; $offset += strlen($local);
        }
        $zip .= $central . pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($central), $offset, 0);
        $filename = $export_prefix . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $nama_wilayah) . '_' . date('Ymd') . '.xlsx';
        $payload = ['type' => 'excel', 'filename' => $filename, 'content' => base64_encode($zip)];
    } else {
        // Lebar area A4 landscape = 297mm - 2 x 10mm = 277mm.
        // Tabel mengalir secara native, dengan judul kolom berulang pada setiap halaman.
        $title = htmlspecialchars($export_title, ENT_QUOTES, 'UTF-8');
        $full_pdf_doc = <<<HTML
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>{$title}</title>
<style>
@page { size: A4 landscape; margin: 10mm 10mm 12mm; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: 'Times New Roman', Times, serif; }
body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.print-container { width: 100%; max-width: 277mm; margin: 0 auto; }
.kop-table { table-layout: fixed; break-inside: avoid; page-break-inside: avoid; break-after: avoid; }
.report-title { break-inside: avoid; page-break-inside: avoid; break-after: avoid; page-break-after: avoid; }
table.report-table { table-layout: fixed; width: 100%; border-collapse: collapse; break-inside: auto; page-break-inside: auto; font-size: 9pt !important; }
.report-table thead { display: table-header-group; break-inside: avoid; page-break-inside: avoid; }
.report-table tbody { display: table-row-group; }
.report-table tr { break-inside: avoid; page-break-inside: avoid; }
.report-table th, .report-table td { border: 1px solid #000; padding: 4px 5px !important; white-space: normal !important; overflow-wrap: anywhere; word-break: normal; vertical-align: middle; line-height: 1.25; }
.report-table th { background: #e9ecef !important; font-size: 9pt; }
.ttd-wrapper { break-inside: avoid; page-break-inside: avoid; margin-top: 16px !important; }
.print-actions { text-align: center; padding: 10px; font-family: Arial, sans-serif; }
.print-actions button { padding: 9px 18px; cursor: pointer; }
@media screen { body { padding: 12px; } }
@media print { .print-actions { display: none !important; } .print-container { max-width: none; } }
</style></head><body>
<div class="print-actions"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
{$html_body}
<script>
window.addEventListener('load', function () {
    var ready = document.fonts ? document.fonts.ready : Promise.resolve();
    ready.then(function () { setTimeout(function () { window.focus(); window.print(); }, 100); });
}, {once: true});
</script></body></html>
HTML;
        $payload = ['type' => 'pdf', 'content' => $full_pdf_doc];
    }
    echo '<script type="application/json" id="si-epic-export-payload">' . json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
    exit;
}

// =========================================================================
// PROSES TAMBAH ADMIN / ARSIPARIS / SUPER ADMIN
// =========================================================================
if (isset($_POST['tambah_admin'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_pilihan = isset($_POST['role_admin']) ? trim($_POST['role_admin']) : 'admin';

    if ($role_pilihan === 'super_admin' && $is_super_admin) {
        $role_baru = 'super_admin';
    } elseif ($role_pilihan === 'arsiparis') {
        $role_baru = 'arsiparis';
    } else {
        $role_baru = 'admin';
    }

    $stmt_cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt_cek, "s", $username);
    mysqli_stmt_execute($stmt_cek);
    mysqli_stmt_store_result($stmt_cek);

    if (mysqli_stmt_num_rows($stmt_cek) > 0) {
        $js_notif = "showToast('❌ Username sudah digunakan!', true);";
    } else {
        $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, dibuat_oleh) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_ins, "ssss", $username, $password, $role_baru, $current_admin);
        mysqli_stmt_execute($stmt_ins);
        mysqli_stmt_close($stmt_ins);

        if ($role_baru === 'super_admin') {
            $js_notif = "showToast('✅ Akun Super Admin baru berhasil ditambahkan!', false);";
        } elseif ($role_baru === 'arsiparis') {
            $js_notif = "showToast('✅ Akun Arsiparis baru berhasil ditambahkan!', false);";
        } else {
            $js_notif = "showToast('✅ Akun Admin/Pegawai berhasil ditambahkan!', false);";
        }
    }
    mysqli_stmt_close($stmt_cek);
}

// =========================================================================
// PROSES UBAH HAK AKSES (ROLE) AKUN PEGAWAI
// =========================================================================
if (isset($_POST['ubah_role_pegawai'])) {
    $id_user_role = intval($_POST['id_user_role']);
    $role_target  = trim($_POST['role_baru_pegawai'] ?? '');
    $allowed_roles = $is_super_admin ? ['super_admin', 'admin', 'arsiparis'] : ['admin', 'arsiparis'];

    if (!in_array($role_target, $allowed_roles)) {
        $js_notif = "showToast('❌ Hak akses tidak diizinkan!', true);";
    } elseif ($id_user_role === $current_uid && $role_target !== 'super_admin') {
        $js_notif = "showToast('❌ Anda tidak dapat menurunkan hak akses akun Anda sendiri!', true);";
    } else {
        $stmt_r = mysqli_prepare($koneksi, "UPDATE users SET role = ? WHERE id_user = ? AND role IN ('super_admin', 'admin', 'arsiparis')");
        mysqli_stmt_bind_param($stmt_r, "si", $role_target, $id_user_role);
        mysqli_stmt_execute($stmt_r);
        mysqli_stmt_close($stmt_r);

        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=role_sukses';</script>";
        exit;
    }
}

// =========================================================================
// PROSES TAMBAH FASYANKES MANUAL
// =========================================================================
if (isset($_POST['tambah_faskes'])) {
    require_once __DIR__.'/../config/akun_fasyankes.php';
    try {
        if (!$is_super_admin) throw new EpicAkunException('Akses tidak diizinkan.');
        epic_cek_csrf();
        $data_akun = $_POST;
        $data_akun['masa_berlaku_izin'] = $_POST['masa_berlaku'] ?? '';
        $hasil_akun = epic_akun_buat($koneksi, $data_akun, 'manual', $current_admin, ($_POST['pulihkan_akun'] ?? '') === '1');
        $pesan_akun = $hasil_akun['recovered'] ? '✅ Akun Fasyankes yang gagal sebelumnya berhasil dipulihkan!' : '✅ Akun Fasyankes manual berhasil dibuat!';
        $js_notif = "showToast(".json_encode($pesan_akun, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).", false);";
    } catch (Throwable $e) {
        // Jangan tampilkan stack trace, SQL atau data pribadi pada dashboard NAS.
        $pesan_akun = $e instanceof EpicAkunException ? $e->getMessage() : 'Pembuatan akun gagal. Tidak ada akun baru yang disimpan. Silakan coba lagi atau hubungi pengelola server.';
        if (!($e instanceof EpicAkunException)) error_log('SI-EPIC V8: gagal membuat akun fasyankes ('.get_class($e).' / '.(int)$e->getCode().').');
        $js_notif = "showToast(".json_encode($pesan_akun, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).", true);";
    }
}

// =========================================================================
// PROSES RESET KATA SANDI
// =========================================================================
if (isset($_POST['reset_password'])) {
    $id_user_reset = intval($_POST['id_user_reset']);
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    
    $cek_role = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT role FROM users WHERE id_user = '$id_user_reset'"));
    if ($cek_role['role'] !== 'super_admin' || $is_super_admin) {
        mysqli_query($koneksi, "UPDATE users SET password = '$new_password' WHERE id_user = '$id_user_reset'");
        $js_notif = "showToast('✅ Kata sandi berhasil diatur ulang!', false);";
    } else {
        $js_notif = "showToast('❌ Akses ditolak mereset sandi Super Admin!', true);";
    }
}

// =========================================================================
// PROSES HAPUS, AKTIFKAN, DAN BEKUKAN (DENGAN ALASAN)
// =========================================================================
if (isset($_GET['hapus_user'])) {
    $id_u = intval($_GET['hapus_user']);
    $cek_super = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT role FROM users WHERE id_user = '$id_u'"));
    if ($cek_super && $cek_super['role'] !== 'super_admin') {
        mysqli_query($koneksi, "DELETE FROM users WHERE id_user = '$id_u'");
        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=hapus_sukses';</script>";
        exit;
    }
}

if (isset($_GET['aktifkan'])) {
    $id_a = intval($_GET['aktifkan']);
    mysqli_query($koneksi, "UPDATE users SET status_akun = 'aktif', alasan_blokir = NULL WHERE id_user = '$id_a'");
    echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=aktif_sukses';</script>";
    exit;
}

if (isset($_POST['submit_bekukan'])) {
    $id_b = intval($_POST['id_user_bekukan']);
    $alasan = mysqli_real_escape_string($koneksi, trim($_POST['alasan_blokir']));
    
    mysqli_query($koneksi, "UPDATE users SET status_akun = 'dibekukan', alasan_blokir = '$alasan' WHERE id_user = '$id_b' AND role != 'super_admin'");
    echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=beku_sukses';</script>";
    exit;
}

// =========================================================================
// CEK APAKAH SEDANG MEMBUKA HALAMAN "EDIT DATA" FASYANKES
// =========================================================================
$edit_faskes_uid = isset($_GET['edit_faskes']) ? intval($_GET['edit_faskes']) : 0;
$data_edit_faskes = null;
$last_upd_edit = [];
if ($edit_faskes_uid > 0) {
    $q_ef = mysqli_query($koneksi, "
        SELECT u.id_user, u.username, u.status_akun, f.*, k.nama_kabupaten
        FROM users u
        JOIN fasyankes f ON u.id_user = f.id_user
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
        WHERE u.id_user = '$edit_faskes_uid' AND u.role = 'fasyankes'
        LIMIT 1
    ");
    if ($q_ef && mysqli_num_rows($q_ef) > 0) {
        $data_edit_faskes = mysqli_fetch_assoc($q_ef);
        $idf_e = intval($data_edit_faskes['id_fasyankes']);
        $q_lu = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_fasyankes = '$idf_e' ORDER BY id_update DESC LIMIT 1");
        if ($q_lu && mysqli_num_rows($q_lu) > 0) {
            $last_upd_edit = mysqli_fetch_assoc($q_lu);
        }
    }
}

$q_kab = mysqli_query($koneksi, "SELECT * FROM kabupaten_kota ORDER BY nama_kabupaten ASC");
?>

<?php if ($edit_faskes_uid > 0 && $data_edit_faskes): ?>
    <!-- =========================================================================
         HALAMAN KHUSUS: EDIT SEMUA DATA FASYANKES (LENGKAP SEPERTI UPDATE DATA)
         ========================================================================= -->
    <?php
    $e_alamat        = $last_upd_edit['alamat_lengkap'] ?? ($data_edit_faskes['alamat'] ?? ($data_edit_faskes['alamat_fasyankes'] ?? ''));
    $e_email         = $last_upd_edit['email_klinik'] ?? ($data_edit_faskes['email'] ?? '');
    $e_pimpinan      = $last_upd_edit['nama_pimpinan'] ?? ($data_edit_faskes['nama_pimpinan'] ?? '');
    $e_hp_pimpinan   = $last_upd_edit['no_hp_pimpinan'] ?? '';
    $e_izin_oss      = valDateAdmin($last_upd_edit['masa_berlaku_izin_oss'] ?? '');

    $e_dok1          = $last_upd_edit['nama_dok_1'] ?? '';
    $e_sip1          = valDateAdmin($last_upd_edit['sip_dok_1'] ?? '');
    $e_vacc1         = valDateAdmin($last_upd_edit['vacc_dok_1'] ?? '');

    $e_dok2          = $last_upd_edit['nama_dok_2'] ?? '';
    $e_sip2          = valDateAdmin($last_upd_edit['sip_dok_2'] ?? '');
    $e_vacc2         = valDateAdmin($last_upd_edit['vacc_dok_2'] ?? '');

    $e_dok3          = $last_upd_edit['nama_dok_3'] ?? '';
    $e_sip3          = valDateAdmin($last_upd_edit['sip_dok_3'] ?? '');
    $e_vacc3         = valDateAdmin($last_upd_edit['vacc_dok_3'] ?? '');

    $e_admin1        = $last_upd_edit['nama_admin'] ?? '';
    $e_hp_admin1     = $last_upd_edit['no_hp_admin'] ?? '';
    $e_admin2        = $last_upd_edit['nama_admin_2'] ?? '';
    $e_hp_admin2     = $last_upd_edit['no_hp_admin_2'] ?? '';
    $e_grup          = $last_upd_edit['grup_perwakilan'] ?? 'Sudah';
    $e_hp_perwakilan = $last_upd_edit['no_hp_perwakilan'] ?? '';

    $e_limbah_pt     = $last_upd_edit['pihak_ketiga_limbah'] ?? '';
    $e_limbah_tgl    = valDateAdmin($last_upd_edit['masa_berlaku_limbah'] ?? '');
    $e_tgl_perm      = valDateAdmin($last_upd_edit['tgl_surat_permohonan_bkk'] ?? '');
    $e_tgl_verif     = valDateAdmin($last_upd_edit['tgl_verifikasi_bkk'] ?? '');
    $e_penolakan     = $last_upd_edit['ada_penolakan'] ?? 'Tidak';
    $e_tgl_tolak     = valDateAdmin($last_upd_edit['tgl_surat_penolakan'] ?? '');
    $e_tgl_mou       = valDateAdmin($last_upd_edit['tgl_ttd_mou'] ?? '');
    $e_tgl_izin_bkk  = valDateAdmin($last_upd_edit['tgl_berlaku_izin_bkk'] ?? '');
    $e_tgl_apotik    = valDateAdmin($last_upd_edit['masa_berlaku_kerjasama_apotik'] ?? '');

    $ef_izin_lama    = $last_upd_edit['file_izin_bkk'] ?? '';
    $ef_surat_lama   = $last_upd_edit['file_surat_perubahan'] ?? '';
    $ef_lamp_lama    = $last_upd_edit['file_lampiran_perubahan'] ?? '';
    ?>

    <div class="card-box" style="border-left: 6px solid #0d9488;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="margin-bottom: 4px;">Edit Lengkap Data Fasyankes</h2>
                <p style="color: var(--text-muted); margin: 0;">
                    Mengelola profil, izin operasional, dokter vaksinator, admin, legalitas, dan berkas milik <b><?php echo htmlspecialchars($data_edit_faskes['nama_fasyankes']); ?></b>.
                </p>
            </div>
            <a href="index.php?menu=atur_pengguna" class="btn-action" style="background: #64748b; padding: 10px 18px;">&larr; Kembali ke Atur Pengguna</a>
        </div>
    </div>

    <form action="index.php?menu=atur_pengguna&edit_faskes=<?php echo $edit_faskes_uid; ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id_user_edit" value="<?php echo intval($data_edit_faskes['id_user']); ?>">
        <input type="hidden" name="id_faskes_edit" value="<?php echo intval($data_edit_faskes['id_fasyankes']); ?>">

        <!-- 1. PROFIL & AKUN FASYANKES -->
        <div class="card-box" style="border-top: 4px solid var(--color-cyan);">
            <h3 style="color: var(--color-cyan); margin-bottom: 16px;">1. Akun & Profil Fasyankes</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Username Login *</label>
                    <input type="text" name="username_baru" value="<?php echo htmlspecialchars($data_edit_faskes['username']); ?>" required>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Klinik / Rumah Sakit *</label>
                    <input type="text" name="nama_fasyankes" value="<?php echo htmlspecialchars($data_edit_faskes['nama_fasyankes']); ?>" required>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Lokasi (Kabupaten / Kota) *</label>
                    <select name="id_kabupaten" required>
                        <?php mysqli_data_seek($q_kab, 0); while ($k = mysqli_fetch_assoc($q_kab)): ?>
                            <option value="<?php echo $k['id_kabupaten']; ?>" <?php echo ($k['id_kabupaten'] == $data_edit_faskes['id_kabupaten']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($k['nama_kabupaten']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Email Klinik / RS (Realtime Buku ICV)</label>
                    <input type="email" name="email_klinik" value="<?php echo htmlspecialchars($e_email); ?>" placeholder="klinik@gmail.com">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nomor Surat Izin Operasional</label>
                    <input type="text" name="no_surat_izin" value="<?php echo htmlspecialchars($data_edit_faskes['no_surat_izin'] ?? ''); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Kadaluarsa Izin Fasyankes</label>
                    <input type="date" name="masa_berlaku_izin" value="<?php echo valDateAdmin($data_edit_faskes['masa_berlaku_izin'] ?? ''); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Status Operasional Fasyankes</label>
                    <select name="status_aktif">
                        <option value="aktif" <?php echo ($data_edit_faskes['status_aktif'] === 'aktif') ? 'selected' : ''; ?>>AKTIF</option>
                        <option value="menunggu_verifikasi" <?php echo ($data_edit_faskes['status_aktif'] === 'menunggu_verifikasi') ? 'selected' : ''; ?>>MENUNGGU VERIFIKASI</option>
                        <option value="nonaktif" <?php echo ($data_edit_faskes['status_aktif'] === 'nonaktif' || $data_edit_faskes['status_aktif'] === 'tidak_aktif') ? 'selected' : ''; ?>>TIDAK AKTIF / NONAKTIF</option>
                    </select>
                </div>
            </div>
            <div class="form-group-admin" style="margin-top: 16px; margin-bottom: 0;">
                <label>Alamat Lengkap Fasyankes</label>
                <textarea name="alamat_lengkap" rows="2" placeholder="Masukkan alamat lengkap jalan, nomor, kelurahan, kecamatan..."><?php echo htmlspecialchars($e_alamat); ?></textarea>
            </div>
        </div>

        <!-- 2. DATA PEMILIK / PIMPINAN -->
        <div class="card-box" style="border-top: 4px solid var(--color-teal);">
            <h3 style="color: var(--color-teal); margin-bottom: 16px;">2. Data Pemilik / Pimpinan</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Pemilik / Pimpinan / Penanggung Jawab</label>
                    <input type="text" name="nama_pimpinan" value="<?php echo htmlspecialchars($e_pimpinan); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nomor Handphone Pemilik / Pimpinan</label>
                    <input type="text" name="no_hp_pimpinan" value="<?php echo htmlspecialchars($e_hp_pimpinan); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Izin Faskes (OSS/DPMPTSP)</label>
                    <input type="date" name="masa_berlaku_izin_oss" value="<?php echo $e_izin_oss; ?>">
                </div>
            </div>
        </div>

        <!-- 3. DATA DOKTER VAKSINATOR (1, 2, 3) -->
        <div class="card-box" style="border-top: 4px solid var(--color-orange);">
            <h3 style="color: var(--color-orange); margin-bottom: 16px;">3. Data Dokter Vaksinator</h3>
            
            <h4 style="font-size: 14px; color: var(--text-dark); margin-bottom: 10px;">Dokter Vaksinator 1</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 15px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-strong);">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Dokter Vaksinator (1)</label>
                    <input type="text" name="nama_dok_1" value="<?php echo htmlspecialchars($e_dok1); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku SIP (1)</label>
                    <input type="date" name="sip_dok_1" value="<?php echo $e_sip1; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Vaccinology (1)</label>
                    <input type="date" name="vacc_dok_1" value="<?php echo $e_vacc1; ?>">
                </div>
            </div>

            <h4 style="font-size: 14px; color: var(--text-dark); margin-bottom: 10px;">Dokter Vaksinator 2 (Opsional)</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 15px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-strong);">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Dokter Vaksinator (2)</label>
                    <input type="text" name="nama_dok_2" value="<?php echo htmlspecialchars($e_dok2); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku SIP (2)</label>
                    <input type="date" name="sip_dok_2" value="<?php echo $e_sip2; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Vaccinology (2)</label>
                    <input type="date" name="vacc_dok_2" value="<?php echo $e_vacc2; ?>">
                </div>
            </div>

            <h4 style="font-size: 14px; color: var(--text-dark); margin-bottom: 10px;">Dokter Vaksinator 3 (Opsional)</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 15px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Dokter Vaksinator (3)</label>
                    <input type="text" name="nama_dok_3" value="<?php echo htmlspecialchars($e_dok3); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku SIP (3)</label>
                    <input type="date" name="sip_dok_3" value="<?php echo $e_sip3; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Vaccinology (3)</label>
                    <input type="date" name="vacc_dok_3" value="<?php echo $e_vacc3; ?>">
                </div>
            </div>
        </div>

        <!-- 4. ADMIN & PERWAKILAN GRUP -->
        <div class="card-box" style="border-top: 4px solid #ec4899;">
            <h3 style="color: #db2777; margin-bottom: 16px;">4. Admin & Perwakilan Grup</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Admin Utama</label>
                    <input type="text" name="nama_admin" value="<?php echo htmlspecialchars($e_admin1); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Kontak Admin Utama</label>
                    <input type="text" name="no_hp_admin" value="<?php echo htmlspecialchars($e_hp_admin1); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Nama Admin Tambahan (Opsional)</label>
                    <input type="text" name="nama_admin_2" value="<?php echo htmlspecialchars($e_admin2); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Kontak Admin Tambahan (Opsional)</label>
                    <input type="text" name="no_hp_admin_2" value="<?php echo htmlspecialchars($e_hp_admin2); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Status Perwakilan Grup ICV</label>
                    <select name="grup_perwakilan">
                        <option value="Sudah" <?php echo ($e_grup === 'Sudah') ? 'selected' : ''; ?>>Sudah ada perwakilan</option>
                        <option value="Belum" <?php echo ($e_grup === 'Belum') ? 'selected' : ''; ?>>Belum ada perwakilan</option>
                    </select>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Kontak Perwakilan Belum Masuk Grup</label>
                    <input type="text" name="no_hp_perwakilan" value="<?php echo htmlspecialchars($e_hp_perwakilan); ?>">
                </div>
            </div>
        </div>

        <!-- 5. LEGALITAS, LIMBAH & BKK -->
        <div class="card-box" style="border-top: 4px solid #8b5cf6;">
            <h3 style="color: #7c3aed; margin-bottom: 16px;">5. Legalitas, Limbah B3 & BKK</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>PT Pengelola Limbah B3</label>
                    <input type="text" name="pihak_ketiga_limbah" value="<?php echo htmlspecialchars($e_limbah_pt); ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Limbah B3</label>
                    <input type="date" name="masa_berlaku_limbah" value="<?php echo $e_limbah_tgl; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Tgl Surat Permohonan ke BKK</label>
                    <input type="date" name="tgl_surat_permohonan_bkk" value="<?php echo $e_tgl_perm; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Tgl Verifikasi oleh BKK</label>
                    <input type="date" name="tgl_verifikasi_bkk" value="<?php echo $e_tgl_verif; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Tgl TTD MOU dengan BKK</label>
                    <input type="date" name="tgl_ttd_mou" value="<?php echo $e_tgl_mou; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Izin dari BKK</label>
                    <input type="date" name="tgl_berlaku_izin_bkk" value="<?php echo $e_tgl_izin_bkk; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Apakah Ada Penolakan?</label>
                    <select name="ada_penolakan">
                        <option value="Tidak" <?php echo ($e_penolakan === 'Tidak') ? 'selected' : ''; ?>>Tidak</option>
                        <option value="Ya" <?php echo ($e_penolakan === 'Ya') ? 'selected' : ''; ?>>Ya</option>
                    </select>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Tgl Surat Penolakan (Jika Ya)</label>
                    <input type="date" name="tgl_surat_penolakan" value="<?php echo $e_tgl_tolak; ?>">
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Masa Berlaku Kerjasama Apotik</label>
                    <input type="date" name="masa_berlaku_kerjasama_apotik" value="<?php echo $e_tgl_apotik; ?>">
                </div>
            </div>
        </div>

        <!-- 6. BERKAS & DOKUMEN PENDUKUNG -->
        <div class="card-box" style="border-top: 4px solid #0284c7;">
            <h3 style="color: #0284c7; margin-bottom: 16px;">6. Berkas & Dokumen Pendukung</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Berkas Izin Vaksinasi & ICV BKK</label>
                    <input type="file" name="file_izin_bkk" accept=".pdf,image/*">
                    <?php if (!empty($ef_izin_lama)): ?>
                        <div style="margin-top: 6px; font-size: 12.5px;">
                            <a href="../uploads/permohonan/<?php echo rawurlencode($ef_izin_lama); ?>" target="_blank" style="color: #0284c7; font-weight: 700;">Lihat / Unduh Dokumen Saat Ini</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Surat Permohonan Perubahan Data</label>
                    <input type="file" name="file_surat_perubahan" accept=".pdf,image/*">
                    <?php if (!empty($ef_surat_lama)): ?>
                        <div style="margin-top: 6px; font-size: 12.5px;">
                            <a href="../uploads/permohonan/<?php echo rawurlencode($ef_surat_lama); ?>" target="_blank" style="color: #4f46e5; font-weight: 700;">Lihat / Unduh Surat Saat Ini</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group-admin" style="margin-bottom: 0;">
                    <label>Lampiran Perubahan Data</label>
                    <input type="file" name="file_lampiran_perubahan" accept=".pdf,.zip,.rar,image/*">
                    <?php if (!empty($ef_lamp_lama)): ?>
                        <div style="margin-top: 6px; font-size: 12.5px;">
                            <a href="../uploads/permohonan/<?php echo rawurlencode($ef_lamp_lama); ?>" target="_blank" style="color: #0d9488; font-weight: 700;">Lihat / Unduh Lampiran Saat Ini</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 12px; justify-content: flex-end; margin-bottom: 30px;">
            <a href="index.php?menu=atur_pengguna" class="btn-action" style="background: #64748b;">Batal</a>
            <button type="submit" name="simpan_edit_data_faskes" class="btn-submit-admin" style="background: #0d9488; font-size: 15px;">Simpan Semua Perubahan Data Fasyankes</button>
        </div>
    </form>

<?php else: ?>
    <!-- =========================================================================
         HALAMAN UTAMA ATUR PENGGUNA (SUPER ADMIN)
         ========================================================================= -->
    <?php
    $fasyankes_pending = mysqli_query($koneksi, "
        SELECT f.*, k.nama_kabupaten, pib.id_pengajuan as izin_valid 
        FROM fasyankes f 
        JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
        LEFT JOIN pengajuan_izin_baru pib ON f.no_surat_izin = pib.nomor_surat_izin AND f.masa_berlaku_izin = pib.masa_kadaluarsa_izin AND pib.status_pengajuan = 'diterima'
        WHERE f.status_aktif = 'menunggu_verifikasi' 
        ORDER BY f.created_at ASC
    ");

    $query_admin = mysqli_query($koneksi, "SELECT * FROM users WHERE role IN ('super_admin', 'admin', 'arsiparis') ORDER BY FIELD(role, 'super_admin', 'admin', 'arsiparis'), username ASC");

    $query_faskes = mysqli_query($koneksi, "
        SELECT u.*, f.id_fasyankes AS profil_id, f.nama_fasyankes, f.email, f.status_aktif, f.masa_berlaku_izin, k.nama_kabupaten, 
               COALESCE(f.dibuat_oleh, u.dibuat_oleh, 'Sistem / Mandiri') as verifikator 
        FROM users u 
        LEFT JOIN fasyankes f ON u.id_user = f.id_user 
        LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
        WHERE u.role = 'fasyankes' 
        ORDER BY u.username ASC
    ");
    ?>

    <div class="card-box" style="border-left: 6px solid var(--color-orange);">
        <h2>Manajemen Pengguna & Verifikasi Akun (Super Admin)</h2>
        <p style="color: var(--text-light); margin-top: 5px;">Verifikasi permohonan akun Fasyankes baru, kelola hak akses Pegawai (Admin, Arsiparis, Super Admin), serta perbarui data Fasyankes.</p>
    </div>

    <!-- 1. PERMOHONAN PEMBUATAN AKUN FASYANKES BARU (PALING ATAS) -->
    <div class="card-box" style="border-top: 4px solid var(--color-cyan);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 6px;">
            <h3 style="margin: 0; color: var(--text-main);">Permohonan Pembuatan Akun Fasyankes Baru</h3>
            <?php $jml_pending_akun = ($fasyankes_pending) ? mysqli_num_rows($fasyankes_pending) : 0; ?>
            <?php if ($jml_pending_akun > 0): ?>
                <span class="badge-pending"><?php echo $jml_pending_akun; ?> MENUNGGU VERIFIKASI</span>
            <?php endif; ?>
        </div>
        <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
            Verifikasi kecocokan data izin operasional sebelum menyetujui akses akun Fasyankes baru.
        </p>

        <?php if ($jml_pending_akun > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Data Fasyankes & Pimpinan</th>
                        <th>Lokasi (Kab/Kota)</th>
                        <th>Detail Surat Izin Operasional</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fp = mysqli_fetch_assoc($fasyankes_pending)): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 800; color: var(--text-main); font-size: 15px; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($fp['nama_fasyankes']); ?>
                            </div>
                            <div style="font-size: 13px; color: var(--text-muted); font-weight: 600;">
                                Pimpinan: <span style="color: var(--text-dark);"><?php echo htmlspecialchars($fp['nama_pimpinan'] ?? 'Belum ada data'); ?></span>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-dark); font-size: 14px;">
                                <?php echo htmlspecialchars($fp['nama_kabupaten']); ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-dark); font-size: 14px; margin-bottom: 4px;">
                                No. <?php echo htmlspecialchars($fp['no_surat_izin']); ?>
                            </div>
                            <div style="font-size: 12px; color: var(--rose-strong); font-weight: 800; margin-bottom: 8px;">
                                Exp: 
                                <?php 
                                    $exp_date = isset($fp['masa_berlaku_izin']) ? $fp['masa_berlaku_izin'] : null;
                                    echo ($exp_date && $exp_date != '0000-00-00') ? date('d F Y', strtotime($exp_date)) : 'Data Tanggal Tidak Tersedia';
                                ?>
                            </div>
                            <?php if (!empty($fp['izin_valid'])): ?>
                                <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; border: 1px solid rgba(16, 185, 129, 0.2);">
                                    ✅ Fasyankes sudah diberi izin (Data Sinkron)
                                </div>
                            <?php else: ?>
                                <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: bold; display: inline-block; border: 1px solid rgba(239, 68, 68, 0.2);">
                                    ⚠️ Data izin tidak cocok / belum disetujui
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge-pending" style="display: inline-block;">MENUNGGU</span>
                        </td>
                        <td style="text-align: center;">
                            <div style="display: flex; gap: 8px; justify-content: center;">
                                <a href="index.php?menu=atur_pengguna&aksi_verif_baru=verifikasi&id_faskes=<?php echo $fp['id_fasyankes']; ?>" class="btn-aksi btn-acc" style="padding: 9px 14px; font-size: 12px;" onclick="return confirm('Apakah Anda yakin data ini valid dan ingin menyetujui akun ini?');">
                                    Setujui
                                </a>
                                <a href="index.php?menu=atur_pengguna&aksi_verif_baru=tolak&id_faskes=<?php echo $fp['id_fasyankes']; ?>" class="btn-aksi btn-rej" style="padding: 9px 14px; font-size: 12px;" onclick="return confirm('Yakin ingin menolak permohonan akun fasyankes ini?');">
                                    Tolak
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div style="text-align: center; padding: 26px 20px; background: var(--surface-2); border-radius: 12px; border: 2px dashed var(--border-strong);">
                <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Tidak ada permohonan akun fasyankes baru yang menunggu verifikasi saat ini.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- 2. FORM PEMBUATAN AKUN PEGAWAI & FASYANKES MANUAL -->
    <div class="grid-cards" style="margin-bottom: 24px; align-items: start;">
        <div class="card-box" style="margin-bottom: 0;">
            <h3 style="margin-bottom: 15px; color: var(--color-teal);">+ Tambah Akun Pegawai (Admin / Arsiparis / Super Admin)</h3>
            <form action="index.php?menu=atur_pengguna" method="POST">
                <div class="form-group-admin">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Username...">
                </div>
                <div class="form-group-admin">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Password...">
                </div>
                <div class="form-group-admin">
                    <label>Role / Hak Akses Akun</label>
                    <select name="role_admin" required>
                        <option value="admin">Admin / Pegawai Internal</option>
                        <option value="arsiparis">Arsiparis (Beranda, Lapbul, Permohonan & Daftar Fasyankes)</option>
                        <?php if ($is_super_admin): ?>
                            <option value="super_admin">Super Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" name="tambah_admin" class="btn-submit-admin" style="background-color: var(--color-teal); width: 100%;">Buat Akun Pegawai</button>
            </form>
        </div>

        <div class="card-box" style="margin-bottom: 0; border-top: 4px solid var(--color-orange);">
            <h3 style="margin-bottom: 15px; color: var(--color-orange);">+ Buat Akun Fasyankes Manual</h3>
            <form id="form-akun-fasyankes" action="index.php?menu=atur_pengguna" method="POST">
                <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group-admin">
                        <label>Username Login</label>
                        <input type="text" name="username" id="manualUsername" required maxlength="50" placeholder="Misal: klinik_sehat">
                    </div>
                    <div class="form-group-admin">
                        <label>Password Login</label>
                        <input type="password" name="password" required placeholder="Password...">
                    </div>
                    <div class="form-group-admin">
                        <label>Nama Instansi / Klinik</label>
                        <input type="text" name="nama_fasyankes" required maxlength="150" placeholder="Klinik Pratama Sehat">
                    </div>
                    <div class="form-group-admin">
                        <label>Email / Gmail Klinik</label>
                        <input type="email" name="email" required maxlength="150" placeholder="kliniksehat@gmail.com">
                    </div>
                    <div class="form-group-admin">
                        <label>Pilih Wilayah</label>
                        <select name="id_kabupaten" required>
                            <option value="">-- Pilih Kab/Kota --</option>
                            <?php mysqli_data_seek($q_kab, 0); while($k = mysqli_fetch_assoc($q_kab)): ?>
                                <option value="<?php echo $k['id_kabupaten']; ?>"><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group-admin">
                        <label>Masa Berlaku Izin (hari terakhir aktif)</label>
                        <input type="date" name="masa_berlaku" required>
                    </div>
                    <div class="form-group-admin" style="grid-column: span 2;">
                        <label>Nama Pimpinan / Penanggung Jawab (Opsional)</label>
                        <input type="text" name="nama_pimpinan" maxlength="150" placeholder="Nama pimpinan klinik">
                    </div>
                    <div class="form-group-admin" style="grid-column: span 2;">
                        <label>No Surat Izin (Opsional)</label>
                        <input type="text" name="no_surat_izin" maxlength="100" placeholder="Nomor izin operasional...">
                    </div>
                </div>
                <label style="display:flex;align-items:flex-start;gap:9px;font-size:12px;line-height:1.5;margin:10px 0 14px;color:var(--text-muted);">
                    <input type="checkbox" name="pulihkan_akun" value="1" style="width:auto;margin-top:3px;">
                    <span>Pulihkan username lama hanya jika akun klinik gagal dibuat sebelumnya (belum memiliki profil). Password akan diganti dengan password yang diisi di atas. Akun yang sudah memiliki profil tidak akan diubah.</span>
                </label>
                <button type="submit" name="tambah_faskes" class="btn-submit-admin" style="background-color: var(--color-orange); width: 100%;">Buat Akun Fasyankes</button>
            </form>
        </div>
    </div>

    <!-- 3. TABEL AKUN PEGAWAI (SUPER ADMIN, ADMIN & ARSIPARIS) -->
    <div class="card-box" style="border-top: 4px solid var(--color-teal);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <h3>Daftar Akun Super Admin, Admin & Arsiparis</h3>
            <input type="text" id="searchAdmin" placeholder="🔍 Cari Pegawai / Role..." style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; width: 260px; background: var(--surface-2);">
        </div>
        <div class="table-responsive">
            <table id="tableAdmin">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username Login</th>
                        <th>Role / Status</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($a = mysqli_fetch_assoc($query_admin)): ?>
                    <tr class="tr-admin">
                        <td><?php echo $no++; ?></td>
                        <td><b><?php echo htmlspecialchars($a['username']); ?></b></td>
                        <td>
                            <?php if ($a['role'] === 'super_admin'): ?>
                                <span class="badge-aktif" style="background: var(--color-orange); color: white;">SUPER ADMIN</span>
                            <?php elseif ($a['role'] === 'arsiparis'): ?>
                                <span class="badge-aktif" style="background: #6366f1; color: white;">ARSIPARIS</span>
                            <?php else: ?>
                                <span class="badge-aktif" style="background: var(--color-teal); color: white;">ADMIN</span>
                            <?php endif; ?>
                            <?php if ($a['status_akun'] === 'dibekukan'): ?>
                                <span class="badge-nonaktif" style="background: #ff9800; color: white; margin-left: 5px;">DIBEKUKAN</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size: 13px; color: var(--text-dark); font-weight: 600;">
                                <?php echo htmlspecialchars(!empty($a['dibuat_oleh']) ? $a['dibuat_oleh'] : 'Sistem Utama'); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                <button type="button" onclick="openRoleModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($a['role'], ENT_QUOTES); ?>')" class="btn-aksi" style="background: #4f46e5; color: white; border: none; cursor: pointer; padding: 6px 11px; font-size: 12px;">Ubah Role</button>
                                <button type="button" onclick="openResetModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username'], ENT_QUOTES); ?>')" class="btn-aksi" style="background: var(--color-cyan); color: white; border: none; cursor: pointer; padding: 6px 11px; font-size: 12px;">Reset Sandi</button>
                                <?php if ($a['role'] !== 'super_admin'): ?>
                                    <?php if ($a['status_akun'] === 'aktif'): ?>
                                        <button type="button" onclick="openBekukanModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username'], ENT_QUOTES); ?>')" class="btn-aksi" style="background: #ff9800; color: white; border:none; cursor:pointer; padding: 6px 11px; font-size: 12px;">Bekukan</button>
                                    <?php else: ?>
                                        <a href="index.php?menu=atur_pengguna&aktifkan=<?php echo $a['id_user']; ?>" class="btn-aksi btn-acc" style="padding: 6px 11px; font-size: 12px;">Aktifkan</a>
                                    <?php endif; ?>
                                    <a href="index.php?menu=atur_pengguna&hapus_user=<?php echo $a['id_user']; ?>" class="btn-aksi btn-rej" style="padding: 6px 11px; font-size: 12px;" onclick="return confirm('Yakin ingin menghapus akun pegawai ini secara permanen?')">Hapus</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. TABEL AKUN FASYANKES -->
    <div class="card-box" style="border-top: 4px solid var(--color-cyan);">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px;">
            <h3>Daftar Akun Fasyankes Wilayah</h3>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <select id="exportFilterKab" style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2); width: auto; min-width: 195px; margin: 0;">
                    <option value="all">Semua Wilayah</option>
                    <?php mysqli_data_seek($q_kab, 0); while($k = mysqli_fetch_assoc($q_kab)): ?>
                        <option value="<?php echo $k['id_kabupaten']; ?>"><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="button" onclick="exportData('excel')" class="btn-aksi" style="background: #10b981; color: white; border:none; cursor:pointer; padding: 10px 15px; width: auto;">&#128229; Unduh Excel</button>
                <button type="button" onclick="exportData('pdf')" class="btn-aksi" style="background: #f43f5e; color: white; border:none; cursor:pointer; padding: 10px 15px; width: auto;">&#128196; Unduh PDF</button>
            </div>
        </div>
        
        <div style="margin-bottom: 15px;">
            <input type="text" id="searchFaskes" placeholder="🔍 Cari Username, Instansi, Email, atau Wilayah..." style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; width: 100%; max-width: 420px; background: var(--surface-2);">
        </div>

        <div class="table-responsive">
            <table id="tableFaskes">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Instansi / Klinik</th>
                        <th>Email Klinik</th>
                        <th>Wilayah</th>
                        <th>Kadaluarsa Izin</th>
                        <th>Status</th>
                        <th>Dibuat / Diverifikasi Oleh</th>
                        <th style="min-width: 215px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($f = mysqli_fetch_assoc($query_faskes)): ?>
                    <tr class="tr-faskes">
                        <td><b><?php echo htmlspecialchars($f['username']); ?></b></td>
                        <td><?php echo htmlspecialchars($f['nama_fasyankes'] ?? '-'); ?></td>
                        <td>
                            <?php if (!empty($f['email'])): ?>
                                <span style="font-size: 13px; color: #0369a1; font-weight: 600;">
                                    <?php echo htmlspecialchars($f['email']); ?>
                                </span>
                            <?php else: ?>
                                <span style="font-size: 12px; color: var(--text-muted); font-style: italic;">Belum ada email</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($f['nama_kabupaten'] ?? '-'); ?></td>
                        <td>
                            <?php 
                                if ($f['masa_berlaku_izin'] && $f['masa_berlaku_izin'] != '0000-00-00') {
                                    $tgl = date('Y-m-d');
                                    if ($f['masa_berlaku_izin'] >= $tgl) {
                                        echo "<span style='color: var(--mint-strong); font-weight:700;'>".date('d M Y', strtotime($f['masa_berlaku_izin']))."</span>";
                                    } else {
                                        echo "<span style='color: var(--rose-strong); font-weight:700;'>".date('d M Y', strtotime($f['masa_berlaku_izin']))." (Habis)</span>";
                                    }
                                } else {
                                    echo "<span style='color: var(--text-muted); font-size:12px;'>Belum Diatur</span>";
                                }
                            ?>
                        </td>
                        <td>
                            <?php if (empty($f['profil_id'])): ?>
                                <span class="badge-pending">PROFIL BELUM LENGKAP</span>
                            <?php elseif ($f['status_aktif'] === 'aktif'): ?>
                                <span class="badge-aktif">AKTIF</span>
                            <?php elseif ($f['status_aktif'] === 'menunggu_verifikasi'): ?>
                                <span class="badge-pending">MENUNGGU</span>
                            <?php else: ?>
                                <span class="badge-nonaktif">TIDAK AKTIF</span>
                            <?php endif; ?>
                            
                            <?php if ($f['status_akun'] === 'dibekukan'): ?>
                                <br><span class="badge-nonaktif" style="background: #ff9800; color: white; margin-top: 6px; display: inline-block;">AKUN DIBEKUKAN</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size: 13px; color: var(--text-dark); font-weight: 600; display: inline-block; background: var(--surface-2); padding: 4px 10px; border-radius: 6px; border: 1px solid var(--border);">
                                👤 <?php echo htmlspecialchars($f['verifikator']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="aksi-grid-2x2">
                                <?php if (empty($f['profil_id'])): ?>
                                    <a href="#form-akun-fasyankes" class="btn-aksi" style="background:#0d9488;color:white;" data-username="<?=epic_h($f['username'])?>" onclick="document.getElementById('manualUsername').value=this.dataset.username;">Lengkapi Profil</a>
                                <?php else: ?>
                                <a href="index.php?menu=atur_pengguna&edit_faskes=<?php echo $f['id_user']; ?>" class="btn-aksi" style="background: #0d9488; color: white; border: none; cursor: pointer;">Edit Data</a>
                                <?php endif; ?>
                                <button type="button" onclick="openResetModal(<?php echo $f['id_user']; ?>, '<?php echo htmlspecialchars($f['username'], ENT_QUOTES); ?>')" class="btn-aksi" style="background: var(--color-cyan); color: white; border: none; cursor: pointer;">Reset Sandi</button>
                                <?php if ($f['status_akun'] === 'aktif'): ?>
                                    <button type="button" onclick="openBekukanModal(<?php echo $f['id_user']; ?>, '<?php echo htmlspecialchars($f['username'], ENT_QUOTES); ?>')" class="btn-aksi" style="background: #ff9800; color: white; border: none; cursor: pointer;">Bekukan</button>
                                <?php else: ?>
                                    <a href="index.php?menu=atur_pengguna&aktifkan=<?php echo $f['id_user']; ?>" class="btn-aksi btn-acc">Aktifkan</a>
                                <?php endif; ?>
                                <a href="index.php?menu=atur_pengguna&hapus_user=<?php echo $f['id_user']; ?>" class="btn-aksi btn-rej" onclick="return confirm('PERINGATAN: Menghapus akun ini juga akan menghapus seluruh data laporan dan profil fasyankes ini secara permanen!')">Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL 1: RESET PASSWORD -->
    <div id="modalResetPassword" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
        <div style="background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 400px; position: relative; animation: slideDown 0.3s ease-out;">
            <span onclick="closeResetModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
            <h3 style="color: var(--text-main); margin-bottom: 20px; text-align: center;">Atur Ulang Kata Sandi</h3>
            <form action="index.php?menu=atur_pengguna" method="POST">
                <input type="hidden" name="id_user_reset" id="id_user_reset">
                <div class="form-group-admin">
                    <label>Username</label>
                    <input type="text" id="username_reset" readonly style="background: var(--surface-2); color: var(--text-muted); cursor: not-allowed;">
                </div>
                <div class="form-group-admin">
                    <label>Kata Sandi Baru</label>
                    <input type="password" name="new_password" required placeholder="Masukkan sandi baru...">
                </div>
                <button type="submit" name="reset_password" class="btn-submit-admin" style="background: linear-gradient(135deg, var(--primary), var(--primary-2)); width: 100%; margin-top: 10px;">Simpan Sandi Baru</button>
            </form>
        </div>
    </div>

    <!-- MODAL 2: ALASAN BEKUKAN AKUN -->
    <div id="modalBekukanAkun" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
        <div style="background: var(--surface); border: 1px solid var(--color-orange); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 450px; position: relative; animation: slideDown 0.3s ease-out;">
            <span onclick="closeBekukanModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
            <h3 style="color: var(--color-orange); margin-bottom: 10px; text-align: center;">🔒 Konfirmasi Penonaktifan</h3>
            <p style="text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
                Akun <b id="username_bekukan_label" style="color: var(--text-main);"></b> akan dibekukan dan dibatasi akses menunya.
            </p>
            <form action="index.php?menu=atur_pengguna" method="POST">
                <input type="hidden" name="id_user_bekukan" id="id_user_bekukan">
                <div class="form-group-admin">
                    <label style="color: var(--text-dark); font-weight: bold;">Alasan Penonaktifan (Wajib):</label>
                    <textarea name="alasan_blokir" rows="4" required placeholder="Tulis alasan pelanggaran atau mengapa akun ini dibekukan agar diketahui oleh pengguna..." style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ccc; font-family: inherit; margin-top: 8px;"></textarea>
                </div>
                <button type="submit" name="submit_bekukan" class="btn-submit-admin" style="background: #ff9800; width: 100%; margin-top: 10px; font-size: 15px;">Ya, Bekukan Akun Ini</button>
            </form>
        </div>
    </div>

    <!-- MODAL 3: EDIT HAK AKSES (ROLE) AKUN PEGAWAI -->
    <div id="modalEditRole" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.45); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
        <div style="background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 420px; position: relative; animation: slideDown 0.3s ease-out;">
            <span onclick="closeRoleModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
            <h3 style="color: #4f46e5; margin-bottom: 18px; text-align: center;">Edit Hak Akses Akun Pegawai</h3>
            <form action="index.php?menu=atur_pengguna" method="POST">
                <input type="hidden" name="id_user_role" id="id_user_role">
                <div class="form-group-admin">
                    <label>Username Pegawai</label>
                    <input type="text" id="username_role_label" readonly style="background: var(--surface-2); color: var(--text-muted); cursor: not-allowed;">
                </div>
                <div class="form-group-admin">
                    <label>Pilih Hak Akses Baru</label>
                    <select name="role_baru_pegawai" id="role_baru_select" required>
                        <option value="admin">Admin / Pegawai Internal</option>
                        <option value="arsiparis">Arsiparis</option>
                        <?php if ($is_super_admin): ?>
                            <option value="super_admin">Super Admin</option>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" name="ubah_role_pegawai" class="btn-submit-admin" style="background: #4f46e5; width: 100%; margin-top: 8px;">Simpan Perubahan Role</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<style>
@keyframes slideDown { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
@keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
.toast-popup {
    display: none; position: fixed; bottom: 30px; right: 30px; z-index: 99999;
    padding: 16px 24px; border-radius: 8px; color: white; font-weight: bold; font-size: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2); animation: slideInRight 0.4s ease-out;
}
.aksi-grid-2x2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(96px, 1fr));
    gap: 6px;
    min-width: 200px;
}
.aksi-grid-2x2 .btn-aksi {
    width: 100%;
    padding: 6px 10px;
    font-size: 12px;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
    box-sizing: border-box;
    margin: 0;
}
</style>
<div id="toastPopup" class="toast-popup"><span id="toastText"></span></div>

<script>
function showToast(message, isError = false) {
    const toast = document.getElementById('toastPopup');
    document.getElementById('toastText').innerText = message;
    toast.style.background = isError ? 'linear-gradient(135deg, #ef4444, #dc2626)' : 'linear-gradient(135deg, #10b981, #059669)';
    toast.style.display = 'block';
    setTimeout(() => { toast.style.display = 'none'; }, 4500);
}

<?php if (!empty($js_notif)) echo $js_notif; ?>

document.addEventListener("DOMContentLoaded", function() {
    var searchAdmin = document.getElementById("searchAdmin");
    if (searchAdmin) {
        searchAdmin.addEventListener("keyup", function() {
            let keyword = this.value.toLowerCase();
            let rows = document.querySelectorAll("#tableAdmin .tr-admin");
            rows.forEach(function(row) {
                let text = row.cells[1].textContent.toLowerCase() + " " + row.cells[2].textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? "" : "none";
            });
        });
    }

    var searchFaskes = document.getElementById("searchFaskes");
    if (searchFaskes) {
        searchFaskes.addEventListener("keyup", function() {
            let keyword = this.value.toLowerCase();
            let rows = document.querySelectorAll("#tableFaskes .tr-faskes");
            rows.forEach(function(row) {
                let text = row.cells[0].textContent.toLowerCase() + " " + 
                           row.cells[1].textContent.toLowerCase() + " " + 
                           row.cells[2].textContent.toLowerCase() + " " + 
                           row.cells[3].textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? "" : "none";
            });
        });
    }
});

function openResetModal(id, username) {
    document.getElementById('id_user_reset').value = id;
    document.getElementById('username_reset').value = username;
    document.getElementById('modalResetPassword').style.display = 'flex';
}
function closeResetModal() { document.getElementById('modalResetPassword').style.display = 'none'; }

function openBekukanModal(id, username) {
    document.getElementById('id_user_bekukan').value = id;
    document.getElementById('username_bekukan_label').innerText = username;
    document.getElementById('modalBekukanAkun').style.display = 'flex';
}
function closeBekukanModal() { document.getElementById('modalBekukanAkun').style.display = 'none'; }

function openRoleModal(id, username, currentRole) {
    document.getElementById('id_user_role').value = id;
    document.getElementById('username_role_label').value = username;
    document.getElementById('role_baru_select').value = currentRole;
    document.getElementById('modalEditRole').style.display = 'flex';
}
function closeRoleModal() { document.getElementById('modalEditRole').style.display = 'none'; }

function exportData(tipe) {
    var kab = document.getElementById('exportFilterKab').value;
    var url = "index.php?menu=atur_pengguna&export=" + encodeURIComponent(tipe) + "&kab=" + encodeURIComponent(kab);
    // Buka tab cetak saat klik (mencegah popup blocker), lalu ambil payload
    // dari rute admin yang sudah ada. Dashboard tidak disalin ke tab cetak.
    var popup = tipe === 'pdf' ? window.open('', '_blank') : null;
    if (tipe === 'pdf' && !popup) {
        alert('Izinkan pop-up browser untuk membuka laporan PDF.');
        return;
    }
    if (popup) {
        popup.document.title = 'Menyiapkan laporan';
        popup.document.body.textContent = 'Menyiapkan laporan cetak...';
    }
    fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.text();
        })
        .then(function (html) {
            var match = html.match(/<script type="application\/json" id="si-epic-export-payload">([\s\S]*?)<\/script>/);
            if (!match) throw new Error('Respons ekspor tidak ditemukan. Periksa sesi login.');
            var data = JSON.parse(match[1]);
            if (data.error) throw new Error(data.error);
            if (data.type !== tipe || typeof data.content !== 'string') throw new Error('Data ekspor tidak valid.');
            if (tipe === 'pdf') {
                if (popup.closed) return;
                popup.document.open();
                popup.document.write(data.content);
                popup.document.close();
            } else {
                var binary = atob(data.content);
                var bytes = new Uint8Array(binary.length);
                for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                var blob = new Blob([bytes], {type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
                var href = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = href;
                link.download = data.filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(href); }, 30000);
            }
        })
        .catch(function (error) {
            if (popup && !popup.closed) popup.close();
            alert('Ekspor gagal: ' + error.message);
        });
}
</script>