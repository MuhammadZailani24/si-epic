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

// Ambil kategori yang sedang dipilih (jika ada)
$kategori_pilih = isset($_GET['kategori']) ? urldecode($_GET['kategori']) : '';

// Susunan Kategori Peraturan
$peraturan_list = [
    "Vaksinasi Internasional (Kemenkes)",
    "Vaksinasi Internasional (Arab Saudi)",
    "Penerbitan ICV / e-ICV",
    "Vaksinasi Internasional Kondisi Khusus",
    "Tarif Pelayanan Vaksinasi dan Penerbitan ICV",
    "Peraturan Pembiayaan",
    "Peraturan Lainnya"
];

// =========================================================================
// FITUR NAIK / TURUN (UBAH URUTAN DI DALAM KATEGORI)
// =========================================================================
if (isset($_GET['aksi_urut']) && isset($_GET['id_dok']) && isset($_GET['urutan_sekarang'])) {
    $id_dok = intval($_GET['id_dok']);
    $urutan_sekarang = intval($_GET['urutan_sekarang']);
    $aksi = $_GET['aksi_urut'];
    $kat_url = urlencode($kategori_pilih);
    
    // Tentukan urutan target
    $urutan_target = ($aksi == 'naik') ? $urutan_sekarang - 1 : $urutan_sekarang + 1;
    
    if ($urutan_target >= 0) {
        // Cari file yang menempati urutan target pada kategori INI
        $kat_sql = mysqli_real_escape_string($koneksi, $kategori_pilih);
        $cek_target = mysqli_query($koneksi, "SELECT id_dokumen FROM dokumen_publik WHERE kategori = '$kat_sql' AND urutan = '$urutan_target'");
        
        if (mysqli_num_rows($cek_target) > 0) {
            $dok_target = mysqli_fetch_assoc($cek_target);
            $id_target = $dok_target['id_dokumen'];
            // Tukar posisi target menjadi posisi saat ini
            mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_sekarang' WHERE id_dokumen = '$id_target'");
        }
        // Pindahkan file yang dipilih ke posisi target
        mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_target' WHERE id_dokumen = '$id_dok'");
    }
    
    echo "<script>window.location.href = 'index.php?menu=peraturan&kategori=$kat_url';</script>";
    exit;
}

