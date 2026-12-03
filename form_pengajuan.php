<?php 
include 'config/koneksi.php';

$wa_config_path = __DIR__ . '/config/wa_fonnte.php';
if (file_exists($wa_config_path)) {
    include_once $wa_config_path;
}

$pesan_sukses = false;
$kode_tracking = "";

// PROSES PENYIMPANAN PENGAJUAN IZIN
if (isset($_POST['kirim_pengajuan'])) {
    // Generate Kode Tracking Unik
    $kode_tracking = "IZIN-" . date('Ymd') . "-" . strtoupper(substr(uniqid(), -4));
    
    // Ambil Data Teks
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $nama_pemohon = mysqli_real_escape_string($koneksi, $_POST['nama_pemohon']); // Tambahan wajib untuk Admin
    $nama_faskes = mysqli_real_escape_string($koneksi, $_POST['nama_faskes']);
    $tanggal_surat = mysqli_real_escape_string($koneksi, $_POST['tanggal_surat']);
    $nomor_surat = mysqli_real_escape_string($koneksi, $_POST['nomor_surat']);
    $alamat_faskes = mysqli_real_escape_string($koneksi, $_POST['alamat_faskes']);
    
    // Siapkan folder upload
    $target_dir = __DIR__ . '/uploads/';
    if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

    // Proses Upload Surat Permohonan
    $file_surat = "";
    if (isset($_FILES['surat_permohonan']['name']) && $_FILES['surat_permohonan']['name'] != '') {
        $file_surat = time() . '_surat_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES['surat_permohonan']['name']);
        move_uploaded_file($_FILES['surat_permohonan']['tmp_name'], $target_dir . $file_surat);
    }

    // Proses Upload Lampiran Tambahan
    $file_lampiran = "";
    if (isset($_FILES['lampiran_tambahan']['name']) && $_FILES['lampiran_tambahan']['name'] != '') {
        $file_lampiran = time() . '_lampiran_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES['lampiran_tambahan']['name']);
        move_uploaded_file($_FILES['lampiran_tambahan']['tmp_name'], $target_dir . $file_lampiran);
    }

    // Simpan ke Database
    $query_insert = "INSERT INTO pengajuan_izin_baru 
        (kode_tracking, nama_pemohon, nama_instansi, kontak, tanggal_surat, nomor_surat, alamat_faskes, file_persyaratan, lampiran_tambahan, status_pengajuan) 
        VALUES 
        ('$kode_tracking', '$nama_pemohon', '$nama_faskes', '$email', '$tanggal_surat', '$nomor_surat', '$alamat_faskes', '$file_surat', '$file_lampiran', 'diproses')";
    
    if (mysqli_query($koneksi, $query_insert)) {
        $pesan_sukses = true;

        // Kirim notifikasi WA ke Grup Petugas (Fonnte)
        $jam_wita     = date('d M Y, H:i') . ' WITA';
        $wa_faskes    = trim($_POST['nama_faskes'] ?? '-');
        $wa_pemohon   = trim($_POST['nama_pemohon'] ?? '-');
        $wa_email     = trim($_POST['email'] ?? '-');
        $wa_no_surat  = trim($_POST['nomor_surat'] ?? '-');
        $wa_tgl_surat = trim($_POST['tanggal_surat'] ?? '-');
        $wa_alamat    = trim($_POST['alamat_faskes'] ?? '-');

        $pesan_wa = "*[PENGAJUAN IZIN BARU FASYANKES]*\n\n"
                  . "Kode Tracking : *{$kode_tracking}*\n"
                  . "Nama Fasyankes : *{$wa_faskes}*\n"
                  . "Penanggung Jawab : {$wa_pemohon}\n"
                  . "Email Kontak : {$wa_email}\n"
                  . "Nomor Surat : {$wa_no_surat}\n"
                  . "Tanggal Surat : {$wa_tgl_surat}\n"
                  . "Alamat : {$wa_alamat}\n"
                  . "Waktu Pengajuan : {$jam_wita}\n\n"
                  . "Mohon petugas segera meninjau berkas permohonan melalui Dashboard Admin.";

        if (function_exists('kirimNotifWAGrup')) {
            kirimNotifWAGrup($pesan_wa);
        }
    }
}

