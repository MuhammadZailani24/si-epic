<?php
include __DIR__ . '/../config/koneksi.php';
include_once __DIR__ . '/../config/wa_fonnte.php';

$id_user = intval($_SESSION['id_user']);
$q_faskes = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten FROM fasyankes f JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten WHERE f.id_user = '$id_user' LIMIT 1");
$faskes = mysqli_fetch_assoc($q_faskes);
$id_faskes = intval($faskes['id_fasyankes']);

$kategori    = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$pesan_notif = "";

// =========================================================================
// AUTO-PATCH: Pastikan tabel "pengaturan_sistem" ada untuk fitur lock/unlock
// =========================================================================
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'pengaturan_sistem'");
if ($cek_tabel && mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "CREATE TABLE pengaturan_sistem (id INT(11) AUTO_INCREMENT PRIMARY KEY, nama_pengaturan VARCHAR(50), status VARCHAR(20))");
    mysqli_query($koneksi, "INSERT INTO pengaturan_sistem (nama_pengaturan, status) VALUES ('kunci_stok_icv', 'buka')");
}

// =========================================================================
// AUTO-PATCH: Kolom lengkap & status approval pada "update_data_fasyankes"
// =========================================================================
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
        'status_verifikasi'       => "VARCHAR(20) NOT NULL DEFAULT 'menunggu'",
        'catatan_admin'           => "TEXT NULL",
        'diverifikasi_oleh'       => "VARCHAR(100) NULL",
        'tgl_verifikasi_admin'    => "DATETIME NULL",
    ];
    $existing_cols = [];
    $q_cols = mysqli_query($koneksi, "SHOW COLUMNS FROM update_data_fasyankes");
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $existing_cols[] = $c['Field'];
    }
    $baru_tambah_status = !in_array('status_verifikasi', $existing_cols);
    foreach ($kolom_wajib as $col => $def) {
        if (!in_array($col, $existing_cols)) {
            mysqli_query($koneksi, "ALTER TABLE update_data_fasyankes ADD COLUMN `$col` $def");
        }
    }
    if ($baru_tambah_status) {
        mysqli_query($koneksi, "UPDATE update_data_fasyankes SET status_verifikasi = 'disetujui' WHERE status_verifikasi = 'menunggu'");
    }
}

// =========================================================================
// AUTO-PATCH: Kolom target_url & ref_id pada "log_aktivitas"
// =========================================================================
$cek_tbl_log = mysqli_query($koneksi, "SHOW TABLES LIKE 'log_aktivitas'");
if ($cek_tbl_log && mysqli_num_rows($cek_tbl_log) > 0) {
    $log_cols = [];
    $q_lcols = mysqli_query($koneksi, "SHOW COLUMNS FROM log_aktivitas");
    while ($lc = mysqli_fetch_assoc($q_lcols)) {
        $log_cols[] = $lc['Field'];
    }
    if (!in_array('target_url', $log_cols)) {
        mysqli_query($koneksi, "ALTER TABLE log_aktivitas ADD COLUMN target_url VARCHAR(255) NULL AFTER keterangan");
    }
    if (!in_array('ref_id', $log_cols)) {
        mysqli_query($koneksi, "ALTER TABLE log_aktivitas ADD COLUMN ref_id INT(11) NULL AFTER target_url");
    }
}

// Ambil Status Kunci Input Stok ICV dari Admin
$q_set = mysqli_query($koneksi, "SELECT status FROM pengaturan_sistem WHERE nama_pengaturan = 'kunci_stok_icv'");
$d_set = ($q_set && mysqli_num_rows($q_set) > 0) ? mysqli_fetch_assoc($q_set) : ['status' => 'buka'];
$status_stok = $d_set['status'] ?? 'buka';

// Helper tanggal untuk form
function valDateForm($val) {
    return (!empty($val) && $val !== '0000-00-00') ? htmlspecialchars($val) : '';
}

// Ambil riwayat update terakhir milik Fasyankes ini (untuk cek status peninjauan & prefill data)
$q_latest_upd = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_fasyankes = '$id_faskes' ORDER BY id_update DESC LIMIT 1");
$latest_upd   = ($q_latest_upd && mysqli_num_rows($q_latest_upd) > 0) ? mysqli_fetch_assoc($q_latest_upd) : null;

// Ambil data terakhir yang sudah disetujui untuk pre-fill form
$q_approved_upd = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_fasyankes = '$id_faskes' AND (status_verifikasi = 'disetujui' OR status_verifikasi IS NULL OR status_verifikasi = '') ORDER BY id_update DESC LIMIT 1");
$approved_upd   = ($q_approved_upd && mysqli_num_rows($q_approved_upd) > 0) ? mysqli_fetch_assoc($q_approved_upd) : ($latest_upd ?? []);

// =========================================================================
// 1. PROSES PERMOHONAN PERPANJANGAN MASA AKTIF
// =========================================================================
if (isset($_POST['kirim_perpanjangan'])) {
    $nomor_surat = mysqli_real_escape_string($koneksi, trim($_POST['nomor_surat']));
    $waktu_skrg  = date('Y-m-d H:i:s');
    
    $target_dir = __DIR__ . "/../uploads/permohonan/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_surat = time() . "_SURAT_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_surat']['name']);
    $file_lamp  = time() . "_LAMPIRAN_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_lampiran']['name']);
    
    if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $target_dir . $file_surat) && 
        move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $target_dir . $file_lamp)) {
        
        if (mysqli_query($koneksi, "INSERT INTO permohonan_perpanjangan (id_fasyankes, nomor_surat, file_surat, file_lampiran, created_at) 
                                    VALUES ('$id_faskes', '$nomor_surat', '$file_surat', '$file_lamp', '$waktu_skrg')")) {
            $id_perm_baru = mysqli_insert_id($koneksi);

            $ket_log    = mysqli_real_escape_string($koneksi, "Mengajukan Perpanjangan Masa Aktif (No Surat: $nomor_surat)");
            $target_url = mysqli_real_escape_string($koneksi, "index.php?menu=permohonan&kategori=perpanjangan&faskes_id=$id_faskes&highlight_id=$id_perm_baru");
            mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan, target_url, ref_id, created_at) 
                                    VALUES ('$id_faskes', 'Permohonan Perpanjangan', '$ket_log', '$target_url', '$id_perm_baru', '$waktu_skrg')");

            // Kirim Notifikasi WA ke Grup Petugas (Fonnte Anti-Spam)
            $nama_faskes_wa = $faskes['nama_fasyankes'];
            $no_surat_raw   = trim($_POST['nomor_surat']);
            $jam_wita       = date('d M Y, H:i') . ' WITA';
            $pesan_wa       = "*[PERMOHONAN PERPANJANGAN MASA AKTIF]*\n\n"
                            . "Fasyankes : *{$nama_faskes_wa}*\n"
                            . "No. Surat : *{$no_surat_raw}*\n"
                            . "Waktu Ajuan : {$jam_wita}\n\n"
                            . "Mohon petugas segera meninjau surat & lampiran di Dashboard Admin.";
            kirimNotifWAGrup($pesan_wa);
            
            $pesan_notif = "<div class='alert-success'>Permohonan perpanjangan masa aktif berhasil dikirim!</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>Terjadi kesalahan database saat menyimpan permohonan.</div>";
        }
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal mengunggah berkas permohonan.</div>";
    }
}

