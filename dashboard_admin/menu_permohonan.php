<?php
include __DIR__ . '/../config/koneksi.php';
$kategori     = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$faskes_focus = isset($_GET['faskes_id']) ? intval($_GET['faskes_id']) : 0;
$highlight_id = isset($_GET['highlight_id']) ? intval($_GET['highlight_id']) : 0;
$pesan_notif  = "";

$current_verifier = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin BKK';

// =========================================================================
// AUTO-PATCH: Pastikan tabel "pengaturan_sistem" ada untuk fitur lock/unlock
// =========================================================================
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'pengaturan_sistem'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "CREATE TABLE pengaturan_sistem (id INT(11) AUTO_INCREMENT PRIMARY KEY, nama_pengaturan VARCHAR(50), status VARCHAR(20))");
    mysqli_query($koneksi, "INSERT INTO pengaturan_sistem (nama_pengaturan, status) VALUES ('kunci_stok_icv', 'buka')");
} else {
    $cek_set = mysqli_query($koneksi, "SELECT * FROM pengaturan_sistem WHERE nama_pengaturan = 'kunci_stok_icv'");
    if (mysqli_num_rows($cek_set) == 0) {
        mysqli_query($koneksi, "INSERT INTO pengaturan_sistem (nama_pengaturan, status) VALUES ('kunci_stok_icv', 'buka')");
    }
}

// =========================================================================
// AUTO-PATCH: Kolom lengkap & fitur Approve pada "update_data_fasyankes"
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
    // Data lama sebelum fitur approve aktif dianggap sudah disetujui
    if ($baru_tambah_status) {
        mysqli_query($koneksi, "UPDATE update_data_fasyankes SET status_verifikasi = 'disetujui' WHERE status_verifikasi = 'menunggu'");
    }

    // BERSIHKAN OTOMATIS DATA YATIM (ORPHAN) DARI AKUN YANG SUDAH DIHAPUS PERMANEN
    mysqli_query($koneksi, "
        DELETE u FROM update_data_fasyankes u
        LEFT JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes
        LEFT JOIN users usr ON f.id_user = usr.id_user
        WHERE f.id_fasyankes IS NULL OR usr.id_user IS NULL
    ");
}