// =========================================================================
// PROSES UPLOAD PERATURAN BARU
// =========================================================================
if (isset($_POST['upload_peraturan'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    
    $nama_file = $_FILES['file_dok']['name'];
    $tmp_file = $_FILES['file_dok']['tmp_name'];
    
    $nama_file_clean = time() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $nama_file);
    $target_file = $target_dir . $nama_file_clean;
    $id_user = $_SESSION['id_user'];

    // Ambil urutan tertinggi di kategori ini untuk meletakkan file di paling bawah
    $q_max = mysqli_query($koneksi, "SELECT MAX(urutan) as max_urut FROM dokumen_publik WHERE kategori = '$kategori'");
    $d_max = mysqli_fetch_assoc($q_max);
    $urutan_baru = intval($d_max['max_urut']) + 1;

    if (move_uploaded_file($tmp_file, $target_file)) {
        $q_insert = mysqli_query($koneksi, "INSERT INTO dokumen_publik (judul_dokumen, kategori, urutan, nama_file, diunggah_oleh) VALUES ('$judul', '$kategori', '$urutan_baru', '$nama_file_clean', '$id_user')");
        if ($q_insert) {
            $pesan_notif = "<div class='alert-success'>Dokumen berhasil diunggah ke kategori <b>$kategori</b>!</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>File terunggah, namun gagal menyimpan ke database.</div>";
        }
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal memindahkan file ke folder uploads.</div>";
    }
}

// =========================================================================
// PROSES HAPUS PERATURAN
// =========================================================================
if (isset($_GET['hapus_id'])) {
    $id_hapus = intval($_GET['hapus_id']);
    $kat_url = urlencode($kategori_pilih);
    $kat_sql = mysqli_real_escape_string($koneksi, $kategori_pilih);
    
    $q_file = mysqli_query($koneksi, "SELECT nama_file FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    if (mysqli_num_rows($q_file) > 0) {
        $data_file = mysqli_fetch_assoc($q_file);
        $file_path = $target_dir . $data_file['nama_file'];
        if (file_exists($file_path)) { unlink($file_path); }
        mysqli_query($koneksi, "DELETE FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
        
        // Susun ulang urutan di kategori ini agar tidak bolong
        $q_susun = mysqli_query($koneksi, "SELECT id_dokumen FROM dokumen_publik WHERE kategori = '$kat_sql' ORDER BY urutan ASC, created_at ASC");
        $u = 0;
        while ($d_susun = mysqli_fetch_assoc($q_susun)) {
            $id_s = $d_susun['id_dokumen'];
            mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$u' WHERE id_dokumen = '$id_s'");
            $u++;
        }
    }
    echo "<script>window.location.href = 'index.php?menu=peraturan&kategori=$kat_url';</script>";
    exit;
}
?>

<div class="card-box" style="border-left: 6px solid var(--color-lime);">
    <h2>Kelola Peraturan Perundang-undangan</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pilih kategori card di bawah untuk mengelola dan mengatur urutan dokumen regulasi.</p>
</div>

<?php echo $pesan_notif; ?>

<?php if (empty($kategori_pilih)): ?>
    <!-- TAMPILAN CARD KATEGORI DI ADMIN (SAMA SEPERTI DI USER) -->
    <div class="grid-cards">
        <?php foreach($peraturan_list as $p): 
            $q_count = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM dokumen_publik WHERE kategori = '" . mysqli_real_escape_string($koneksi, $p) . "'");
            $d_count = mysqli_fetch_assoc($q_count);
            $jumlah_file = $d_count['jml'];
        ?>
        <div class="sub-card" style="border-top-color: var(--color-lime); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; margin-bottom: 8px; color: #333;"><?php echo $p; ?></h4>
                <p style="font-size: 13px; color: var(--text-light); margin-bottom: 15px;">Kelola dokumen regulasi. (<b style="color: var(--color-teal);"><?php echo $jumlah_file; ?> File Terunggah</b>)</p>
            </div>
            <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($p); ?>" class="btn-action" style="background: var(--color-lime); color: #333; text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; display: block;">Kelola Kategori &rarr;</a>
        </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <!-- TAMPILAN KELOLA DI DALAM KATEGORI (FORM UPLOAD + RIWAYAT FILE DGN URUTAN) -->
    <a href="index.php?menu=peraturan" class="btn-action" style="background: #666; display: inline-block; margin-bottom: 20px; padding: 8px 16px; border-radius: 6px; text-decoration: none; color: white;">&larr; Kembali ke Semua Kategori</a>

    <div class="card-box" style="border-left: 6px solid var(--color-lime);">
        <h3>Upload Peraturan untuk Kategori: <span style="color: var(--color-teal);"><?php echo htmlspecialchars($kategori_pilih); ?></span></h3>
        
        <form action="index.php?menu=peraturan&kategori=<?php echo urlencode($kategori_pilih); ?>" method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
            <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($kategori_pilih); ?>">
            
            <div class="form-group-admin">
                <label>Judul Peraturan</label>
                <input type="text" name="judul" required placeholder="Contoh: PMK No. 23 Tahun 2026 tentang Vaksinasi...">
            </div>
            
            <div class="form-group-admin" style="margin-top: 10px;">
                <label>File Regulasi (Format PDF)</label>
                <input type="file" name="file_dok" required accept=".pdf">
            </div>
            
            <button type="submit" name="upload_peraturan" class="btn-submit-admin" style="background-color: var(--color-lime); color: #333; margin-top: 10px;">Upload ke Kategori Ini</button>
        </form>
    </div>

    <!-- TABEL RIWAYAT FILE DI KATEGORI INI -->
    <div class="card-box" style="border-top: 4px solid var(--color-lime);">
        <h3>Riwayat Dokumen Terunggah di Kategori Ini</h3>
        
        <?php
        // Ambil data dan urutkan berdasarkan urutan ASCENDING
        $kat_sql = mysqli_real_escape_string($koneksi, $kategori_pilih);
        $q_files = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = '$kat_sql' ORDER BY urutan ASC, created_at ASC");
        
        if (mysqli_num_rows($q_files) > 0):
            $total_data = mysqli_num_rows($q_files);
        ?>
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
                <?php $no=1; while($f = mysqli_fetch_assoc($q_files)): ?>
                <tr>
                    <!-- Menampilkan visual urutan -->
                    <td style="padding: 12px; border-bottom: 1px solid #eee; font-weight: bold; color: var(--color-lime);">
                        #<?php echo $f['urutan'] + 1; ?>
                    </td>
                    
                    <!-- Tombol Naik / Turun -->
                    <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                        <div style="display: flex; gap: 5px; justify-content: center;">
                            <?php if ($f['urutan'] > 0): ?>
                                <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($kategori_pilih); ?>&aksi_urut=naik&id_dok=<?php echo $f['id_dokumen']; ?>&urutan_sekarang=<?php echo $f['urutan']; ?>" style="background: #10b981; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px;" title="Geser ke Atas">▲</a>
                            <?php else: ?>
                                <span style="background: #e2e8f0; color: #cbd5e1; padding: 4px 8px; border-radius: 4px; font-size: 12px; cursor: not-allowed;">▲</span>
                            <?php endif; ?>

                            <?php if ($f['urutan'] < ($total_data - 1)): ?>
                                <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($kategori_pilih); ?>&aksi_urut=turun&id_dok=<?php echo $f['id_dokumen']; ?>&urutan_sekarang=<?php echo $f['urutan']; ?>" style="background: #f59e0b; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px;" title="Geser ke Bawah">▼</a>
                            <?php else: ?>
                                <span style="background: #e2e8f0; color: #cbd5e1; padding: 4px 8px; border-radius: 4px; font-size: 12px; cursor: not-allowed;">▼</span>
                            <?php endif; ?>
                        </div>
                    </td>

                    <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($f['judul_dokumen']); ?></b></td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($f['created_at'])); ?></td>
                    <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                        <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" target="_blank" class="btn-action" style="background: #555; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Lihat</a>
                        <a href="index.php?menu=peraturan&kategori=<?php echo urlencode($kategori_pilih); ?>&hapus_id=<?php echo $f['id_dokumen']; ?>" class="btn-aksi btn-rej" onclick="return confirm('Hapus dokumen peraturan ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="color: var(--text-light); text-align: center; padding: 30px 0;">Belum ada dokumen peraturan yang diunggah di kategori ini.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>