// =========================================================================
// 2. PROSES UPDATE HARIAN STOK ICV (CEK STATUS KUNCI TERLEBIH DAHULU)
// =========================================================================
if (isset($_POST['kirim_stok'])) {
    if ($status_stok == 'kunci') {
        $pesan_notif = "<div class='alert-error'>Maaf, penginputan Stok ICV Harian sedang dikunci sementara oleh Admin BKK!</div>";
    } else {
        $jumlah_stok   = intval($_POST['jumlah_stok']);
        $tanggal_input = date('Y-m-d');
        $waktu_skrg    = date('Y-m-d H:i:s');
        
        mysqli_query($koneksi, "INSERT INTO stok_icv_harian (id_fasyankes, jumlah_stok, tanggal_input) VALUES ('$id_faskes', '$jumlah_stok', '$tanggal_input')");
        $id_stok_baru = mysqli_insert_id($koneksi);

        $ket_log    = mysqli_real_escape_string($koneksi, "Update Stok Harian ICV: $jumlah_stok Buku");
        $target_url = mysqli_real_escape_string($koneksi, "index.php?menu=permohonan&kategori=stok&faskes_id=$id_faskes&highlight_id=$id_stok_baru");
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan, target_url, ref_id, created_at) 
                                VALUES ('$id_faskes', 'Update Stok ICV', '$ket_log', '$target_url', '$id_stok_baru', '$waktu_skrg')");
        
        $pesan_notif = "<div class='alert-success'>Update stok harian ICV sebanyak <b>$jumlah_stok Buku</b> berhasil disimpan!</div>";
    }
}

