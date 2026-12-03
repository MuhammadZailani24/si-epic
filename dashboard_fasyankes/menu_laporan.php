<?php
include __DIR__ . '/../config/koneksi.php';
include_once __DIR__ . '/../config/wa_fonnte.php';

$id_user = intval($_SESSION['id_user']);
$q_faskes = mysqli_query($koneksi, "SELECT id_fasyankes, nama_fasyankes FROM fasyankes WHERE id_user = '$id_user' LIMIT 1");
$faskes = mysqli_fetch_assoc($q_faskes);
$id_faskes = intval($faskes['id_fasyankes']);

// =========================================================================
// AUTO-PATCH DATABASE: Pastikan kolom created_at & log_aktivitas lengkap
// =========================================================================
$cek_lap_col = mysqli_query($koneksi, "SHOW COLUMNS FROM laporan_bulanan LIKE 'created_at'");
if ($cek_lap_col && mysqli_num_rows($cek_lap_col) == 0) {
    mysqli_query($koneksi, "ALTER TABLE laporan_bulanan ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
}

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

$pesan_notif = "";
$tanggal_hari_ini = date('Y-m-d');
$tahun_sekarang   = date('Y');

// Proses Upload Laporan
if (isset($_POST['kirim_laporan'])) {
    // Kunci tanggal dan tahun pelaporan sesuai waktu saat menginput (server-side)
    $tanggal_lapor  = date('Y-m-d');
    $waktu_sekarang = date('Y-m-d H:i:s');
    $bulan_lapor    = mysqli_real_escape_string($koneksi, trim($_POST['bulan_lapor']));
    $tahun_lapor    = date('Y');
    $status_laporan = mysqli_real_escape_string($koneksi, trim($_POST['status_laporan']));

    // Proses File PDF
    $nama_file = $_FILES['file_laporan']['name'];
    $tmp_file  = $_FILES['file_laporan']['tmp_name'];
    $ext       = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    if ($ext !== 'pdf') {
        $pesan_notif = "<div class='alert-error'>Gagal! Format file laporan harus berupa PDF.</div>";
    } elseif ($_FILES['file_laporan']['error'] !== 0) {
        $pesan_notif = "<div class='alert-error'>Gagal mengunggah berkas PDF. Silakan coba kembali.</div>";
    } else {
        $target_dir = __DIR__ . "/../uploads/laporan/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $nama_file_baru = time() . "_" . $id_faskes . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $nama_file);
        $folder_tujuan  = $target_dir . $nama_file_baru;

        if (move_uploaded_file($tmp_file, $folder_tujuan)) {
            $query_insert = "INSERT INTO laporan_bulanan (id_fasyankes, tanggal_lapor, bulan_lapor, tahun_lapor, status_laporan, file_laporan, created_at) 
                             VALUES ('$id_faskes', '$tanggal_lapor', '$bulan_lapor', '$tahun_lapor', '$status_laporan', '$nama_file_baru', '$waktu_sekarang')";
            
            if (mysqli_query($koneksi, $query_insert)) {
                $id_laporan_baru = mysqli_insert_id($koneksi);

                // Catat aktivitas ke log admin dengan link langsung menuju laporan ini
                $ket_log    = mysqli_real_escape_string($koneksi, "Mengirim Laporan Bulanan periode $bulan_lapor $tahun_lapor ($status_laporan)");
                $target_url = mysqli_real_escape_string($koneksi, "index.php?menu=laporan&faskes_id=$id_faskes&highlight_id=$id_laporan_baru");
                mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan, target_url, ref_id, created_at) 
                                        VALUES ('$id_faskes', 'Upload Laporan', '$ket_log', '$target_url', '$id_laporan_baru', '$waktu_sekarang')");

                // Kirim Notifikasi WA ke Grup Petugas (Fonnte Anti-Spam)
                $nama_faskes_wa = $faskes['nama_fasyankes'];
                $jam_wita       = date('d M Y, H:i') . ' WITA';
                $pesan_wa       = "*[LAPORAN BULANAN BARU]*\n\n"
                                . "Fasyankes : *{$nama_faskes_wa}*\n"
                                . "Periode : *{$bulan_lapor} {$tahun_lapor}*\n"
                                . "Status : {$status_laporan}\n"
                                . "Waktu Kirim : {$jam_wita}\n\n"
                                . "Silakan periksa dan verifikasi berkas PDF melalui Dashboard Admin.";
                kirimNotifWAGrup($pesan_wa);
                
                $pesan_notif = "<div class='alert-success'>Laporan Bulanan periode <b>$bulan_lapor $tahun_lapor</b> berhasil dikirim pada pukul <b>" . date('H:i') . " WITA</b>!</div>";
            } else {
                $pesan_notif = "<div class='alert-error'>Terjadi kesalahan database saat menyimpan laporan.</div>";
            }
        } else {
            $pesan_notif = "<div class='alert-error'>Gagal mengunggah file ke server.</div>";
        }
    }
}
?>

<style>
    .form-laporan-rapih .form-group {
        margin-bottom: 20px;
    }
    .form-laporan-rapih .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }
    .form-laporan-rapih input[type="file"] {
        display: block;
        width: 100%;
        padding: 10px 12px;
        box-sizing: border-box;
    }
</style>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Laporan Bulanan Layanan Vaksinasi</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Silakan unggah dokumen laporan bulanan klinik/rumah sakit Anda dalam format PDF.</p>
</div>