// Bersihkan juga sisa data permohonan perpanjangan dari akun yang sudah dihapus permanen
$cek_tbl_perp = mysqli_query($koneksi, "SHOW TABLES LIKE 'permohonan_perpanjangan'");
if ($cek_tbl_perp && mysqli_num_rows($cek_tbl_perp) > 0) {
    mysqli_query($koneksi, "
        DELETE p FROM permohonan_perpanjangan p
        LEFT JOIN fasyankes f ON p.id_fasyankes = f.id_fasyankes
        LEFT JOIN users usr ON f.id_user = usr.id_user
        WHERE f.id_fasyankes IS NULL OR usr.id_user IS NULL
    ");
}

// =========================================================================
// PROSES APPROVE / TOLAK PERUBAHAN DATA KELENGKAPAN FASYANKES
// =========================================================================
if (isset($_POST['aksi_verifikasi_update'])) {
    $id_upd     = intval($_POST['id_update']);
    $keputusan  = ($_POST['keputusan'] === 'disetujui') ? 'disetujui' : 'ditolak';
    $catatan    = mysqli_real_escape_string($koneksi, trim($_POST['catatan_admin'] ?? ''));
    $verif_sql  = mysqli_real_escape_string($koneksi, $current_verifier);
    $waktu_skrg = date('Y-m-d H:i:s');

    $q_upd_row = mysqli_query($koneksi, "SELECT * FROM update_data_fasyankes WHERE id_update = '$id_upd' LIMIT 1");
    if ($q_upd_row && mysqli_num_rows($q_upd_row) > 0) {
        $row_upd   = mysqli_fetch_assoc($q_upd_row);
        $id_faskes = intval($row_upd['id_fasyankes']);

        mysqli_query($koneksi, "UPDATE update_data_fasyankes SET 
            status_verifikasi = '$keputusan',
            catatan_admin = '$catatan',
            diverifikasi_oleh = '$verif_sql',
            tgl_verifikasi_admin = '$waktu_skrg'
            WHERE id_update = '$id_upd'");

        // Jika disetujui, sinkronkan data utama ke tabel fasyankes
        if ($keputusan === 'disetujui') {
            $faskes_cols = [];
            $q_fcols = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes");
            while ($fc = mysqli_fetch_assoc($q_fcols)) {
                $faskes_cols[] = $fc['Field'];
            }

            $pimp_sql  = mysqli_real_escape_string($koneksi, $row_upd['nama_pimpinan'] ?? '');
            $email_sql = mysqli_real_escape_string($koneksi, $row_upd['email_klinik'] ?? '');
            $alm_sql   = mysqli_real_escape_string($koneksi, $row_upd['alamat_lengkap'] ?? '');

            $upd_parts = ["nama_pimpinan = '$pimp_sql'"];
            if (in_array('email', $faskes_cols) && $email_sql !== '') {
                $upd_parts[] = "email = '$email_sql'";
            }
            if (in_array('alamat', $faskes_cols)) {
                $upd_parts[] = "alamat = '$alm_sql'";
            } elseif (in_array('alamat_fasyankes', $faskes_cols)) {
                $upd_parts[] = "alamat_fasyankes = '$alm_sql'";
            }
            mysqli_query($koneksi, "UPDATE fasyankes SET " . implode(', ', $upd_parts) . " WHERE id_fasyankes = '$id_faskes'");

            $pesan_notif = "<div class='alert-success'>Perubahan data kelengkapan Fasyankes berhasil DISETUJUI dan disinkronkan!</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>Perubahan data kelengkapan Fasyankes telah DITOLAK.</div>";
        }
    }
}

// PROSES TOGGLE (KUNCI / BUKA) STOK ICV DARI ADMIN
if (isset($_GET['toggle_stok'])) {
    $status_baru = $_GET['toggle_stok'];
    mysqli_query($koneksi, "UPDATE pengaturan_sistem SET status = '$status_baru' WHERE nama_pengaturan = 'kunci_stok_icv'");
    echo "<script>window.location.href='index.php?menu=permohonan';</script>";
    exit;
}

// Ambil Status Kunci Saat Ini
$q_set = mysqli_query($koneksi, "SELECT status FROM pengaturan_sistem WHERE nama_pengaturan = 'kunci_stok_icv'");
$d_set = mysqli_fetch_assoc($q_set);
$status_stok = $d_set['status'];

// Handle Detail Data View
$detail_id = isset($_GET['detail_id']) ? intval($_GET['detail_id']) : 0;
$detail = null;
if ($kategori == 'detail_update' && $detail_id > 0) {
    $q_detail = mysqli_query($koneksi, "
        SELECT u.*, f.nama_fasyankes, k.nama_kabupaten 
        FROM update_data_fasyankes u 
        JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes 
        JOIN users usr ON f.id_user = usr.id_user
        JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
        WHERE u.id_update = '$detail_id'
    ");
    $detail = mysqli_fetch_assoc($q_detail);
}

// Hitung jumlah pengajuan update data yang benar-benar aktif & menunggu persetujuan
$q_count_pending = mysqli_query($koneksi, "
    SELECT COUNT(*) as total 
    FROM update_data_fasyankes u
    INNER JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes
    INNER JOIN users usr ON f.id_user = usr.id_user
    WHERE u.status_verifikasi = 'menunggu'
");
$jml_pending_update = ($q_count_pending) ? intval(mysqli_fetch_assoc($q_count_pending)['total']) : 0;

// Hitung jumlah pengajuan perpanjangan masa aktif yang menunggu persetujuan
$jml_pending_perpanjangan = 0;
if ($cek_tbl_perp && mysqli_num_rows($cek_tbl_perp) > 0) {
    $q_count_perp = mysqli_query($koneksi, "
        SELECT COUNT(*) as total 
        FROM permohonan_perpanjangan p
        INNER JOIN fasyankes f ON p.id_fasyankes = f.id_fasyankes
        INNER JOIN users usr ON f.id_user = usr.id_user
        WHERE LOWER(TRIM(p.status_permohonan)) IN ('menunggu', 'pending', 'diproses')
    ");
    $jml_pending_perpanjangan = ($q_count_perp) ? intval(mysqli_fetch_assoc($q_count_perp)['total']) : 0;
}
?>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2>Permohonan & Update Data Fasyankes</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pilih kategori untuk memantau dan memverifikasi data yang diajukan oleh seluruh Fasyankes.</p>
</div>

<?php echo $pesan_notif; ?>

<?php if (empty($kategori)): ?>
    <!-- GRID KATEGORI DI ADMIN -->
    <div class="grid-cards">
        <div class="sub-card" style="border-top-color: var(--color-orange); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <h4>Permohonan Perpanjangan Masa Aktif</h4>
                    <?php if ($jml_pending_perpanjangan > 0): ?>
                        <span style="background: #f59e0b; color: white; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap;">
                            <?php echo $jml_pending_perpanjangan; ?> Menunggu
                        </span>
                    <?php endif; ?>
                </div>
                <p style="font-size: 13px; color: #666; margin-top: 5px;">Tinjau pengajuan perpanjangan izin fasyankes.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=perpanjangan" class="btn-action" style="background: var(--color-orange); text-align: center; padding: 10px; border-radius: 6px; margin-top: 15px;">Buka Kategori &rarr;</a>
        </div>
        
        <div class="sub-card" style="border-top-color: #3b82f6; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Formulir Permintaan ICV / e-ICV</h4>
                <p style="font-size: 13px; color: #475569; margin-top: 5px;">Akses layanan Formulir Permintaan Blanko ICV. (Terintegrasi dengan aplikasi MONIKA BKK Banjarmasin).</p>
            </div>
            <a href="http://monika.balaikarkesbanjarmasin.com" target="_blank" class="btn-action" style="background: #3b82f6; text-align: center; padding: 10px; border-radius: 6px; margin-top: 15px;">Buka Formulir ICV &rarr;</a>
        </div>
        
        <!-- MENU UPDATE STOK (DENGAN TOMBOL KUNCI/BUKA UNTUK ADMIN) -->
        <div class="sub-card" style="border-top-color: var(--color-teal); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <h4>Update Harian Stok ICV</h4>
                    <?php if ($status_stok == 'kunci'): ?>
                        <span style="background: #ef4444; color: white; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold;">TERKUNCI</span>
                    <?php else: ?>
                        <span style="background: #10b981; color: white; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold;">AKTIF</span>
                    <?php endif; ?>
                </div>
                <p style="font-size: 13px; color: #666; margin-top: 5px;">Pantau ketersediaan fisik stok blanko ICV fasyankes.</p>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 15px;">
                <a href="index.php?menu=permohonan&kategori=stok" class="btn-action" style="background: var(--color-teal); text-align: center; padding: 10px; border-radius: 6px;">Buka Data Stok &rarr;</a>
                
                <?php if ($status_stok == 'buka'): ?>
                    <a href="index.php?menu=permohonan&toggle_stok=kunci" onclick="return confirm('Anda yakin ingin MENGUNCI fitur input stok harian di sisi Fasyankes?')" style="background: #ef4444; color: white; text-align: center; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: bold; text-decoration: none;">Kunci Menu Fasyankes</a>
                <?php else: ?>
                    <a href="index.php?menu=permohonan&toggle_stok=buka" onclick="return confirm('Anda yakin ingin MEMBUKA KEMBALI fitur input stok harian di sisi Fasyankes?')" style="background: #10b981; color: white; text-align: center; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: bold; text-decoration: none;">Buka Menu Fasyankes</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="sub-card" style="border-top-color: var(--color-cyan); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <h4>Update Data Profil Fasyankes</h4>
                    <?php if ($jml_pending_update > 0): ?>
                        <span style="background: #f59e0b; color: white; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap;">
                            <?php echo $jml_pending_update; ?> Menunggu
                        </span>
                    <?php endif; ?>
                </div>
                <p style="font-size: 13px; color: #666; margin-top: 5px;">Tinjau & setujui histori perubahan kelengkapan data fasyankes.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: var(--color-cyan); text-align: center; padding: 10px; border-radius: 6px; margin-top: 15px;">Buka Kategori &rarr;</a>
        </div>
    </div>

<?php elseif ($kategori == 'perpanjangan'): ?>
    <!-- DATA PERPANJANGAN IZIN -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Daftar Pengajuan Perpanjangan Masa Aktif</h3>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: left;">Tgl Pengajuan</th>
                        <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: left;">Nama Fasyankes</th>
                        <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: left;">No Surat</th>
                        <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: left;">Berkas</th>
                        <th style="padding: 10px; border-bottom: 2px solid #ddd; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $q = mysqli_query($koneksi, "
                        SELECT p.*, f.nama_fasyankes 
                        FROM permohonan_perpanjangan p 
                        INNER JOIN fasyankes f ON p.id_fasyankes = f.id_fasyankes 
                        INNER JOIN users usr ON f.id_user = usr.id_user
                        ORDER BY p.created_at DESC
                    ");
                    $shown_focus = false;
                    if ($q && mysqli_num_rows($q) > 0):
                        while ($d = mysqli_fetch_assoc($q)): 
                            $is_hl = ($highlight_id > 0 && intval($d['id_permohonan'] ?? 0) === $highlight_id) || ($highlight_id === 0 && $faskes_focus > 0 && intval($d['id_fasyankes']) === $faskes_focus && !$shown_focus);
                            if ($is_hl) $shown_focus = true;
                        ?>
                        <tr <?php echo $is_hl ? 'style="background: rgba(245, 158, 11, 0.14);"' : ''; ?>>
                            <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($d['created_at'])); ?></td>
                            <td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($d['nama_fasyankes']); ?></b></td>
                            <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($d['nomor_surat']); ?></td>
                            <td style="padding: 10px; border-bottom: 1px solid #eee; font-size: 12px;">
                                <a href="../uploads/permohonan/<?php echo rawurlencode($d['file_surat']); ?>" target="_blank" style="color: var(--color-teal); font-weight: bold; display: block;">👀 Surat</a>
                                <a href="../uploads/permohonan/<?php echo rawurlencode($d['file_lampiran']); ?>" target="_blank" style="color: var(--color-orange); font-weight: bold;">👀 Lampiran</a>
                            </td>
                            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: center;"><span class="badge-pending"><?php echo htmlspecialchars($d['status_permohonan']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="padding: 25px; text-align: center; color: #64748b;">Belum ada pengajuan perpanjangan masa aktif dari Fasyankes.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($kategori == 'stok'): ?>
    <!-- DATA STOK ICV HARIAN -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box" style="padding: 0; overflow: hidden; border-radius: 8px;">
        <div style="background: #2e7d32; color: white; padding: 15px; text-align: center; font-weight: bold; letter-spacing: 1px;">
            SUMBER : APLIKASI SINKARKES
        </div>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #388e3c; color: white;">
                        <th style="padding: 15px; text-align: left;">NAMA KLINIK/RS</th>
                        <th style="padding: 15px; text-align: left;">KAB/KOTA</th>
                        <th style="padding: 15px; text-align: left;"># JUMLAH ICV/EICV TERSEDIA</th>
                        <th style="padding: 15px; text-align: left;">TANGGAL UPDATE STOK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $q = mysqli_query($koneksi, "
                        SELECT s.*, f.nama_fasyankes, k.nama_kabupaten 
                        FROM stok_icv_harian s 
                        INNER JOIN fasyankes f ON s.id_fasyankes = f.id_fasyankes 
                        INNER JOIN users usr ON f.id_user = usr.id_user
                        JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
                        ORDER BY s.tanggal_input DESC, s.id_stok DESC
                    ");
                    $shown_stok_focus = false;
                    if ($q && mysqli_num_rows($q) > 0):
                        while ($d = mysqli_fetch_assoc($q)): 
                            $is_hl = ($highlight_id > 0 && intval($d['id_stok']) === $highlight_id) || ($highlight_id === 0 && $faskes_focus > 0 && intval($d['id_fasyankes']) === $faskes_focus && !$shown_stok_focus);
                            if ($is_hl) $shown_stok_focus = true;
                        ?>
                        <tr style="background: <?php echo $is_hl ? '#fef08a' : '#e8f5e9'; ?>;">
                            <td style="padding: 15px; border-bottom: 2px solid white; font-weight: bold; color: #1b5e20;"><?php echo strtoupper(htmlspecialchars($d['nama_fasyankes'])); ?></td>
                            <td style="padding: 15px; border-bottom: 2px solid white; color: #2e7d32;"><?php echo strtoupper(htmlspecialchars($d['nama_kabupaten'])); ?></td>
                            <td style="padding: 15px; border-bottom: 2px solid white; font-weight: bold; font-size: 16px; color: #c62828;"><?php echo number_format($d['jumlah_stok']); ?> BUKU</td>
                            <td style="padding: 15px; border-bottom: 2px solid white; color: #333; font-style: italic;"><?php echo date('d F Y', strtotime($d['tanggal_input'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="padding: 25px; text-align: center; color: #64748b; background: #fff;">Belum ada data laporan stok harian ICV.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($kategori == 'update_data'): ?>
    <!-- TABEL DATA HISTORI UPDATE PROFIL FASYANKES -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Riwayat Update Data Kelengkapan Fasyankes</h3>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Waktu Update</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Nama Klinik</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Data yang Diubah</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Pimpinan</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: center;">Status Approval</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: center;">Detail & Tinjau</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $q = mysqli_query($koneksi, "
                        SELECT u.*, f.nama_fasyankes 
                        FROM update_data_fasyankes u 
                        INNER JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes 
                        INNER JOIN users usr ON f.id_user = usr.id_user
                        ORDER BY FIELD(u.status_verifikasi, 'menunggu', 'disetujui', 'ditolak'), u.created_at DESC
                    ");
                    $shown_upd_focus = false;
                    if ($q && mysqli_num_rows($q) > 0):
                        while ($d = mysqli_fetch_assoc($q)):
                            $jenis_list = !empty($d['jenis_perubahan']) ? explode(',', $d['jenis_perubahan']) : [];
                            $ringkasan_lines = !empty($d['ringkasan_perubahan']) ? array_filter(explode("\n", trim($d['ringkasan_perubahan']))) : [];
                            $st_verif = $d['status_verifikasi'] ?? 'menunggu';
                            $is_hl = ($faskes_focus > 0 && intval($d['id_fasyankes']) === $faskes_focus && !$shown_upd_focus);
                            if ($is_hl) $shown_upd_focus = true;
                        ?>
                        <tr <?php echo $is_hl ? 'style="background: rgba(14, 165, 233, 0.12);"' : ''; ?>>
                            <td style="padding: 12px; border-bottom: 1px solid #eee; white-space: nowrap;"><?php echo date('d M Y, H:i', strtotime($d['created_at'])); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #eee; color: var(--color-cyan);"><b><?php echo htmlspecialchars($d['nama_fasyankes']); ?></b></td>
                            <td style="padding: 12px; border-bottom: 1px solid #eee; max-width: 310px;">
                                <?php if (!empty($jenis_list)): ?>
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 5px;">
                                        <?php foreach ($jenis_list as $jl): ?>
                                            <span style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">
                                                <?php echo htmlspecialchars(trim($jl)); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($ringkasan_lines)): ?>
                                    <ul style="margin: 0; padding-left: 16px; font-size: 12px; color: #475569; line-height: 1.45;">
                                        <?php foreach (array_slice($ringkasan_lines, 0, 3) as $rl): ?>
                                            <li><?php echo htmlspecialchars($rl); ?></li>
                                        <?php endforeach; ?>
                                        <?php if (count($ringkasan_lines) > 3): ?>
                                            <li style="color: #0284c7; font-weight: 600;">+<?php echo count($ringkasan_lines) - 3; ?> perubahan lainnya</li>
                                        <?php endif; ?>
                                    </ul>
                                <?php elseif (empty($jenis_list)): ?>
                                    <span style="color: #94a3b8; font-size: 12px;">Pembaruan data kelengkapan</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($d['nama_pimpinan']); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center; white-space: nowrap;">
                                <?php if ($st_verif === 'disetujui'): ?>
                                    <span class="badge-aktif">DISETUJUI</span>
                                <?php elseif ($st_verif === 'ditolak'): ?>
                                    <span class="badge-nonaktif">DITOLAK</span>
                                <?php else: ?>
                                    <span class="badge-pending">MENUNGGU</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center; white-space: nowrap;">
                                <a href="index.php?menu=permohonan&kategori=detail_update&detail_id=<?php echo $d['id_update']; ?>" style="background: var(--color-teal); color: white; padding: 7px 13px; border-radius: 6px; text-decoration: none; font-size: 12.5px; font-weight: bold; display: inline-block;">
                                    <?php echo ($st_verif === 'menunggu') ? 'Tinjau & Approve →' : 'Lihat Detail →'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="padding: 25px; text-align: center; color: #64748b;">Belum ada riwayat pengajuan update data profil Fasyankes.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($kategori == 'detail_update' && $detail): ?>
    <?php $st_verif_detail = $detail['status_verifikasi'] ?? 'menunggu'; ?>
    <!-- HALAMAN LIHAT DETAIL FULL INPUTAN & PERUBAHAN + PANEL APPROVE ADMIN -->
    <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali ke Tabel</a>
    
    <div class="card-box">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 10px;">
            <div>
                <h3 style="margin-bottom: 4px; color: var(--color-cyan);">Detail Data Fasyankes</h3>
                <p style="color: #666; margin: 0; font-size: 14px;">Dikirim pada: <?php echo date('d F Y, H:i', strtotime($detail['created_at'])); ?> WITA</p>
            </div>
            <div>
                <?php if ($st_verif_detail === 'disetujui'): ?>
                    <span class="badge-aktif">STATUS: DISETUJUI</span>
                <?php elseif ($st_verif_detail === 'ditolak'): ?>
                    <span class="badge-nonaktif">STATUS: DITOLAK</span>
                <?php else: ?>
                    <span class="badge-pending">STATUS: MENUNGGU APPROVAL ADMIN</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- PANEL PERSETUJUAN / APPROVAL ADMIN -->
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-left: 5px solid <?php echo ($st_verif_detail === 'disetujui') ? '#10b981' : (($st_verif_detail === 'ditolak') ? '#ef4444' : '#f59e0b'); ?>; border-radius: 12px; padding: 18px; margin-bottom: 22px;">
            <h4 style="margin-bottom: 8px; color: var(--text-main);">Verifikasi & Persetujuan Perubahan Data</h4>
            <?php if (!empty($detail['diverifikasi_oleh'])): ?>
                <p style="font-size: 13px; color: #475569; margin-bottom: 8px;">
                    Terakhir diverifikasi oleh <b><?php echo htmlspecialchars($detail['diverifikasi_oleh']); ?></b>
                    <?php if (!empty($detail['tgl_verifikasi_admin'])): ?>
                        pada <?php echo date('d M Y, H:i', strtotime($detail['tgl_verifikasi_admin'])); ?> WITA
                    <?php endif; ?>
                </p>
            <?php endif; ?>
            <?php if (!empty($detail['catatan_admin'])): ?>
                <p style="font-size: 13px; color: #334155; background: #fff; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 12px;">
                    <b>Catatan Admin:</b> <?php echo nl2br(htmlspecialchars($detail['catatan_admin'])); ?>
                </p>
            <?php endif; ?>

            <form action="index.php?menu=permohonan&kategori=detail_update&detail_id=<?php echo $detail['id_update']; ?>" method="POST">
                <input type="hidden" name="id_update" value="<?php echo intval($detail['id_update']); ?>">
                <div class="form-group-admin" style="margin-bottom: 12px;">
                    <label style="font-size: 13px;">Catatan Verifikasi Admin (Opsional / Wajib diisi jika menolak):</label>
                    <input type="text" name="catatan_admin" value="<?php echo htmlspecialchars($detail['catatan_admin'] ?? ''); ?>" placeholder="Tulis catatan persetujuan atau alasan penolakan untuk Fasyankes...">
                </div>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="submit" name="aksi_verifikasi_update" value="1" onclick="this.form.keputusan.value='disetujui'; return confirm('Setujui perubahan data Fasyankes ini? Data profil Fasyankes akan diperbarui secara resmi.');" class="btn-aksi btn-acc" style="padding: 10px 18px;">
                        ✓ Setujui Perubahan Data (Approve)
                    </button>
                    <button type="submit" name="aksi_verifikasi_update" value="1" onclick="this.form.keputusan.value='ditolak'; return confirm('Tolak pengajuan perubahan data ini?');" class="btn-aksi btn-rej" style="padding: 10px 18px;">
                        ✕ Tolak Perubahan Data
                    </button>
                    <input type="hidden" name="keputusan" value="disetujui">
                </div>
            </form>
        </div>

        <!-- RINGKASAN DATA YANG DIUBAH -->
        <div style="background: #eef2ff; border: 1px solid #c7d2fe; border-left: 5px solid #4f46e5; border-radius: 10px; padding: 16px; margin-bottom: 22px;">
            <h4 style="color: #3730a3; margin-bottom: 8px; font-size: 15px;">Ringkasan Data yang Diubah oleh Fasyankes</h4>
            <p style="font-size: 13.5px; color: #1e293b; margin-bottom: 8px;">
                <b>Kategori yang Dipilih:</b> <?php echo !empty($detail['jenis_perubahan']) ? htmlspecialchars($detail['jenis_perubahan']) : '-'; ?>
            </p>
            <?php
            $detail_diff = !empty($detail['ringkasan_perubahan']) ? array_filter(explode("\n", trim($detail['ringkasan_perubahan']))) : [];
            if (!empty($detail_diff)):
            ?>
                <div style="font-size: 13px; color: #334155;">
                    <b>Rincian Perubahan Field:</b>
                    <ul style="margin: 6px 0 0 18px; line-height: 1.6;">
                        <?php foreach ($detail_diff as $item_diff): ?>
                            <li><?php echo htmlspecialchars($item_diff); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        
        <table style="width: 100%; border-collapse: collapse;">
            <!-- PROFIL -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-cyan);">PROFIL FASYANKES</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee; width: 35%;">Nama Klinik/RS</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight:bold;"><?php echo htmlspecialchars($detail['nama_fasyankes']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Lokasi (Kabupaten/Kota)</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_kabupaten']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Alamat Lengkap Fasyankes</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($detail['alamat_lengkap']) ? nl2br(htmlspecialchars($detail['alamat_lengkap'])) : '-'; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Email Klinik/RS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['email_klinik']); ?></td></tr>
            
            <!-- PIMPINAN -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-teal); border-top: 2px solid #fff;">DATA PIMPINAN</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_pimpinan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nomor Handphone Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['no_hp_pimpinan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin OSS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['masa_berlaku_izin_oss']); ?></td></tr>

            <!-- DOKTER -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-orange); border-top: 2px solid #fff;">DATA DOKTER VAKSINATOR</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 1</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($detail['nama_dok_1']); ?></b> <br>SIP: <?php echo htmlspecialchars($detail['sip_dok_1']); ?> | Vaccinology: <?php echo htmlspecialchars($detail['vacc_dok_1']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 2</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo $detail['nama_dok_2'] ? htmlspecialchars($detail['nama_dok_2']) : '-'; ?></b> <br>SIP: <?php echo $detail['sip_dok_2'] ?: '-'; ?> | Vaccinology: <?php echo $detail['vacc_dok_2'] ?: '-'; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo $detail['nama_dok_3'] ? htmlspecialchars($detail['nama_dok_3']) : '-'; ?></b> <br>SIP: <?php echo $detail['sip_dok_3'] ?: '-'; ?> | Vaccinology: <?php echo $detail['vacc_dok_3'] ?: '-'; ?></td></tr>

            <!-- ADMIN -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #db2777; border-top: 2px solid #fff;">ADMIN & PERWAKILAN GRUP</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Admin Utama</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_admin']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Admin Utama</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['no_hp_admin']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Admin Tambahan (Opsional)</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($detail['nama_admin_2']) ? htmlspecialchars($detail['nama_admin_2']) : '-'; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Admin Tambahan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo !empty($detail['no_hp_admin_2']) ? htmlspecialchars($detail['no_hp_admin_2']) : '-'; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masuk Grup ICV?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['grup_perwakilan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Belum Masuk Grup</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['no_hp_perwakilan'] ?: '-'; ?></td></tr>

            <!-- LEGALITAS & LIMBAH -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #7c3aed; border-top: 2px solid #fff;">LEGALITAS, LIMBAH & BKK</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">PT Pengelola Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['pihak_ketiga_limbah']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['masa_berlaku_limbah']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Permohonan BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['tgl_surat_permohonan_bkk']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Verifikasi BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['tgl_verifikasi_bkk']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl TTD MOU BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['tgl_ttd_mou']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight:bold; color:var(--color-teal);"><?php echo htmlspecialchars($detail['tgl_berlaku_izin_bkk']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Ada Penolakan?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['ada_penolakan']); ?> <?php if($detail['ada_penolakan']=='Ya') echo "(".htmlspecialchars($detail['tgl_surat_penolakan']).")"; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Kerjasama Apotik</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['masa_berlaku_kerjasama_apotik'] ?: '-'; ?></td></tr>

            <!-- DOKUMEN -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #0284c7; border-top: 2px solid #fff;">BERKAS & DOKUMEN PENDUKUNG</td></tr>
            <tr>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">Berkas Izin BKK</td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <?php if (!empty($detail['file_izin_bkk'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($detail['file_izin_bkk']); ?>" target="_blank" style="background:var(--color-cyan); color:white; padding:5px 10px; border-radius:4px; text-decoration:none; font-size:12px;">Lihat / Unduh Dokumen</a>
                    <?php else: ?>
                        <span style="color:red;">Tidak ada file dilampirkan</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">Surat Permohonan Perubahan Data</td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <?php if (!empty($detail['file_surat_perubahan'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($detail['file_surat_perubahan']); ?>" target="_blank" style="background:#4f46e5; color:white; padding:5px 10px; border-radius:4px; text-decoration:none; font-size:12px;">Lihat / Unduh Surat</a>
                    <?php else: ?>
                        <span style="color:#64748b;">Tidak ada file dilampirkan</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">Lampiran Perubahan Data</td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <?php if (!empty($detail['file_lampiran_perubahan'])): ?>
                        <a href="../uploads/permohonan/<?php echo rawurlencode($detail['file_lampiran_perubahan']); ?>" target="_blank" style="background:#0d9488; color:white; padding:5px 10px; border-radius:4px; text-decoration:none; font-size:12px;">Lihat / Unduh Lampiran</a>
                    <?php else: ?>
                        <span style="color:#64748b;">Tidak ada file dilampirkan</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
<?php endif; ?>