// =========================================================================
// 3. PROSES UPDATE DATA KELENGKAPAN FASYANKES (MENUNGGU APPROVAL ADMIN ±3 HARI)
// =========================================================================
if (isset($_POST['kirim_update_data'])) {
    // Cegah pengiriman ganda jika pengajuan sebelumnya masih dalam peninjauan admin
    if ($latest_upd && ($latest_upd['status_verifikasi'] ?? '') === 'menunggu') {
        $pesan_notif = "<div class='alert-error'>Pengajuan perubahan data Anda sebelumnya masih dalam peninjauan Admin (±3 hari). Harap tunggu persetujuan Admin terlebih dahulu.</div>";
    } else {
        $target_dir = __DIR__ . "/../uploads/permohonan/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Validasi WAJIB: Surat Permohonan Perubahan Data & Surat Izin Vaksinasi
        $ada_surat_ubah = (isset($_FILES['file_surat_perubahan']) && $_FILES['file_surat_perubahan']['error'] === 0);
        $ada_izin_bkk   = (isset($_FILES['file_izin_bkk']) && $_FILES['file_izin_bkk']['error'] === 0);

        if (!$ada_surat_ubah || !$ada_izin_bkk) {
            $pesan_notif = "<div class='alert-error'>Gagal! <b>Surat Permohonan Perubahan Data</b> dan <b>Surat Izin Vaksinasi & ICV BKK</b> wajib diunggah keduanya!</div>";
        } else {
            // Upload Surat Izin Vaksinasi & ICV BKK (WAJIB)
            $file_izin = time() . "_IZINBKK_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_izin_bkk']['name']);
            $ok_izin   = move_uploaded_file($_FILES['file_izin_bkk']['tmp_name'], $target_dir . $file_izin);

            // Upload Surat Permohonan Perubahan Data (WAJIB)
            $file_surat_perubahan = time() . "_SURATUBAH_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_surat_perubahan']['name']);
            $ok_surat             = move_uploaded_file($_FILES['file_surat_perubahan']['tmp_name'], $target_dir . $file_surat_perubahan);

            // Upload Lampiran Pendukung (Opsional)
            $file_lampiran_perubahan = "";
            if (isset($_FILES['file_lampiran_perubahan']) && $_FILES['file_lampiran_perubahan']['error'] === 0) {
                $file_lampiran_perubahan = time() . "_LAMPUBAH_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $_FILES['file_lampiran_perubahan']['name']);
                move_uploaded_file($_FILES['file_lampiran_perubahan']['tmp_name'], $target_dir . $file_lampiran_perubahan);
            }

            if (!$ok_izin || !$ok_surat) {
                $pesan_notif = "<div class='alert-error'>Gagal mengunggah berkas wajib ke server. Silakan coba kembali.</div>";
            } else {
                // Ambil input mentah untuk perbandingan diff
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

                // Kategori perubahan yang dipilih
                $kategori_dipilih = isset($_POST['jenis_perubahan']) && is_array($_POST['jenis_perubahan'])
                    ? array_map('trim', $_POST['jenis_perubahan'])
                    : [];

                // Deteksi otomatis field yang berubah dari data disetujui sebelumnya
                $perubahan_list = [];
                $cek_field = [
                    'Alamat Lengkap Fasyankes'       => [$approved_upd['alamat_lengkap'] ?? ($faskes['alamat'] ?? ''), $raw_alamat_lengkap],
                    'Email Klinik/RS'                => [$approved_upd['email_klinik'] ?? ($faskes['email'] ?? ''), $raw_email_klinik],
                    'Nama Pimpinan'                  => [$approved_upd['nama_pimpinan'] ?? ($faskes['nama_pimpinan'] ?? ''), $raw_nama_pimpinan],
                    'No. HP Pimpinan'                => [$approved_upd['no_hp_pimpinan'] ?? '', $raw_no_hp_pimpinan],
                    'Masa Berlaku Izin OSS'          => [$approved_upd['masa_berlaku_izin_oss'] ?? '', $raw_izin_oss],
                    'Dokter Vaksinator 1'            => [$approved_upd['nama_dok_1'] ?? '', $raw_nama_dok_1],
                    'SIP Dokter 1'                   => [$approved_upd['sip_dok_1'] ?? '', $raw_sip_dok_1],
                    'Vaccinology Dokter 1'           => [$approved_upd['vacc_dok_1'] ?? '', $raw_vacc_dok_1],
                    'Dokter Vaksinator 2'            => [$approved_upd['nama_dok_2'] ?? '', $raw_nama_dok_2],
                    'SIP Dokter 2'                   => [$approved_upd['sip_dok_2'] ?? '', $raw_sip_dok_2],
                    'Vaccinology Dokter 2'           => [$approved_upd['vacc_dok_2'] ?? '', $raw_vacc_dok_2],
                    'Dokter Vaksinator 3'            => [$approved_upd['nama_dok_3'] ?? '', $raw_nama_dok_3],
                    'SIP Dokter 3'                   => [$approved_upd['sip_dok_3'] ?? '', $raw_sip_dok_3],
                    'Vaccinology Dokter 3'           => [$approved_upd['vacc_dok_3'] ?? '', $raw_vacc_dok_3],
                    'Nama Admin Utama'               => [$approved_upd['nama_admin'] ?? '', $raw_nama_admin],
                    'Kontak Admin Utama'             => [$approved_upd['no_hp_admin'] ?? '', $raw_no_hp_admin],
                    'Nama Admin Tambahan'            => [$approved_upd['nama_admin_2'] ?? '', $raw_nama_admin_2],
                    'Kontak Admin Tambahan'          => [$approved_upd['no_hp_admin_2'] ?? '', $raw_no_hp_admin_2],
                    'Status Perwakilan Grup ICV'     => [$approved_upd['grup_perwakilan'] ?? '', $raw_grup_perwakilan],
                    'Kontak Perwakilan Grup'         => [$approved_upd['no_hp_perwakilan'] ?? '', $raw_no_hp_perwakilan],
                    'PT Pengelola Limbah B3'         => [$approved_upd['pihak_ketiga_limbah'] ?? '', $raw_limbah_pt],
                    'Masa Berlaku Limbah B3'         => [$approved_upd['masa_berlaku_limbah'] ?? '', $raw_limbah_tgl],
                    'Tgl Surat Permohonan BKK'       => [$approved_upd['tgl_surat_permohonan_bkk'] ?? '', $raw_tgl_permohonan],
                    'Tgl Verifikasi BKK'             => [$approved_upd['tgl_verifikasi_bkk'] ?? '', $raw_tgl_verifikasi],
                    'Status Penolakan'               => [$approved_upd['ada_penolakan'] ?? '', $raw_ada_penolakan],
                    'Tgl Surat Penolakan'            => [$approved_upd['tgl_surat_penolakan'] ?? '', $raw_tgl_penolakan],
                    'Tgl TTD MOU BKK'                => [$approved_upd['tgl_ttd_mou'] ?? '', $raw_tgl_mou],
                    'Masa Berlaku Izin BKK'          => [$approved_upd['tgl_berlaku_izin_bkk'] ?? '', $raw_tgl_izin_bkk],
                    'Masa Berlaku Kerjasama Apotik'  => [$approved_upd['masa_berlaku_kerjasama_apotik'] ?? '', $raw_tgl_apotik],
                ];

                foreach ($cek_field as $label_f => $pair) {
                    $lama = ($pair[0] === '0000-00-00') ? '' : trim((string)$pair[0]);
                    $baru = ($pair[1] === '0000-00-00') ? '' : trim((string)$pair[1]);
                    if ($lama !== $baru) {
                        $tampil_lama = ($lama !== '') ? $lama : '(kosong)';
                        $tampil_baru = ($baru !== '') ? $baru : '(kosong)';
                        $perubahan_list[] = "$label_f: $tampil_lama → $tampil_baru";
                    }
                }
                $perubahan_list[] = "Unggah Surat Permohonan Perubahan Data ($file_surat_perubahan)";
                $perubahan_list[] = "Unggah Surat Izin Vaksinasi & ICV BKK ($file_izin)";
                if ($file_lampiran_perubahan !== '') {
                    $perubahan_list[] = "Unggah Lampiran Perubahan Data ($file_lampiran_perubahan)";
                }

                $jenis_str     = mysqli_real_escape_string($koneksi, !empty($kategori_dipilih) ? implode(', ', $kategori_dipilih) : 'Pembaruan Data Kelengkapan');
                $ringkasan_str = mysqli_real_escape_string($koneksi, implode("\n", $perubahan_list));
                $waktu_skrg    = date('Y-m-d H:i:s');

                // Escape SQL
                $em_sql        = mysqli_real_escape_string($koneksi, $raw_email_klinik);
                $al_sql        = mysqli_real_escape_string($koneksi, $raw_alamat_lengkap);
                $pm_sql        = mysqli_real_escape_string($koneksi, $raw_nama_pimpinan);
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

                $q_ins_upd = "INSERT INTO update_data_fasyankes (
                    id_fasyankes, jenis_perubahan, ringkasan_perubahan, email_klinik, alamat_lengkap,
                    nama_pimpinan, no_hp_pimpinan, masa_berlaku_izin_oss,
                    nama_dok_1, sip_dok_1, vacc_dok_1, nama_dok_2, sip_dok_2, vacc_dok_2,
                    nama_dok_3, sip_dok_3, vacc_dok_3, nama_admin, no_hp_admin, nama_admin_2, no_hp_admin_2,
                    grup_perwakilan, no_hp_perwakilan, pihak_ketiga_limbah, masa_berlaku_limbah,
                    tgl_surat_permohonan_bkk, tgl_verifikasi_bkk, ada_penolakan, tgl_surat_penolakan,
                    tgl_ttd_mou, tgl_berlaku_izin_bkk, masa_berlaku_kerjasama_apotik,
                    file_izin_bkk, file_surat_perubahan, file_lampiran_perubahan,
                    status_verifikasi, created_at
                ) VALUES (
                    '$id_faskes', '$jenis_str', '$ringkasan_str', '$em_sql', '$al_sql',
                    '$pm_sql', '$hp_pimp_sql', $izin_oss_sql,
                    '$dok1_sql', $sip1_sql, $vacc1_sql, '$dok2_sql', $sip2_sql, $vacc2_sql,
                    '$dok3_sql', $sip3_sql, $vacc3_sql, '$adm1_sql', '$hpadm1_sql', '$adm2_sql', '$hpadm2_sql',
                    '$grup_sql', '$hpperw_sql', '$lmb_pt_sql', $lmb_tgl_sql,
                    $tperm_sql, $tver_sql, '$tolak_sql', $ttolak_sql,
                    $tmou_sql, $tibkk_sql, $tapo_sql,
                    '$f_izin_sql', '$f_surat_sql', '$f_lamp_sql',
                    'menunggu', '$waktu_skrg'
                )";

                if (mysqli_query($koneksi, $q_ins_upd)) {
                    $id_upd_baru = mysqli_insert_id($koneksi);

                    // Catat log aktivitas dengan tautan langsung ke detail perubahan data ini
                    $ket_log    = mysqli_real_escape_string($koneksi, "Mengajukan Pembaruan Data Kelengkapan Fasyankes (Menunggu Approval Admin)");
                    $target_url = mysqli_real_escape_string($koneksi, "index.php?menu=permohonan&kategori=detail_update&detail_id=$id_upd_baru");
                    mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan, target_url, ref_id, created_at) 
                                            VALUES ('$id_faskes', 'Update Data Profil', '$ket_log', '$target_url', '$id_upd_baru', '$waktu_skrg')");

                    // Kirim Notifikasi WA ke Grup Petugas (Fonnte Anti-Spam)
                    $nama_faskes_wa = $faskes['nama_fasyankes'];
                    $kategori_wa    = !empty($kategori_dipilih) ? implode(', ', $kategori_dipilih) : 'Pembaruan Data Kelengkapan';
                    $jam_wita       = date('d M Y, H:i') . ' WITA';
                    $pesan_wa       = "*[PERMOHONAN PERUBAHAN DATA FASYANKES]*\n\n"
                                    . "Fasyankes : *{$nama_faskes_wa}*\n"
                                    . "Kategori : {$kategori_wa}\n"
                                    . "Waktu Ajuan : {$jam_wita}\n"
                                    . "Status : Menunggu Approval Admin (±3 Hari)\n\n"
                                    . "Silakan tinjau berkas & rincian perubahan pada Dashboard Admin.";
                    kirimNotifWAGrup($pesan_wa);

                    // Refresh variabel $latest_upd agar tampilan langsung masuk ke status peninjauan admin
                    $q_latest_upd = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_update = '$id_upd_baru' LIMIT 1");
                    $latest_upd   = mysqli_fetch_assoc($q_latest_upd);

                    $pesan_notif = "<div class='alert-success'>Pengajuan perubahan data berhasil dikirim! Data Anda saat ini <b>dalam peninjauan Admin (estimasi proses ±3 hari kerja)</b>.</div>";
                } else {
                    $pesan_notif = "<div class='alert-error'>Terjadi kesalahan saat menyimpan pengajuan perubahan data.</div>";
                }
            }
        }
    }
}

