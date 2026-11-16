<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";
$id_user = $_SESSION['id_user'];

// Ambil data profil fasyankes yang sedang login
$q_profil = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten FROM fasyankes f JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten WHERE f.id_user = '$id_user'");
$data_faskes = mysqli_fetch_assoc($q_profil);
$id_fasyankes = $data_faskes['id_fasyankes'];

// Pastikan folder upload laporan tersedia
$target_dir = __DIR__ . '/../uploads/laporan/';
if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

// Proses Upload Laporan
if (isset($_POST['upload_laporan'])) {
    $tanggal_lapor = mysqli_real_escape_string($koneksi, $_POST['tanggal_lapor']);
    $status_laporan = mysqli_real_escape_string($koneksi, $_POST['status_laporan']);
    $bulan_lapor = mysqli_real_escape_string($koneksi, $_POST['bulan_lapor']);
    $tahun_lapor = mysqli_real_escape_string($koneksi, $_POST['tahun_lapor']);
    
    $nama_file = $_FILES['file_laporan']['name'];
    $tmp_file = $_FILES['file_laporan']['tmp_name'];
    
    // Format nama file: Laporan_Bulan_Tahun_NamaFaskes.pdf
    $nama_file_clean = "Laporan_" . $bulan_lapor . "_" . $tahun_lapor . "_" . time() . ".pdf";
    $target_file = $target_dir . $nama_file_clean;

    if (move_uploaded_file($tmp_file, $target_file)) {
        $q_insert = "INSERT INTO laporan_bulanan (id_fasyankes, tanggal_lapor, bulan_lapor, tahun_lapor, status_laporan, file_laporan) 
                     VALUES ('$id_fasyankes', '$tanggal_lapor', '$bulan_lapor', '$tahun_lapor', '$status_laporan', '$nama_file_clean')";
        
        if (mysqli_query($koneksi, $q_insert)) {
            // Catat ke log aktivitas
            mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan) VALUES ('$id_fasyankes', 'Upload Laporan', 'Mengunggah laporan bulanan periode $bulan_lapor $tahun_lapor ($status_laporan)')");
            
            $pesan_notif = "<div class='alert-success'>Laporan Bulanan berhasil dikirim dan tersimpan di sistem.</div>";
        } else {
            $pesan_notif = "<div class='alert-error'>Gagal menyimpan data ke database.</div>";
        }
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal memindahkan file. Pastikan format file benar (PDF).</div>";
    }
}

// Ambil riwayat laporan milik fasyankes ini
$q_riwayat = mysqli_query($koneksi, "SELECT * FROM laporan_bulanan WHERE id_fasyankes = '$id_fasyankes' ORDER BY created_at DESC");

// Variabel Auto-fill Waktu
$bulan_sekarang = date('m');
$tahun_sekarang = date('Y');
$bulan_array = [
    '01'=>'Januari', '02'=>'Februari', '03'=>'Maret', '04'=>'April', '05'=>'Mei', '06'=>'Juni',
    '07'=>'Juli', '08'=>'Agustus', '09'=>'September', '10'=>'Oktober', '11'=>'November', '12'=>'Desember'
];
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Laporan Bulanan Fasyankes</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Kirimkan laporan rutin bulanan pelayanan vaksinasi Anda di sini.</p>
</div>

<?php echo $pesan_notif; ?>

<!-- FORM INPUT LAPORAN (Sesuai G-Form) -->
<div class="card-box">
    <h3 style="margin-bottom: 20px;">Form Pelaporan</h3>
    <form action="" method="POST" enctype="multipart/form-data">
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group-admin">
                <label>Tanggal Pelaporan <span style="color:red">*</span></label>
                <input type="date" name="tanggal_lapor" value="<?php echo date('Y-m-d'); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
                <small style="color: var(--text-light);">Sesuai dengan tanggal menginput form</small>
            </div>
            
            <div class="form-group-admin">
                <label>Status Laporan <span style="color:red">*</span></label>
                <select name="status_laporan" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
                    <option value="Laporan Pertama">Laporan Pertama</option>
                    <option value="Revisi">Revisi (Perbaikan)</option>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group-admin">
                <label>Laporan Bulan Apa? <span style="color:red">*</span></label>
                <select name="bulan_lapor" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
                    <?php foreach($bulan_array as $num => $name): ?>
                        <option value="<?php echo $name; ?>" <?php echo ($bulan_sekarang == $num) ? 'selected' : ''; ?>><?php echo $name; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group-admin">
                <label>Tahun Pelaporan <span style="color:red">*</span></label>
                <select name="tahun_lapor" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
                    <option value="<?php echo $tahun_sekarang; ?>" selected><?php echo $tahun_sekarang; ?></option>
                    <option value="<?php echo $tahun_sekarang - 1; ?>"><?php echo $tahun_sekarang - 1; ?></option>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <div class="form-group-admin">
                <label>Nama Fasyankes <span style="color:red">*</span></label>
                <input type="text" value="<?php echo htmlspecialchars($data_faskes['nama_fasyankes']); ?>" readonly style="width: 100%; padding: 10px; background: #f0f0f0; border: 1px solid #ccc; border-radius: 6px;">
            </div>
            
            <div class="form-group-admin">
                <label>Lokasi Fasyankes (Kabupaten/Kota) <span style="color:red">*</span></label>
                <input type="text" value="<?php echo htmlspecialchars($data_faskes['nama_kabupaten']); ?>" readonly style="width: 100%; padding: 10px; background: #f0f0f0; border: 1px solid #ccc; border-radius: 6px;">
            </div>
        </div>

        <div class="form-group-admin" style="margin-bottom: 20px; border: 1px dashed #ccc; padding: 15px; border-radius: 8px; background: #f9f9f9;">
            <label>File Laporan Bulanan (Format PDF) <span style="color:red">*</span></label>
            <input type="file" name="file_laporan" accept=".pdf" required style="display: block; margin-top: 10px;">
            <small style="color: var(--text-light); display: block; margin-top: 5px;">Upload 1 file yang didukung. Maks 10 MB.</small>
        </div>

        <button type="submit" name="upload_laporan" class="btn-submit-admin" style="background-color: var(--color-teal); width: 100%; font-size: 16px;">Kirim Laporan</button>
    </form>
</div>

<!-- RIWAYAT LAPORAN FASYANKES -->
<div class="card-box" style="border-top: 4px solid var(--color-teal);">
    <h3 style="margin-bottom: 15px;">Riwayat Laporan Terkirim</h3>
    
    <?php if(mysqli_num_rows($q_riwayat) > 0): ?>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Tgl Lapor</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Periode Laporan</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: left;">Status</th>
                <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center;">Berkas PDF</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r = mysqli_fetch_assoc($q_riwayat)): ?>
            <tr>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y', strtotime($r['tanggal_lapor'])); ?></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo $r['bulan_lapor'] . ' ' . $r['tahun_lapor']; ?></b></td>
                <td style="padding: 12px; border-bottom: 1px solid #eee;">
                    <?php if($r['status_laporan'] == 'Laporan Pertama'): ?>
                        <span class="badge-aktif" style="background: var(--color-teal); color: white;">Pertama</span>
                    <?php else: ?>
                        <span class="badge-pending" style="background: var(--color-orange); color: white;">Revisi</span>
                    <?php endif; ?>
                </td>
                <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                    <a href="../uploads/laporan/<?php echo htmlspecialchars($r['file_laporan']); ?>" target="_blank" class="btn-action" style="background: #555; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Lihat</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align: center; color: var(--text-light); padding: 20px;">Anda belum pernah mengirim laporan bulanan.</p>
    <?php endif; ?>
</div>