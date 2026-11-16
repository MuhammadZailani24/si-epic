<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";

// =========================================================================
// AUTO-PATCH DATABASE: Tambah kolom video
// =========================================================================
$cek_col_video = mysqli_query($koneksi, "SHOW COLUMNS FROM berita_fasyankes LIKE 'video'");
if(mysqli_num_rows($cek_col_video) == 0) {
    mysqli_query($koneksi, "ALTER TABLE berita_fasyankes ADD video VARCHAR(255) NULL AFTER foto");
}

// Pastikan folder untuk foto & video berita tersedia
$target_dir = __DIR__ . '/../uploads/berita/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Proses Hapus Berita beserta file fisiknya (Foto & Video)
if (isset($_GET['hapus_berita'])) {
    $id_hapus = intval($_GET['hapus_berita']);
    
    // Cari data foto dan video untuk dihapus dari server
    $q_file = mysqli_query($koneksi, "SELECT foto, video FROM berita_fasyankes WHERE id_berita = '$id_hapus'");
    if (mysqli_num_rows($q_file) > 0) {
        $data_berita = mysqli_fetch_assoc($q_file);
        
        // Hapus Foto
        if (!empty($data_berita['foto'])) {
            $foto_array = json_decode($data_berita['foto'], true);
            if (is_array($foto_array)) {
                foreach ($foto_array as $file_foto) {
                    $file_path = $target_dir . $file_foto;
                    if (file_exists($file_path)) unlink($file_path);
                }
            }
        }
        
        // Hapus Video
        if (!empty($data_berita['video'])) {
            $video_path = $target_dir . $data_berita['video'];
            if (file_exists($video_path)) unlink($video_path);
        }
    }
    
    mysqli_query($koneksi, "DELETE FROM berita_fasyankes WHERE id_berita = '$id_hapus'");
    echo "<script>window.location.href = 'index.php?menu=berita';</script>";
    exit;
}

// Proses Kirim Berita
if (isset($_POST['kirim_berita'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul_berita']);
    $isi = mysqli_real_escape_string($koneksi, $_POST['isi_berita']);
    $id_penulis = $_SESSION['id_user'];
    
    $uploaded_files = [];
    $video_name = NULL;
    
    // Proses Upload Multi-Foto
    if (isset($_FILES['foto_berita']) && !empty($_FILES['foto_berita']['name'][0])) {
        $total_files = count($_FILES['foto_berita']['name']);
        for ($i = 0; $i < $total_files; $i++) {
            $nama_file = $_FILES['foto_berita']['name'][$i];
            $tmp_file = $_FILES['foto_berita']['tmp_name'][$i];
            
            $nama_file_clean = time() . '_' . $i . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $nama_file);
            if (move_uploaded_file($tmp_file, $target_dir . $nama_file_clean)) {
                $uploaded_files[] = $nama_file_clean;
            }
        }
    }
    
    // Proses Upload Video (Hanya 1 Video per berita)
    if (isset($_FILES['video_berita']) && $_FILES['video_berita']['error'] == 0) {
        $nama_video = $_FILES['video_berita']['name'];
        $tmp_video = $_FILES['video_berita']['tmp_name'];
        
        $nama_video_clean = time() . '_vid_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $nama_video);
        if (move_uploaded_file($tmp_video, $target_dir . $nama_video_clean)) {
            $video_name = $nama_video_clean;
        }
    }
    
    // Format nilai untuk SQL
    $foto_json = empty($uploaded_files) ? NULL : json_encode($uploaded_files);
    $foto_json_escaped = $foto_json ? "'" . mysqli_real_escape_string($koneksi, $foto_json) . "'" : "NULL";
    $video_val = $video_name ? "'" . mysqli_real_escape_string($koneksi, $video_name) . "'" : "NULL";

    $insert = mysqli_query($koneksi, "INSERT INTO berita_fasyankes (judul_berita, isi_berita, id_penulis, foto, video) VALUES ('$judul', '$isi', '$id_penulis', $foto_json_escaped, $video_val)");
    
    if ($insert) {
        $pesan_notif = "<div class='alert-success'>Berita/Pengumuman berhasil disiarkan ke seluruh Fasyankes!</div>";
    } else {
        $pesan_notif = "<div class='alert-error'>Terjadi kesalahan saat menyimpan berita.</div>";
    }
}

// Ambil Riwayat Berita
$berita_list = mysqli_query($koneksi, "SELECT b.*, u.username as penulis FROM berita_fasyankes b JOIN users u ON b.id_penulis = u.id_user ORDER BY b.created_at DESC");
?>

<div class="card-box" style="border-left: 6px solid var(--color-cyan);">
    <h2>Kelola Berita / Pengumuman</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Kirim pengumuman penting (teks, foto, & video) yang akan otomatis tampil pada dashboard setiap Fasyankes binaan.</p>
</div>

<?php echo $pesan_notif; ?>

<!-- FORM KIRIM BERITA -->
<div class="card-box">
    <h3 style="margin-bottom: 15px;">Buat Pengumuman Baru</h3>
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group-admin">
            <label>Judul Pengumuman</label>
            <input type="text" name="judul_berita" required placeholder="Contoh: Jadwal Pengambilan Blanko ICV Bulan Depan...">
        </div>
        <div class="form-group-admin">
            <label>Isi Berita Lengkap</label>
            <textarea name="isi_berita" rows="5" required placeholder="Tuliskan detail informasi di sini..."></textarea>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group-admin">
                <label>Upload Foto (Bisa lebih dari 1)</label>
                <input type="file" name="foto_berita[]" multiple accept="image/*" style="background: var(--bg-light);">
            </div>
            <div class="form-group-admin">
                <label>Upload Video (Opsional, Maks 1 Video)</label>
                <input type="file" name="video_berita" accept="video/mp4,video/webm,video/ogg" style="background: var(--bg-light);">
            </div>
        </div>
        <button type="submit" name="kirim_berita" class="btn-submit-admin" style="background-color: var(--color-cyan); margin-top: 10px; width: 100%;">Kirim & Siarkan</button>
    </form>
</div>

<!-- RIWAYAT BERITA -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan);">
    <h3 style="margin-bottom: 15px;">Riwayat Berita Terkirim</h3>
    <?php if(mysqli_num_rows($berita_list) > 0): ?>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Tanggal</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Judul Berita</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Lampiran</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Penulis</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($b = mysqli_fetch_assoc($berita_list)): 
                $jml_foto = 0;
                if (!empty($b['foto'])) {
                    $arr = json_decode($b['foto'], true);
                    if(is_array($arr)) $jml_foto = count($arr);
                }
                $has_video = !empty($b['video']);
            ?>
            <tr>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($b['created_at'])); ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($b['judul_berita']); ?></b></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;">
                    <span class="badge-aktif" style="background: var(--bg-light); color: var(--color-teal);"><?php echo $jml_foto; ?> Foto</span>
                    <?php if($has_video): ?>
                        <span class="badge-aktif" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; margin-left: 5px;">1 Video</span>
                    <?php endif; ?>
                </td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($b['penulis']); ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                    <a href="index.php?menu=berita&hapus_berita=<?php echo $b['id_berita']; ?>" class="btn-aksi btn-rej" onclick="return confirm('Hapus berita ini dari peredaran?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color: var(--text-light); text-align: center; padding: 20px 0;">Belum ada berita yang disiarkan.</p>
    <?php endif; ?>
</div>