$status_terakhir = $latest_upd['status_verifikasi'] ?? '';
?>

<style>
    .form-permohonan-rapih .form-group {
        margin-bottom: 20px;
    }
    .form-permohonan-rapih .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }
    .form-permohonan-rapih input[type="file"] {
        display: block;
        width: 100%;
        padding: 10px 12px;
        box-sizing: border-box;
    }
</style>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2>Layanan Permohonan & Update Data Fasyankes</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pilih jenis layanan pengajuan atau pembaruan data operasional klinik/rumah sakit Anda di bawah ini.</p>
</div>

<?php echo $pesan_notif; ?>

<?php if (empty($kategori)): ?>
    <!-- TAMPILAN 4 KOTAK PILIHAN KATEGORI -->
    <div class="grid-cards">
        <div class="sub-card" style="border-top-color: var(--color-orange); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; color: #333; margin-bottom: 10px;">1. Permohonan Perpanjangan Masa Aktif</h4>
                <p style="font-size: 13px; color: #666; margin-bottom: 20px;">Ajukan perpanjangan izin operasional layanan vaksinasi internasional dengan melampirkan surat permohonan dan berkas lampiran.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=perpanjangan" class="btn-action" style="background: var(--color-orange); text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white;">Buka Formulir &rarr;</a>
        </div>

        <div class="sub-card" style="border-top-color: #3b82f6; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; color: #1e293b; margin-bottom: 10px;">2. Formulir Permintaan ICV / e-ICV</h4>
                <p style="font-size: 13px; color: #475569; margin-bottom: 20px;">Akses layanan Formulir Permintaan Blanko ICV secara online. (Terintegrasi langsung dengan portal aplikasi <b>MONIKA BKK Banjarmasin</b>).</p>
            </div>
            <a href="http://monika.balaikarkesbanjarmasin.com" target="_blank" class="btn-action" style="background: #3b82f6; text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white;">Buka Aplikasi MONIKA &rarr;</a>
        </div>

        <div class="sub-card" style="border-top-color: var(--color-teal); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px;">
                    <h4 style="font-size: 16px; color: #333; margin-bottom: 10px;">3. Update Harian Stok ICV</h4>
                    <?php if ($status_stok == 'kunci'): ?>
                        <span style="background: #ef4444; color: white; padding: 2px 7px; border-radius: 4px; font-size: 10px; font-weight: bold; white-space: nowrap;">DIKUNCI ADMIN</span>
                    <?php endif; ?>
                </div>
                <p style="font-size: 13px; color: #666; margin-bottom: 20px;">Laporkan jumlah ketersediaan fisik stok blanko buku ICV / e-ICV yang ada di fasyankes Anda secara berkala.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=stok" class="btn-action" style="background: var(--color-teal); text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white;">Buka Formulir &rarr;</a>
        </div>

        <div class="sub-card" style="border-top-color: var(--color-cyan); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px;">
                    <h4 style="font-size: 16px; color: #333; margin-bottom: 10px;">4. Update Data Profil & Kelengkapan</h4>
                    <?php if ($status_terakhir === 'menunggu'): ?>
                        <span style="background: #f59e0b; color: white; padding: 3px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap;">DALAM PENINJAUAN</span>
                    <?php elseif ($status_terakhir === 'ditolak'): ?>
                        <span style="background: #ef4444; color: white; padding: 3px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap;">PERLU REVISI</span>
                    <?php elseif ($status_terakhir === 'disetujui'): ?>
                        <span style="background: #10b981; color: white; padding: 3px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap;">DISETUJUI</span>
                    <?php endif; ?>
                </div>
                <p style="font-size: 13px; color: #666; margin-bottom: 20px;">Perbarui data pimpinan, dokter vaksinator, admin grup, MOU limbah B3, dan dokumen perizinan BKK.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: var(--color-cyan); text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white;">
                <?php echo ($status_terakhir === 'menunggu') ? 'Lihat Status Peninjauan →' : 'Buka Formulir →'; ?>
            </a>
        </div>
    </div>

