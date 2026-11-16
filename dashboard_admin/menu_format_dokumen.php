<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";

$target_dir = __DIR__ . '/../uploads/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// =========================================================================
// AUTO-PATCH: Pastikan kolom 'urutan' ada di tabel dokumen_publik
// =========================================================================
$cek_kolom_urutan = mysqli_query($koneksi, "SHOW COLUMNS FROM dokumen_publik LIKE 'urutan'");
if(mysqli_num_rows($cek_kolom_urutan) == 0) {
    mysqli_query($koneksi, "ALTER TABLE dokumen_publik ADD urutan INT DEFAULT 0 AFTER kategori");
}

// =========================================================================
// FITUR NAIK / TURUN (UBAH URUTAN)
// =========================================================================
if (isset($_GET['aksi_urut']) && isset($_GET['id_dok']) && isset($_GET['urutan_sekarang'])) {
    $id_dok = intval($_GET['id_dok']);
    $urutan_sekarang = intval($_GET['urutan_sekarang']);
    $aksi = $_GET['aksi_urut'];
    
    // Tentukan urutan target (Naik = urutan - 1, Turun = urutan + 1)
    $urutan_target = ($aksi == 'naik') ? $urutan_sekarang - 1 : $urutan_sekarang + 1;
    
    // Pastikan urutan tidak lebih kecil dari 0
    if ($urutan_target >= 0) {
        // Cari dokumen yang menempati urutan target dan tukar posisinya
        $cek_target = mysqli_query($koneksi, "SELECT id_dokumen FROM dokumen_publik WHERE kategori = 'format_dokumen' AND urutan = '$urutan_target'");
        if (mysqli_num_rows($cek_target) > 0) {
            $dok_target = mysqli_fetch_assoc($cek_target);
            $id_target = $dok_target['id_dokumen'];
            // Pindahkan dokumen target ke urutan sekarang
            mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_sekarang' WHERE id_dokumen = '$id_target'");
        }
        // Pindahkan dokumen yang dipilih ke urutan target
        mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_target' WHERE id_dokumen = '$id_dok'");
    }
    
    echo "<script>window.location.href = 'index.php?menu=format_dokumen';</script>";
    exit;
}