include 'includes/header_landing.php'; 
?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px;">
    <a href="index.php" class="btn-kembali" style="display: inline-block; margin-bottom: 20px; color: var(--color-teal); text-decoration: none; font-weight: bold;">&larr; Kembali ke Beranda Utama</a>
    
    <div class="form-container-page" style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; border-top: 6px solid var(--color-teal);">
        
        <?php if ($pesan_sukses): ?>
            <!-- TAMPILAN JIKA PENGAJUAN BERHASIL (MUNCUL KODE TRACKING) -->
            <div style="text-align: center; padding: 30px 10px;">
                <div style="font-size: 50px; color: #2e7d32; margin-bottom: 10px;">✅</div>
                <h2 style="color: #2e7d32; margin-bottom: 15px;">Pengajuan Izin Berhasil Terkirim!</h2>
                <p style="color: #555; margin-bottom: 25px; line-height: 1.6;">Berkas permohonan Anda sedang dalam antrean untuk ditinjau oleh Admin BKK Kelas 1 Banjarmasin.</p>
                
                <div style="background: #e8f5e9; border: 2px dashed #2e7d32; padding: 20px; border-radius: 8px; display: inline-block;">
                    <p style="margin: 0 0 10px 0; color: #333; font-weight: bold;">KODE PELACAKAN (RESI) ANDA:</p>
                    <h1 style="margin: 0; color: #2e7d32; letter-spacing: 2px;"><?php echo $kode_tracking; ?></h1>
                </div>
                
                <p style="color: #d32f2f; margin-top: 25px; font-weight: bold; font-size: 14px;">
                    ⚠️ HARAP CATAT & SIMPAN KODE DI ATAS!<br>
                    <span style="font-weight: normal; color: #666;">Kode ini digunakan untuk melacak status persetujuan izin Anda di halaman Beranda.</span>
                </p>
                
                <a href="index.php" style="display: inline-block; margin-top: 20px; background: var(--color-teal); color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: bold;">Selesai & Kembali</a>
            </div>

        <?php else: ?>
            <!-- FORM INPUT PENGAJUAN IZIN -->
            <div class="form-header-page" style="margin-bottom: 30px; text-align: center;">
                <h1 style="color: #333; margin-bottom: 10px;">Formulir Pengajuan Izin Baru Fasyankes</h1>
                <p style="color: var(--text-light); line-height: 1.5;">Silakan lengkapi data dan dokumen persyaratan di bawah ini untuk mengajukan perizinan operasional baru di bawah pembinaan BKK Kelas 1 Banjarmasin.</p>
            </div>

            <form action="" method="POST" enctype="multipart/form-data">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <!-- Email -->
                    <div class="page-form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Email Instansi / Pemohon <span style="color:red;">*</span></label>
                        <input type="email" name="email" placeholder="contoh: faskes@email.com" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                    </div>

                    <!-- Nama Pemohon (Ditambahkan untuk kebutuhan Admin) -->
                    <div class="page-form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Nama Penanggung Jawab <span style="color:red;">*</span></label>
                        <input type="text" name="nama_pemohon" placeholder="Nama lengkap pemohon" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                    </div>
                </div>

                <!-- Nama Faskes -->
                <div class="page-form-group" style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Nama Fasyankes / Klinik <span style="color:red;">*</span></label>
                    <input type="text" name="nama_faskes" placeholder="Contoh: Klinik Pratama Sehat Mandiri" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <!-- Tanggal Surat -->
                    <div class="page-form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Tanggal Surat Permohonan <span style="color:red;">*</span></label>
                        <input type="date" name="tanggal_surat" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                    </div>

                    <!-- Nomor Surat -->
                    <div class="page-form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Nomor Surat <span style="color:red;">*</span></label>
                        <input type="text" name="nomor_surat" placeholder="Masukkan nomor surat" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                    </div>
                </div>

                <!-- Alamat Faskes -->
                <div class="page-form-group" style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Alamat Lengkap Faskes <span style="color:red;">*</span></label>
                    <textarea name="alamat_faskes" rows="3" placeholder="Memuat Jalan, Desa, Kecamatan, dan Kabupaten/Kota" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;"></textarea>
                </div>

                <!-- Surat Permohonan -->
                <div class="page-form-group" style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Surat Permohonan <span style="color:red;">*</span></label>
                    <div class="file-upload-box" style="background: #f8f9fa; border: 1px dashed #ccc; padding: 15px; border-radius: 6px;">
                        <small style="display:block; color:#666; margin-bottom:5px;"><b>Format: PDF (Maks 10 MB)</b></small>
                        <input type="file" name="surat_permohonan" accept=".pdf" required>
                    </div>
                </div>

                <!-- Lampiran Tambahan -->
                <div class="page-form-group" style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #444;">Lampiran Tambahan / Profil Klinik <span style="color:red;">*</span></label>
                    <div class="file-upload-box" style="background: #f8f9fa; border: 1px dashed #ccc; padding: 15px; border-radius: 6px;">
                        <small style="display:block; color:#666; margin-bottom:5px;">Upload dokumen pendukung atau kelengkapan berkas lainnya. <b>Format: PDF / ZIP (Maks 10 MB)</b></small>
                        <input type="file" name="lampiran_tambahan" accept=".pdf,.zip,.rar" required>
                    </div>
                </div>

                <button type="submit" name="kirim_pengajuan" class="btn-kirim-form" style="width: 100%; background: var(--color-teal); color: white; padding: 14px; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer;">Kirim Pengajuan Izin</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer_landing.php'; ?>