<?php elseif ($kategori == 'perpanjangan'): ?>
    <!-- KATEGORI 1: PERMOHONAN PERPANJANGAN MASA AKTIF -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block; text-decoration: none; color: white; font-weight: bold;">&larr; Kembali ke Pilihan Layanan</a>
    
    <div class="card-box">
        <h3 style="margin-bottom: 20px; color: var(--color-orange);">Formulir Permohonan Perpanjangan Masa Aktif</h3>
        <form class="form-permohonan-rapih" action="index.php?menu=permohonan&kategori=perpanjangan" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nomor Surat Permohonan *</label>
                <input type="text" name="nomor_surat" required placeholder="Contoh: 015/RS-SEHAT/V/2026">
            </div>
            <div class="form-group">
                <label>Unggah Surat Permohonan Perpanjangan (PDF / Gambar) *</label>
                <input type="file" name="file_surat" accept=".pdf,image/*" required>
            </div>
            <div class="form-group" style="margin-bottom: 24px;">
                <label>Unggah Berkas Lampiran Pendukung (PDF / ZIP / Gambar) *</label>
                <input type="file" name="file_lampiran" accept=".pdf,.zip,.rar,image/*" required>
            </div>
            <button type="submit" name="kirim_perpanjangan" class="btn-submit" style="background: var(--color-orange); border: none; padding: 12px 24px; color: white; border-radius: 6px; font-weight: bold; cursor: pointer;">Kirim Permohonan Perpanjangan</button>
        </form>
    </div>

<?php elseif ($kategori == 'stok'): ?>
    <!-- KATEGORI 3: UPDATE HARIAN STOK ICV -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block; text-decoration: none; color: white; font-weight: bold;">&larr; Kembali ke Pilihan Layanan</a>

    <div class="card-box">
        <h3 style="margin-bottom: 18px; color: var(--color-teal);">Update Harian Ketersediaan Stok Blanko ICV / e-ICV</h3>

        <?php if ($status_stok == 'kunci'): ?>
            <div style="background: #fef2f2; border: 1px solid #f87171; border-left: 5px solid #ef4444; color: #991b1b; padding: 18px; border-radius: 8px; margin-bottom: 15px;">
                <strong>Menu Input Stok Harian Sedang Dikunci Admin</strong><br>
                <span style="font-size: 13.5px;">Admin BKK Kelas I Banjarmasin sedang menutup sementara penginputan stok harian ICV. Silakan coba kembali setelah dibuka oleh Admin.</span>
            </div>
        <?php else: ?>
            <form class="form-permohonan-rapih" action="index.php?menu=permohonan&kategori=stok" method="POST">
                <div class="form-group">
                    <label>Nama Fasyankes</label>
                    <input type="text" value="<?php echo htmlspecialchars($faskes['nama_fasyankes']); ?>" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label>Jumlah Stok Fisik Blanko ICV / e-ICV Tersedia (Buku) *</label>
                    <input type="number" name="jumlah_stok" min="0" required placeholder="Masukkan jumlah stok dalam satuan buku...">
                </div>
                <div class="form-group" style="margin-bottom: 24px;">
                    <label>Tanggal Update Stok</label>
                    <input type="text" value="<?php echo date('d F Y'); ?>" readonly style="background: #f1f5f9;">
                </div>
                <button type="submit" name="kirim_stok" class="btn-submit" style="background: var(--color-teal); border: none; padding: 12px 24px; color: white; border-radius: 6px; font-weight: bold; cursor: pointer;">Simpan Update Stok ICV</button>
            </form>
        <?php endif; ?>
    </div>