// =========================================================================
// PROSES UPLOAD FORMAT DOKUMEN
// =========================================================================
if (isset($_POST['upload_format'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $kategori = 'format_dokumen';
    
    $nama_file = $_FILES['file_dok']['name'];
    $tmp_file = $_FILES['file_dok']['tmp_name'];
    
    $nama_file_clean = time() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $nama_file);
    $target_file = $target_dir . $nama_file_clean;
    $id_user = $_SESSION['id_user'];

    // Ambil nilai urutan tertinggi saat ini untuk ditempatkan di urutan paling bawah
    $q_max = mysqli_query($koneksi, "SELECT MAX(urutan) as max_urut FROM dokumen_publik WHERE kategori = 'format_dokumen'");
    $d_max = mysqli_fetch_assoc($q_max);
    $urutan_baru = intval($d_max['max_urut']) + 1;

    if (move_uploaded_file($tmp_file, $target_file)) {
        $q_insert = mysqli_query($koneksi, "INSERT INTO dokumen_publik (judul_dokumen, kategori, urutan, nama_file, diunggah_oleh) VALUES ('$judul', '$kategori', '$urutan_baru', '$nama_file_clean', '$id_user')");
        if ($q_insert) {
            $pesan_notif = "<div class='alert-success'>Format dokumen berhasil diunggah dan siap diunduh oleh Fasyankes!</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>File terunggah, namun gagal menyimpan ke database.</div>";
        }
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal memindahkan file ke folder uploads.</div>";
    }
}

// =========================================================================
// PROSES HAPUS FORMAT DOKUMEN
// =========================================================================
if (isset($_GET['hapus_id'])) {
    $id_hapus = intval($_GET['hapus_id']);
    $q_file = mysqli_query($koneksi, "SELECT nama_file FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    if (mysqli_num_rows($q_file) > 0) {
        $data_file = mysqli_fetch_assoc($q_file);
        $file_path = $target_dir . $data_file['nama_file'];
        if (file_exists($file_path)) { unlink($file_path); }
        mysqli_query($koneksi, "DELETE FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
        
        // Susun ulang urutan agar tidak ada angka yang bolong
        $q_susun = mysqli_query($koneksi, "SELECT id_dokumen FROM dokumen_publik WHERE kategori = 'format_dokumen' ORDER BY urutan ASC, created_at ASC");
        $u = 0;
        while ($d_susun = mysqli_fetch_assoc($q_susun)) {
            $id_s = $d_susun['id_dokumen'];
            mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$u' WHERE id_dokumen = '$id_s'");
            $u++;
        }
    }
    echo "<script>window.location.href = 'index.php?menu=format_dokumen';</script>";
    exit;
}

// Ambil list dokumen dengan mengurutkan berdasarkan kolom 'urutan' ASCENDING
$dokumen_list = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = 'format_dokumen' ORDER BY urutan ASC, created_at ASC");
?>

<div class="card-box" style="border-left: 6px solid var(--color-cyan);">
    <h2>Kelola Format Dokumen Pelaksanaan</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Unggah template atau format dokumen resmi untuk fasyankes dan atur posisi urutan tampilnya.</p>
</div>

<?php echo $pesan_notif; ?>

<div class="card-box">
    <h3>Upload Format Dokumen Baru</h3>
    <form action="" method="POST" enctype="multipart/form-data" style="margin-top:15px;">
        <div class="form-group-admin">
            <label>Judul Format Dokumen</label>
            <input type="text" name="judul" required placeholder="Contoh: Template Berita Acara Pelayanan">
        </div>
        <div class="form-group-admin" style="margin-top: 10px;">
            <label>File Template (PDF / DOCX)</label>
            <input type="file" name="file_dok" required accept=".pdf,.doc,.docx">
        </div>
        <button type="submit" name="upload_format" class="btn-submit-admin" style="background-color: var(--color-cyan); color: white; margin-top: 10px;">Upload Template</button>
    </form>
</div>

<!-- TABEL RIWAYAT FORMAT DOKUMEN -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan);">
    <h3>Daftar Format Dokumen Terunggah</h3>
    <?php if(mysqli_num_rows($dokumen_list) > 0): ?>
    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
        <thead>
            <tr>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left; width: 60px;">Urutan</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center; width: 120px;">Atur Posisi</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Judul Dokumen</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Tanggal Upload</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no=1; 
            $total_data = mysqli_num_rows($dokumen_list);
            while($dok = mysqli_fetch_assoc($dokumen_list)): 
            ?>
            <tr>
                <!-- Menampilkan urutan asli dari tabel database (dimulai dari 1 untuk visual) -->
                <td style="padding: 12px; border-bottom: 1px solid #eee; font-weight: bold; color: var(--color-cyan);">
                    #<?php echo $dok['urutan'] + 1; ?>
                </td>
                
                <!-- Tombol Naik / Turun -->
                <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                    <div style="display: flex; gap: 5px; justify-content: center;">
                        <?php if ($dok['urutan'] > 0): ?>
                            <a href="index.php?menu=format_dokumen&aksi_urut=naik&id_dok=<?php echo $dok['id_dokumen']; ?>&urutan_sekarang=<?php echo $dok['urutan']; ?>" style="background: #10b981; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px;" title="Geser ke Atas">▲</a>
                        <?php else: ?>
                            <span style="background: #e2e8f0; color: #cbd5e1; padding: 4px 8px; border-radius: 4px; font-size: 12px; cursor: not-allowed;">▲</span>
                        <?php endif; ?>

                        <?php if ($dok['urutan'] < ($total_data - 1)): ?>
                            <a href="index.php?menu=format_dokumen&aksi_urut=turun&id_dok=<?php echo $dok['id_dokumen']; ?>&urutan_sekarang=<?php echo $dok['urutan']; ?>" style="background: #f59e0b; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px;" title="Geser ke Bawah">▼</a>
                        <?php else: ?>
                            <span style="background: #e2e8f0; color: #cbd5e1; padding: 4px 8px; border-radius: 4px; font-size: 12px; cursor: not-allowed;">▼</span>
                        <?php endif; ?>
                    </div>
                </td>

                <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($dok['judul_dokumen']); ?></b></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($dok['created_at'])); ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                    <a href="../uploads/<?php echo htmlspecialchars($dok['nama_file']); ?>" target="_blank" class="btn-action" style="background: #555; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Lihat</a>
                    <a href="../uploads/<?php echo htmlspecialchars($dok['nama_file']); ?>" download class="btn-action" style="background: var(--color-teal); padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Download</a>
                    <a href="index.php?menu=format_dokumen&hapus_id=<?php echo $dok['id_dokumen']; ?>" class="btn-aksi btn-rej" onclick="return confirm('Hapus format dokumen ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align: center; color: var(--text-light); padding: 20px;">Belum ada format dokumen yang diunggah.</p>
    <?php endif; ?>
</div>