<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";

// Auto-Patch Database: Tambah kolom 'urutan' jika belum ada
$cek_kolom = mysqli_query($koneksi, "SHOW COLUMNS FROM dokumen_publik LIKE 'urutan'");
if(mysqli_num_rows($cek_kolom) == 0) {
    mysqli_query($koneksi, "ALTER TABLE dokumen_publik ADD urutan INT DEFAULT 0 AFTER kategori");
    $q_fix = mysqli_query($koneksi, "SELECT id_dokumen FROM dokumen_publik WHERE kategori = 'Juknis' ORDER BY created_at ASC");
    $u = 1;
    while($f = mysqli_fetch_assoc($q_fix)) {
        mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = $u WHERE id_dokumen = ".$f['id_dokumen']);
        $u++;
    }
}

$target_dir = __DIR__ . '/../uploads/';
if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

// Proses Upload Juknis Baru
if (isset($_POST['upload_juknis'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $nama_file = $_FILES['file_dok']['name'];
    $tmp_file = $_FILES['file_dok']['tmp_name'];
    
    $nama_file_clean = time() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $nama_file);
    $target_file = $target_dir . $nama_file_clean;
    $id_user = $_SESSION['id_user'];

    // Cari urutan terbesar
    $q_max = mysqli_query($koneksi, "SELECT MAX(urutan) as max_urutan FROM dokumen_publik WHERE kategori = 'Juknis'");
    $d_max = mysqli_fetch_assoc($q_max);
    $urutan_baru = intval($d_max['max_urutan']) + 1;

    if (move_uploaded_file($tmp_file, $target_file)) {
        $q_insert = mysqli_query($koneksi, "INSERT INTO dokumen_publik (judul_dokumen, kategori, urutan, nama_file, diunggah_oleh) VALUES ('$judul', 'Juknis', '$urutan_baru', '$nama_file_clean', '$id_user')");
        if ($q_insert) {
            $pesan_notif = "<div class='alert-success'>✓ Dokumen Juknis berhasil diunggah!</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>Gagal menyimpan data ke database.</div>";
        }
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal mengunggah file.</div>";
    }
}

// Proses Hapus Juknis
if (isset($_GET['hapus_id'])) {
    $id_hapus = intval($_GET['hapus_id']);
    $q_file = mysqli_query($koneksi, "SELECT nama_file FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    if (mysqli_num_rows($q_file) > 0) {
        $data_file = mysqli_fetch_assoc($q_file);
        $file_path = $target_dir . $data_file['nama_file'];
        if (file_exists($file_path)) { unlink($file_path); }
        mysqli_query($koneksi, "DELETE FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    }
    echo "<script>window.location.href = 'index.php?menu=juknis';</script>";
    exit;
}

// Proses Pindah Urutan (Naik / Turun)
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_dok = intval($_GET['id']);
    $aksi = $_GET['aksi'];
    
    $q_curr = mysqli_query($koneksi, "SELECT urutan FROM dokumen_publik WHERE id_dokumen = '$id_dok'");
    if(mysqli_num_rows($q_curr) > 0){
        $curr = mysqli_fetch_assoc($q_curr);
        $urutan_sekarang = $curr['urutan'];
        
        if ($aksi == 'naik') {
            $q_prev = mysqli_query($koneksi, "SELECT id_dokumen, urutan FROM dokumen_publik WHERE kategori = 'Juknis' AND urutan < '$urutan_sekarang' ORDER BY urutan DESC LIMIT 1");
            if (mysqli_num_rows($q_prev) > 0) {
                $prev = mysqli_fetch_assoc($q_prev);
                mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '".$prev['urutan']."' WHERE id_dokumen = '$id_dok'");
                mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_sekarang' WHERE id_dokumen = '".$prev['id_dokumen']."'");
            }
        } elseif ($aksi == 'turun') {
            $q_next = mysqli_query($koneksi, "SELECT id_dokumen, urutan FROM dokumen_publik WHERE kategori = 'Juknis' AND urutan > '$urutan_sekarang' ORDER BY urutan ASC LIMIT 1");
            if (mysqli_num_rows($q_next) > 0) {
                $next = mysqli_fetch_assoc($q_next);
                mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '".$next['urutan']."' WHERE id_dokumen = '$id_dok'");
                mysqli_query($koneksi, "UPDATE dokumen_publik SET urutan = '$urutan_sekarang' WHERE id_dokumen = '".$next['id_dokumen']."'");
            }
        }
    }
    echo "<script>window.location.href = 'index.php?menu=juknis';</script>";
    exit;
}
?>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2 style="color: var(--text-main);">Kelola Petunjuk Teknis (Juknis)</h2>
    <p style="color: var(--text-muted); margin-top: 5px;">Unggah dokumen Juknis terbaru dan atur urutan tampilannya untuk dipublikasikan ke seluruh Fasyankes.</p>
</div>

<?php echo $pesan_notif; ?>

<!-- FORM UPLOAD -->
<div class="card-box" style="border-top: 4px solid var(--primary);">
    <h3 style="margin-bottom: 20px; color: var(--text-main);">Upload Dokumen Juknis Baru</h3>
    <form action="index.php?menu=juknis" method="POST" enctype="multipart/form-data">
        <div class="form-group-admin">
            <label>Judul Dokumen Juknis</label>
            <input type="text" name="judul" required placeholder="Contoh: Petunjuk Teknis Laporan Bulanan 2026">
        </div>
        <div class="form-group-admin">
            <label>File Dokumen (PDF / DOCX)</label>
            <input type="file" name="file_dok" required accept=".pdf,.doc,.docx">
        </div>
        <button type="submit" name="upload_juknis" class="btn-submit-admin" style="width: 100%;">Upload Dokumen</button>
    </form>
</div>

<!-- TABEL DAFTAR JUKNIS -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan);">
    <h3 style="margin-bottom: 20px; color: var(--text-main);">Daftar Petunjuk Teknis</h3>
    
    <?php
    $q_files = mysqli_query($koneksi, "
        SELECT d.*, u.username as pengunggah 
        FROM dokumen_publik d 
        LEFT JOIN users u ON d.diunggah_oleh = u.id_user 
        WHERE d.kategori = 'Juknis' 
        ORDER BY d.urutan ASC, d.id_dokumen ASC
    ");
    $total_data = mysqli_num_rows($q_files);
    
    if ($total_data > 0):
    ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th>Informasi Dokumen</th>
                    <th>Diunggah Oleh</th>
                    <th style="text-align: center;">Posisi</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; while($f = mysqli_fetch_assoc($q_files)): ?>
                <tr>
                    <td><?php echo $no; ?></td>
                    <td>
                        <div style="font-weight: 800; color: var(--text-main); font-size: 15px; margin-bottom: 4px;"><?php echo htmlspecialchars($f['judul_dokumen']); ?></div>
                        <div style="font-size: 12px; color: var(--text-muted); font-weight: 600;">Diunggah: <?php echo date('d M Y, H:i', strtotime($f['created_at'])); ?></div>
                    </td>
                    <td>
                        <div style="font-weight: 700; color: var(--primary-text); background: var(--primary-soft); display: inline-block; padding: 4px 10px; border-radius: 8px; font-size: 12px;">
                            👤 <?php echo htmlspecialchars($f['pengunggah'] ?? 'Admin'); ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: flex; gap: 5px; justify-content: center;">
                            <?php if($no > 1): ?>
                                <a href="index.php?menu=juknis&aksi=naik&id=<?php echo $f['id_dokumen']; ?>" class="btn-aksi" style="padding: 6px 10px; font-size: 14px; background: var(--surface-2); color: var(--text-main); border: 1px solid var(--border-strong);" title="Naikkan Posisi">▲</a>
                            <?php else: ?>
                                <span style="padding: 6px 10px; opacity: 0.3; font-size: 14px; border: 1px solid transparent;">▲</span>
                            <?php endif; ?>
                            
                            <?php if($no < $total_data): ?>
                                <a href="index.php?menu=juknis&aksi=turun&id=<?php echo $f['id_dokumen']; ?>" class="btn-aksi" style="padding: 6px 10px; font-size: 14px; background: var(--surface-2); color: var(--text-main); border: 1px solid var(--border-strong);" title="Turunkan Posisi">▼</a>
                            <?php else: ?>
                                <span style="padding: 6px 10px; opacity: 0.3; font-size: 14px; border: 1px solid transparent;">▼</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" target="_blank" class="btn-aksi btn-acc" style="padding: 8px 14px; font-size: 12px;">Lihat</a>
                            <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" download class="btn-aksi" style="padding: 8px 14px; font-size: 12px; background: var(--color-orange);">Unduh</a>
                            <a href="index.php?menu=juknis&hapus_id=<?php echo $f['id_dokumen']; ?>" class="btn-aksi btn-rej" style="padding: 8px 14px; font-size: 12px;" onclick="return confirm('Hapus dokumen juknis ini secara permanen?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php $no++; endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px 20px; background: var(--surface-2); border-radius: 12px; border: 2px dashed var(--border-strong);">
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Belum ada dokumen juknis yang diunggah.</p>
        </div>
    <?php endif; ?>
</div>