<?php elseif ($kategori == 'update_data'): ?>
    <!-- KATEGORI 4: UPDATE DATA KELENGKAPAN FASYANKES -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block; text-decoration: none; color: white; font-weight: bold;">&larr; Kembali ke Pilihan Layanan</a>

    <?php if ($latest_upd && ($latest_upd['status_verifikasi'] ?? '') === 'menunggu'): ?>
        <!-- =========================================================================
             TAMPILAN PENINJAUAN ADMIN (TIDAK LANGSUNG MASUK KE FORM SEBELUM DISETUJUI)
             ========================================================================= -->
        <div class="card-box" style="border-top: 5px solid #f59e0b; background: linear-gradient(180deg, rgba(254, 243, 199, 0.45) 0%, var(--surface) 100%);">
            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 14px; flex-wrap: wrap;">
                <div style="width: 52px; height: 52px; border-radius: 14px; background: #fef3c7; border: 2px solid #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">
                    &#9203;
                </div>
                <div>
                    <span class="badge-pending" style="margin-bottom: 6px; display: inline-block;">MENUNGGU PERSETUJUAN ADMIN</span>
                    <h3 style="margin: 0; color: #92400e;">Data Perubahan Dalam Peninjauan Admin</h3>
                </div>
            </div>

            <div style="background: #fffbeb; border: 1px solid #fcd34d; border-radius: 10px; padding: 16px 18px; margin-bottom: 20px; color: #78350f; font-size: 14px; line-height: 1.65;">
                Pengajuan perubahan data kelengkapan Fasyankes Anda telah berhasil dikirim pada 
                <b><?php echo date('d F Y, H:i', strtotime($latest_upd['created_at'])); ?> WITA</b>.<br>
                Saat ini berkas dan perubahan data Anda <b>sedang dalam proses peninjauan oleh Admin BKK Kelas I Banjarmasin dengan estimasi proses kurang lebih 3 hari kerja</b>.<br>
                Selama proses peninjauan berlangsung, formulir perubahan data dikunci sementara dan akan terbuka kembali setelah Admin menyetujui pengajuan Anda.
            </div>

            <div style="background: var(--surface-solid); border: 1px solid var(--border); border-radius: 10px; padding: 18px;">
                <h4 style="margin-bottom: 10px; color: var(--text-main);">Ringkasan Pengajuan yang Sedang Ditinjau</h4>
                <p style="font-size: 13.5px; color: var(--text-dark); margin-bottom: 8px;">
                    <b>Kategori Perubahan:</b> <?php echo !empty($latest_upd['jenis_perubahan']) ? htmlspecialchars($latest_upd['jenis_perubahan']) : 'Pembaruan Data Kelengkapan'; ?>
                </p>

                <?php
                $lines_review = !empty($latest_upd['ringkasan_perubahan']) ? array_filter(explode("\n", trim($latest_upd['ringkasan_perubahan']))) : [];
                if (!empty($lines_review)):
                ?>
                    <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">
                        <b>Detail Perubahan & Berkas yang Dikirim:</b>
                        <ul style="margin: 6px 0 0 18px; line-height: 1.6;">
                            <?php foreach ($lines_review as $lr): ?>
                                <li><?php echo htmlspecialchars($lr); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div style="display: flex; gap: 10px; flex-wrap: wrap; padding-top: 10px; border-top: 1px dashed var(--border-strong);">
                    <?php if (!empty($latest_upd['file_surat_perubahan'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($latest_upd['file_surat_perubahan']); ?>" target="_blank" style="background: #4f46e5; color: white; padding: 7px 14px; border-radius: 6px; text-decoration: none; font-size: 12.5px; font-weight: 700;">Lihat Surat Permohonan Perubahan</a>
                    <?php endif; ?>
                    <?php if (!empty($latest_upd['file_izin_bkk'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($latest_upd['file_izin_bkk']); ?>" target="_blank" style="background: #0284c7; color: white; padding: 7px 14px; border-radius: 6px; text-decoration: none; font-size: 12.5px; font-weight: 700;">Lihat Surat Izin Vaksinasi & ICV</a>
                    <?php endif; ?>
                    <?php if (!empty($latest_upd['file_lampiran_perubahan'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($latest_upd['file_lampiran_perubahan']); ?>" target="_blank" style="background: #0d9488; color: white; padding: 7px 14px; border-radius: 6px; text-decoration: none; font-size: 12.5px; font-weight: 700;">Lihat Lampiran Pendukung</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- =========================================================================
             FORMULIR UPDATE DATA KELENGKAPAN FASYANKES (SUSUNAN VERTIKAL KE BAWAH)
             ========================================================================= -->
        <?php if ($latest_upd && ($latest_upd['status_verifikasi'] ?? '') === 'ditolak'): ?>
            <div class="alert-error" style="flex-direction: column; align-items: flex-start; gap: 6px;">
                <div><strong>Pengajuan Perubahan Data Sebelumnya Ditolak oleh Admin</strong></div>
                <div style="font-size: 13px; font-weight: 500;">
                    Catatan Admin: <b><?php echo !empty($latest_upd['catatan_admin']) ? htmlspecialchars($latest_upd['catatan_admin']) : 'Silakan periksa kembali kelengkapan data dan dokumen Anda.'; ?></b>
                </div>
                <div style="font-size: 12.5px; font-weight: 500;">Silakan perbaiki data di bawah ini dan unggah kembali dokumen wajib untuk diajukan ulang.</div>
            </div>
        <?php elseif ($latest_upd && ($latest_upd['status_verifikasi'] ?? '') === 'disetujui'): ?>
            <div style="background: #ecfdf5; border: 1px solid #6ee7b7; border-left: 5px solid #10b981; color: #065f46; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px;">
                <strong>Data Terakhir Anda Telah Disetujui Admin</strong>
                <?php if (!empty($latest_upd['tgl_verifikasi_admin'])): ?>
                    (pada <?php echo date('d M Y, H:i', strtotime($latest_upd['tgl_verifikasi_admin'])); ?> WITA)
                <?php endif; ?>.
                <?php if (!empty($latest_upd['catatan_admin'])): ?>
                    <br>Catatan Admin: <i><?php echo htmlspecialchars($latest_upd['catatan_admin']); ?></i>
                <?php endif; ?>
                <br>Jika ada perubahan data baru, silakan perbarui formulir di bawah ini.
            </div>
        <?php endif; ?>

        <?php
        $prefill_alamat   = $approved_upd['alamat_lengkap'] ?? ($faskes['alamat'] ?? '');
        $prefill_email    = $approved_upd['email_klinik'] ?? ($faskes['email'] ?? '');
        $prefill_pimpinan = $approved_upd['nama_pimpinan'] ?? ($faskes['nama_pimpinan'] ?? '');
        ?>

        <form class="form-permohonan-rapih" action="index.php?menu=permohonan&kategori=update_data" method="POST" enctype="multipart/form-data">
            <!-- PILIH KATEGORI DATA YANG DIUBAH -->
            <div class="card-box" style="border-top: 4px solid #4f46e5;">
                <h3 style="color: #4f46e5; margin-bottom: 8px;">Pilih Kategori Data yang Akan Diperbarui</h3>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px;">Centang bagian data yang mengalami perubahan agar memudahkan verifikasi Admin:</p>
                <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13.5px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;"><input type="checkbox" name="jenis_perubahan[]" value="Profil & Alamat Fasyankes" style="width: auto;"> Profil & Alamat Fasyankes</label>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;"><input type="checkbox" name="jenis_perubahan[]" value="Data Pimpinan & Izin OSS" style="width: auto;"> Data Pimpinan & Izin OSS</label>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;"><input type="checkbox" name="jenis_perubahan[]" value="Dokter Vaksinator" style="width: auto;"> Dokter Vaksinator</label>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;"><input type="checkbox" name="jenis_perubahan[]" value="Admin & Perwakilan Grup" style="width: auto;"> Admin & Perwakilan Grup</label>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;"><input type="checkbox" name="jenis_perubahan[]" value="Legalitas, Limbah B3 & BKK" style="width: auto;"> Legalitas, Limbah B3 & BKK</label>
                </div>
            </div>

            <!-- 1. PROFIL FASYANKES -->
            <div class="card-box" style="border-top: 4px solid var(--color-cyan);">
                <h3 style="color: var(--color-cyan); margin-bottom: 18px;">1. Profil Fasyankes</h3>
                <div class="form-group">
                    <label>Nama Klinik / Rumah Sakit</label>
                    <input type="text" value="<?php echo htmlspecialchars($faskes['nama_fasyankes']); ?>" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label>Lokasi (Kabupaten / Kota)</label>
                    <input type="text" value="<?php echo htmlspecialchars($faskes['nama_kabupaten']); ?>" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label>Email Klinik / RS (Realtime Buku ICV) *</label>
                    <input type="email" name="email_klinik" value="<?php echo htmlspecialchars($prefill_email); ?>" required placeholder="klinik@gmail.com">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Alamat Lengkap Fasyankes *</label>
                    <textarea name="alamat_lengkap" rows="2" required placeholder="Masukkan alamat lengkap jalan, nomor, kelurahan, kecamatan..."><?php echo htmlspecialchars($prefill_alamat); ?></textarea>
                </div>
            </div>

            <!-- 2. DATA PEMILIK / PIMPINAN -->
            <div class="card-box" style="border-top: 4px solid var(--color-teal);">
                <h3 style="color: var(--color-teal); margin-bottom: 18px;">2. Data Pemilik / Pimpinan</h3>
                <div class="form-group">
                    <label>Nama Pemilik / Pimpinan / Penanggung Jawab *</label>
                    <input type="text" name="nama_pimpinan" value="<?php echo htmlspecialchars($prefill_pimpinan); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nomor Handphone Pemilik / Pimpinan *</label>
                    <input type="text" name="no_hp_pimpinan" value="<?php echo htmlspecialchars($approved_upd['no_hp_pimpinan'] ?? ''); ?>" required placeholder="08xxxxxxxxxx">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Masa Berlaku Izin Faskes (OSS/DPMPTSP) *</label>
                    <input type="date" name="masa_berlaku_izin_oss" value="<?php echo valDateForm($approved_upd['masa_berlaku_izin_oss'] ?? ''); ?>" required>
                </div>
            </div>

            <!-- 3. DATA DOKTER VAKSINATOR -->
            <div class="card-box" style="border-top: 4px solid var(--color-orange);">
                <h3 style="color: var(--color-orange); margin-bottom: 18px;">3. Data Dokter Vaksinator</h3>
                
                <h4 style="font-size: 14px; margin-bottom: 12px; color: var(--text-dark);">Dokter Vaksinator 1 (Wajib)</h4>
                <div class="form-group">
                    <label>Nama Dokter Vaksinator (1) *</label>
                    <input type="text" name="nama_dok_1" value="<?php echo htmlspecialchars($approved_upd['nama_dok_1'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Masa Berlaku SIP (1) *</label>
                    <input type="date" name="sip_dok_1" value="<?php echo valDateForm($approved_upd['sip_dok_1'] ?? ''); ?>" required>
                </div>
                <div class="form-group" style="padding-bottom: 20px; border-bottom: 1px dashed #cbd5e1;">
                    <label>Masa Berlaku Vaccinology (1) *</label>
                    <input type="date" name="vacc_dok_1" value="<?php echo valDateForm($approved_upd['vacc_dok_1'] ?? ''); ?>" required>
                </div>

                <h4 style="font-size: 14px; margin-bottom: 12px; color: var(--text-dark);">Dokter Vaksinator 2 (Opsional)</h4>
                <div class="form-group">
                    <label>Nama Dokter Vaksinator (2)</label>
                    <input type="text" name="nama_dok_2" value="<?php echo htmlspecialchars($approved_upd['nama_dok_2'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Masa Berlaku SIP (2)</label>
                    <input type="date" name="sip_dok_2" value="<?php echo valDateForm($approved_upd['sip_dok_2'] ?? ''); ?>">
                </div>
                <div class="form-group" style="padding-bottom: 20px; border-bottom: 1px dashed #cbd5e1;">
                    <label>Masa Berlaku Vaccinology (2)</label>
                    <input type="date" name="vacc_dok_2" value="<?php echo valDateForm($approved_upd['vacc_dok_2'] ?? ''); ?>">
                </div>

                <h4 style="font-size: 14px; margin-bottom: 12px; color: var(--text-dark);">Dokter Vaksinator 3 (Opsional)</h4>
                <div class="form-group">
                    <label>Nama Dokter Vaksinator (3)</label>
                    <input type="text" name="nama_dok_3" value="<?php echo htmlspecialchars($approved_upd['nama_dok_3'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Masa Berlaku SIP (3)</label>
                    <input type="date" name="sip_dok_3" value="<?php echo valDateForm($approved_upd['sip_dok_3'] ?? ''); ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Masa Berlaku Vaccinology (3)</label>
                    <input type="date" name="vacc_dok_3" value="<?php echo valDateForm($approved_upd['vacc_dok_3'] ?? ''); ?>">
                </div>
            </div>

            <!-- 4. ADMIN & PERWAKILAN GRUP -->
            <div class="card-box" style="border-top: 4px solid #ec4899;">
                <h3 style="color: #db2777; margin-bottom: 18px;">4. Admin & Perwakilan Grup</h3>
                <div class="form-group">
                    <label>Nama Admin Utama *</label>
                    <input type="text" name="nama_admin" value="<?php echo htmlspecialchars($approved_upd['nama_admin'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Kontak Admin Utama *</label>
                    <input type="text" name="no_hp_admin" value="<?php echo htmlspecialchars($approved_upd['no_hp_admin'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nama Admin Tambahan (Opsional)</label>
                    <input type="text" name="nama_admin_2" value="<?php echo htmlspecialchars($approved_upd['nama_admin_2'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Kontak Admin Tambahan (Opsional)</label>
                    <input type="text" name="no_hp_admin_2" value="<?php echo htmlspecialchars($approved_upd['no_hp_admin_2'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Apakah Sudah Ada Perwakilan di Grup ICV? *</label>
                    <select name="grup_perwakilan" required>
                        <option value="Sudah" <?php echo (($approved_upd['grup_perwakilan'] ?? 'Sudah') === 'Sudah') ? 'selected' : ''; ?>>Sudah</option>
                        <option value="Belum" <?php echo (($approved_upd['grup_perwakilan'] ?? '') === 'Belum') ? 'selected' : ''; ?>>Belum</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Nomor Kontak Perwakilan (Jika Belum Masuk Grup)</label>
                    <input type="text" name="no_hp_perwakilan" value="<?php echo htmlspecialchars($approved_upd['no_hp_perwakilan'] ?? ''); ?>">
                </div>
            </div>

            <!-- 5. LEGALITAS, LIMBAH & BKK -->
            <div class="card-box" style="border-top: 4px solid #8b5cf6;">
                <h3 style="color: #7c3aed; margin-bottom: 18px;">5. Legalitas, Limbah B3 & BKK</h3>
                <div class="form-group">
                    <label>Nama PT Pengelola Limbah B3 *</label>
                    <input type="text" name="pihak_ketiga_limbah" value="<?php echo htmlspecialchars($approved_upd['pihak_ketiga_limbah'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Masa Berlaku Kerjasama Limbah B3 *</label>
                    <input type="date" name="masa_berlaku_limbah" value="<?php echo valDateForm($approved_upd['masa_berlaku_limbah'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Surat Permohonan ke BKK *</label>
                    <input type="date" name="tgl_surat_permohonan_bkk" value="<?php echo valDateForm($approved_upd['tgl_surat_permohonan_bkk'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Verifikasi oleh BKK *</label>
                    <input type="date" name="tgl_verifikasi_bkk" value="<?php echo valDateForm($approved_upd['tgl_verifikasi_bkk'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal TTD MOU dengan BKK *</label>
                    <input type="date" name="tgl_ttd_mou" value="<?php echo valDateForm($approved_upd['tgl_ttd_mou'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Masa Berlaku Izin dari BKK *</label>
                    <input type="date" name="tgl_berlaku_izin_bkk" value="<?php echo valDateForm($approved_upd['tgl_berlaku_izin_bkk'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Apakah Pernah Ada Surat Penolakan?</label>
                    <select name="ada_penolakan">
                        <option value="Tidak" <?php echo (($approved_upd['ada_penolakan'] ?? 'Tidak') === 'Tidak') ? 'selected' : ''; ?>>Tidak</option>
                        <option value="Ya" <?php echo (($approved_upd['ada_penolakan'] ?? '') === 'Ya') ? 'selected' : ''; ?>>Ya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal Surat Penolakan (Jika Ya)</label>
                    <input type="date" name="tgl_surat_penolakan" value="<?php echo valDateForm($approved_upd['tgl_surat_penolakan'] ?? ''); ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Masa Berlaku Kerjasama Apotik (Jika Klinik)</label>
                    <input type="date" name="masa_berlaku_kerjasama_apotik" value="<?php echo valDateForm($approved_upd['masa_berlaku_kerjasama_apotik'] ?? ''); ?>">
                </div>
            </div>

            <!-- 6. KELENGKAPAN BERKAS & DOKUMEN (SURAT PERMOHONAN & SURAT IZIN VAKSINASI WAJIB) -->
            <div class="card-box" style="border-top: 4px solid #0284c7;">
                <h3 style="color: #0284c7; margin-bottom: 8px;">6. Kelengkapan Berkas Perubahan Data</h3>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 18px;">
                    Dokumen bertanda <b style="color: #ef4444;">* (Wajib)</b> harus diunggah sebelum mengirimkan pembaruan data ke Admin BKK.
                </p>

                <div class="form-group">
                    <label>Surat Permohonan Perubahan Data <span style="color: #ef4444; font-weight: 800;">* (Wajib)</span></label>
                    <input type="file" name="file_surat_perubahan" accept=".pdf,image/*" required>
                    <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 6px;">Format PDF atau Gambar hasil scan surat resmi.</small>
                </div>

                <div class="form-group">
                    <label>Surat Izin Vaksinasi & ICV BKK <span style="color: #ef4444; font-weight: 800;">* (Wajib)</span></label>
                    <input type="file" name="file_izin_bkk" accept=".pdf,image/*" required>
                    <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 6px;">Unggah salinan Surat Izin Vaksinasi / MOU BKK yang berlaku.</small>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Lampiran Bukti Pendukung Perubahan (Opsional)</label>
                    <input type="file" name="file_lampiran_perubahan" accept=".pdf,.zip,.rar,image/*">
                    <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 6px;">SIP baru, sertifikat vaccinology, atau dokumen pendukung lain.</small>
                </div>
            </div>

            <button type="submit" name="kirim_update_data" class="btn-submit" style="background: var(--color-cyan); width: 100%; border: none; padding: 14px; color: white; border-radius: 8px; font-weight: bold; font-size: 15px; cursor: pointer;">
                Kirim Pengajuan Perubahan Data (Peninjauan Admin ±3 Hari)
            </button>
        </form>
    <?php endif; ?>
<?php endif; ?>