<?php echo $pesan_notif; ?>

<!-- FORM UPLOAD LAPORAN -->
<div class="card-box">
    <h3 style="margin-bottom: 20px; color: var(--color-teal);">Kirim Laporan Baru</h3>
    <form class="form-laporan-rapih" action="index.php?menu=laporan" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Tanggal Pelaporan (Terkunci Otomatis Hari Ini)</label>
            <input type="date" name="tanggal_lapor" value="<?php echo $tanggal_hari_ini; ?>" min="<?php echo $tanggal_hari_ini; ?>" max="<?php echo $tanggal_hari_ini; ?>" readonly onkeydown="return false;" style="background: var(--surface-2); cursor: not-allowed; font-weight: 700; opacity: 0.85;" required>
            <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 6px;">Tanggal dikunci otomatis sesuai tanggal pengiriman laporan hari ini.</small>
        </div>

        <div class="form-group">
            <label>Bulan Laporan</label>
            <select name="bulan_lapor" required>
                <option value="Januari">Januari</option>
                <option value="Februari">Februari</option>
                <option value="Maret">Maret</option>
                <option value="April">April</option>
                <option value="Mei">Mei</option>
                <option value="Juni">Juni</option>
                <option value="Juli">Juli</option>
                <option value="Agustus">Agustus</option>
                <option value="September">September</option>
                <option value="Oktober">Oktober</option>
                <option value="November">November</option>
                <option value="Desember">Desember</option>
            </select>
        </div>

        <div class="form-group">
            <label>Tahun Pelaporan (Terkunci)</label>
            <input type="number" name="tahun_lapor" value="<?php echo $tahun_sekarang; ?>" min="<?php echo $tahun_sekarang; ?>" max="<?php echo $tahun_sekarang; ?>" readonly onkeydown="return false;" style="background: var(--surface-2); cursor: not-allowed; font-weight: 700; opacity: 0.85;" required>
        </div>

        <div class="form-group">
            <label>Status Pengiriman Laporan</label>
            <select name="status_laporan" required>
                <option value="Laporan Pertama">Laporan Pertama</option>
                <option value="Laporan Revisi">Laporan Revisi</option>
            </select>
        </div>

        <div class="form-group" style="margin-top: 22px; margin-bottom: 24px;">
            <label>Unggah Berkas Laporan (Wajib PDF)</label>
            <input type="file" name="file_laporan" accept="application/pdf" required>
            <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 6px;">Hanya mendukung berkas format PDF.</small>
        </div>

        <button type="submit" name="kirim_laporan" class="btn-submit" style="background-color: var(--color-teal); width: 100%; border: none; padding: 13px; color: white; border-radius: 6px; font-weight: bold; cursor: pointer;">Kirim Laporan Bulanan</button>
    </form>
</div>

<!-- RIWAYAT LAPORAN FASYANKES (DI BAWAH MENU INPUT) -->
<div class="card-box">
    <h3 style="margin-bottom: 18px; color: var(--color-orange);">Riwayat Laporan Bulanan Anda</h3>
    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
            <thead>
                <tr style="background-color: #f8f9fa; text-align: left;">
                    <th style="padding: 12px; border-bottom: 2px solid #ddd;">Tgl & Jam Upload</th>
                    <th style="padding: 12px; border-bottom: 2px solid #ddd;">Periode</th>
                    <th style="padding: 12px; border-bottom: 2px solid #ddd;">Status</th>
                    <th style="padding: 12px; border-bottom: 2px solid #ddd;">Berkas</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $riwayat = mysqli_query($koneksi, "SELECT * FROM laporan_bulanan WHERE id_fasyankes = '$id_faskes' ORDER BY tahun_lapor DESC, created_at DESC, id_laporan DESC");
                if ($riwayat && mysqli_num_rows($riwayat) > 0):
                    while ($r = mysqli_fetch_assoc($riwayat)):
                        $waktu_upload = !empty($r['created_at']) ? $r['created_at'] : $r['tanggal_lapor'];
                        $jam_upload   = !empty($r['created_at']) ? date('H:i', strtotime($r['created_at'])) . ' WITA' : '-';
                ?>
                <tr>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;">
                        <div style="font-weight: 700; color: var(--text-main);">
                            <?php echo date('d M Y', strtotime($waktu_upload)); ?>
                        </div>
                        <div style="font-size: 12px; color: var(--color-teal); font-weight: 700; margin-top: 2px;">
                            Jam <?php echo $jam_upload; ?>
                        </div>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($r['bulan_lapor'] . ' ' . $r['tahun_lapor']); ?></b></td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;">
                        <?php if ($r['status_laporan'] == 'Laporan Pertama'): ?>
                            <span style="background: var(--color-teal); color: white; padding: 4px 10px; border-radius: 4px; font-size: 11.5px; font-weight: 600;">Pertama</span>
                        <?php else: ?>
                            <span style="background: var(--color-orange); color: white; padding: 4px 10px; border-radius: 4px; font-size: 11.5px; font-weight: 600;">Revisi</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;">
                        <a href="../uploads/laporan/<?php echo rawurlencode($r['file_laporan']); ?>" target="_blank" style="color: var(--color-cyan); font-weight: bold; text-decoration: none;">Lihat PDF</a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="4" style="padding: 18px; text-align: center; color: #888;">Belum ada laporan yang dikirim.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>