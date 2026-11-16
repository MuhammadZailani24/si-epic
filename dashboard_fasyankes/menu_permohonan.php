<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$id_user = $_SESSION['id_user'];

$q_profil = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten, u.status_akun, u.alasan_blokir FROM fasyankes f JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten JOIN users u ON f.id_user = u.id_user WHERE f.id_user = '$id_user'");
$faskes = mysqli_fetch_assoc($q_profil);
$id_faskes = $faskes['id_fasyankes'];
$status_akun_faskes = $faskes['status_akun'];
$alasan_blokir_faskes = $faskes['alasan_blokir'];

// Cek apakah masa berlaku izin fasyankes sudah habis
$tgl_izin_faskes = $faskes['masa_berlaku_izin'] ?? '';
$izin_habis_faskes = (!empty($tgl_izin_faskes) && $tgl_izin_faskes !== '0000-00-00' && $tgl_izin_faskes < date('Y-m-d'));

$target_dir = __DIR__ . '/../uploads/permohonan/';
if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

// =========================================================================
// CEK STATUS KUNCI FITUR STOK DARI ADMIN
// =========================================================================
$status_stok = 'buka'; // Default
$cek_set = mysqli_query($koneksi, "SELECT status FROM pengaturan_sistem WHERE nama_pengaturan = 'kunci_stok_icv'");
if ($cek_set && mysqli_num_rows($cek_set) > 0) {
    $d_set = mysqli_fetch_assoc($cek_set);
    $status_stok = $d_set['status'];
}

// =================================================================================
// PROSES PENGAJUAN PERPANJANGAN
// =================================================================================
if (isset($_POST['submit_perpanjangan'])) {
    $tgl_surat = $_POST['tanggal_surat'];
    $no_surat = mysqli_real_escape_string($koneksi, $_POST['nomor_surat']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat_faskes']);
    $file_s = time() . "_S_" . $_FILES['surat_permohonan']['name'];
    $file_l = time() . "_L_" . $_FILES['lampiran_tambahan']['name'];
    move_uploaded_file($_FILES['surat_permohonan']['tmp_name'], $target_dir . $file_s);
    move_uploaded_file($_FILES['lampiran_tambahan']['tmp_name'], $target_dir . $file_l);
    mysqli_query($koneksi, "INSERT INTO permohonan_perpanjangan (id_fasyankes, tanggal_surat, nomor_surat, alamat_faskes, file_surat, file_lampiran) VALUES ('$id_faskes', '$tgl_surat', '$no_surat', '$alamat', '$file_s', '$file_l')");
    $pesan_notif = "<div class='alert-success'>Permohonan Perpanjangan berhasil diajukan!</div>";
}

// =================================================================================
// PROSES UPDATE STOK
// =================================================================================
if (isset($_POST['submit_stok'])) {
    if ($status_stok == 'kunci') {
        $pesan_notif = "<div class='alert-error'>Gagal! Fitur update stok saat ini sedang dikunci oleh Admin.</div>";
    } else {
        $tgl_input = $_POST['tanggal_input'];
        $jumlah_stok = intval($_POST['jumlah_stok']);
        mysqli_query($koneksi, "INSERT INTO stok_icv_harian (id_fasyankes, tanggal_input, jumlah_stok) VALUES ('$id_faskes', '$tgl_input', '$jumlah_stok')");
        
        $keterangan = "Melakukan update fisik stok ICV sebanyak " . number_format($jumlah_stok) . " buku.";
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan) VALUES ('$id_faskes', 'stok_icv', '$keterangan')");
        
        $pesan_notif = "<div class='alert-success'>Data Stok ICV harian berhasil diperbarui!</div>";
    }
}

// =================================================================================
// PROSES UPDATE KELENGKAPAN DATA
// =================================================================================
if (isset($_POST['submit_update_data'])) {
    $email_klinik = mysqli_real_escape_string($koneksi, $_POST['email_klinik']);
    $nama_pimpinan = mysqli_real_escape_string($koneksi, $_POST['nama_pimpinan']);
    $no_hp_pimpinan = mysqli_real_escape_string($koneksi, $_POST['no_hp_pimpinan']);
    $masa_berlaku_izin_oss = !empty($_POST['masa_berlaku_izin_oss']) ? "'".$_POST['masa_berlaku_izin_oss']."'" : "NULL";
    
    $nama_dok_1 = mysqli_real_escape_string($koneksi, $_POST['nama_dok_1']);
    $sip_dok_1 = !empty($_POST['sip_dok_1']) ? "'".$_POST['sip_dok_1']."'" : "NULL";
    $vacc_dok_1 = !empty($_POST['vacc_dok_1']) ? "'".$_POST['vacc_dok_1']."'" : "NULL";
    
    $nama_dok_2 = mysqli_real_escape_string($koneksi, $_POST['nama_dok_2']);
    $sip_dok_2 = !empty($_POST['sip_dok_2']) ? "'".$_POST['sip_dok_2']."'" : "NULL";
    $vacc_dok_2 = !empty($_POST['vacc_dok_2']) ? "'".$_POST['vacc_dok_2']."'" : "NULL";
    
    $nama_dok_3 = mysqli_real_escape_string($koneksi, $_POST['nama_dok_3']);
    $sip_dok_3 = !empty($_POST['sip_dok_3']) ? "'".$_POST['sip_dok_3']."'" : "NULL";
    $vacc_dok_3 = !empty($_POST['vacc_dok_3']) ? "'".$_POST['vacc_dok_3']."'" : "NULL";
    
    $nama_admin = mysqli_real_escape_string($koneksi, $_POST['nama_admin']);
    $no_hp_admin = mysqli_real_escape_string($koneksi, $_POST['no_hp_admin']);
    $grup_perwakilan = mysqli_real_escape_string($koneksi, $_POST['grup_perwakilan']);
    $no_hp_perwakilan = mysqli_real_escape_string($koneksi, $_POST['no_hp_perwakilan']);
    
    $pihak_ketiga_limbah = mysqli_real_escape_string($koneksi, $_POST['pihak_ketiga_limbah']);
    $masa_berlaku_limbah = !empty($_POST['masa_berlaku_limbah']) ? "'".$_POST['masa_berlaku_limbah']."'" : "NULL";
    $tgl_surat_permohonan_bkk = !empty($_POST['tgl_surat_permohonan_bkk']) ? "'".$_POST['tgl_surat_permohonan_bkk']."'" : "NULL";
    $tgl_verifikasi_bkk = !empty($_POST['tgl_verifikasi_bkk']) ? "'".$_POST['tgl_verifikasi_bkk']."'" : "NULL";
    
    $ada_penolakan = mysqli_real_escape_string($koneksi, $_POST['ada_penolakan']);
    $tgl_surat_penolakan = !empty($_POST['tgl_surat_penolakan']) ? "'".$_POST['tgl_surat_penolakan']."'" : "NULL";
    
    $tgl_ttd_mou = !empty($_POST['tgl_ttd_mou']) ? "'".$_POST['tgl_ttd_mou']."'" : "NULL";
    $tgl_berlaku_izin_bkk = !empty($_POST['tgl_berlaku_izin_bkk']) ? "'".$_POST['tgl_berlaku_izin_bkk']."'" : "NULL";
    $masa_berlaku_kerjasama_apotik = !empty($_POST['masa_berlaku_kerjasama_apotik']) ? "'".$_POST['masa_berlaku_kerjasama_apotik']."'" : "NULL";
    
    // File Izin BKK
    $file_izin = "";
    if (isset($_FILES['file_izin_bkk']) && $_FILES['file_izin_bkk']['error'] == 0) {
        $file_izin = time() . "_IZINBKK_" . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES['file_izin_bkk']['name']);
        move_uploaded_file($_FILES['file_izin_bkk']['tmp_name'], $target_dir . $file_izin);
    }

    $q_insert = "INSERT INTO update_data_fasyankes (
        id_fasyankes, email_klinik, nama_pimpinan, no_hp_pimpinan, masa_berlaku_izin_oss, 
        nama_dok_1, sip_dok_1, vacc_dok_1, nama_dok_2, sip_dok_2, vacc_dok_2, 
        nama_dok_3, sip_dok_3, vacc_dok_3, nama_admin, no_hp_admin, 
        grup_perwakilan, no_hp_perwakilan, pihak_ketiga_limbah, masa_berlaku_limbah, 
        tgl_surat_permohonan_bkk, tgl_verifikasi_bkk, ada_penolakan, tgl_surat_penolakan, 
        tgl_ttd_mou, tgl_berlaku_izin_bkk, masa_berlaku_kerjasama_apotik, file_izin_bkk
    ) VALUES (
        '$id_faskes', '$email_klinik', '$nama_pimpinan', '$no_hp_pimpinan', $masa_berlaku_izin_oss,
        '$nama_dok_1', $sip_dok_1, $vacc_dok_1, '$nama_dok_2', $sip_dok_2, $vacc_dok_2,
        '$nama_dok_3', $sip_dok_3, $vacc_dok_3, '$nama_admin', '$no_hp_admin',
        '$grup_perwakilan', '$no_hp_perwakilan', '$pihak_ketiga_limbah', $masa_berlaku_limbah,
        $tgl_surat_permohonan_bkk, $tgl_verifikasi_bkk, '$ada_penolakan', $tgl_surat_penolakan,
        $tgl_ttd_mou, $tgl_berlaku_izin_bkk, $masa_berlaku_kerjasama_apotik, '$file_izin'
    )";

    if(mysqli_query($koneksi, $q_insert)) {
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_fasyankes, jenis_aktivitas, keterangan) VALUES ('$id_faskes', 'Update Profil', 'Melakukan pembaruan data kelengkapan fasilitas kesehatan.')");
        $pesan_notif = "<div class='alert-success'>Data kelengkapan berhasil diperbarui dan telah dikirim ke Admin!</div>";
    } else {
        $pesan_notif = "<div class='alert-error'>Terjadi kesalahan: " . mysqli_error($koneksi) . "</div>";
    }
}
?>

<!-- JIKA AKUN DIBEKUKAN ATAU MASA BERLAKU IZIN HABIS, TAMPILKAN PERINGATAN DI SINI (PALING ATAS) -->
<?php if($status_akun_faskes === 'dibekukan' || $izin_habis_faskes): ?>
<div style="background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444; padding: 20px; border-radius: 12px; margin-bottom: 25px;">
    <h3 style="color: #b91c1c; margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
        ⚠️ <?php echo $izin_habis_faskes ? 'Masa Berlaku Izin Fasyankes Anda Telah Habis!' : 'Akun Anda Sedang Dinonaktifkan Sementara!'; ?>
    </h3>
    <p style="color: #b91c1c; margin: 0 0 10px 0; font-size: 15px;">
        <strong>Alasan Pembatasan Akses:</strong><br>
        <span style="font-style: italic; font-size: 16px; font-weight: bold;">
            "<?php 
                if ($status_akun_faskes === 'dibekukan' && !empty($alasan_blokir_faskes)) {
                    echo htmlspecialchars($alasan_blokir_faskes);
                } elseif ($izin_habis_faskes) {
                    echo 'Masa berlaku izin fasyankes telah berakhir pada ' . date('d M Y', strtotime($tgl_izin_faskes)) . '. Harap segera mengajukan perpanjangan izin.';
                } else {
                    echo 'Memerlukan kelengkapan data atau perpanjangan izin.';
                }
            ?>"
        </span>
    </p>
    <p style="color: #b91c1c; margin: 0; font-size: 13.5px;">Akses Anda ke sistem saat ini dibatasi hanya pada menu Permohonan & Update. Harap segera mengajukan perpanjangan atau melengkapi dokumen di bawah ini, atau hubungi Admin BKK Kelas I Banjarmasin.</p>
</div>
<?php endif; ?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Permohonan & Update Data Fasyankes</h2>
    <p>Kelola perpanjangan izin, update stok ICV harian, dan pembaharuan profil lengkap fasyankes Anda.</p>
</div>

<?php echo $pesan_notif; ?>

<?php if (empty($kategori)): ?>
    <div class="grid-cards">
        <div class="sub-card" style="border-top-color: var(--color-orange); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Permohonan Perpanjangan Izin</h4>
                <p>Ajukan perpanjangan masa berlaku izin fasyankes Anda yang hampir kadaluarsa.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=perpanjangan" class="btn-action" style="background: var(--color-orange); text-align: center; margin-top: 15px;">Ajukan Perpanjangan</a>
        </div>

        <div class="sub-card" style="border-top-color: #3b82f6; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Formulir Permintaan ICV / e-ICV</h4>
                <p style="font-size: 13px; color: #475569; margin-top: 5px;">Akses layanan Formulir Permintaan Blanko ICV. (Terintegrasi dengan aplikasi MONIKA BKK Banjarmasin).</p>
            </div>
            <!-- Link menuju aplikasi eksternal MONIKA, target="_blank" agar terbuka di tab baru -->
            <a href="http://monika.balaikarkesbanjarmasin.com" target="_blank" class="btn-action" style="background: #3b82f6; text-align: center; margin-top: 15px;">Buka Formulir ICV &rarr;</a>
        </div>

        <!-- MENU UPDATE STOK (MENYESUAIKAN STATUS LOCK DARI ADMIN) -->
        <?php if ($status_stok == 'kunci'): ?>
            <div class="sub-card" style="border-top-color: #94a3b8; display: flex; flex-direction: column; justify-content: space-between; opacity: 0.75; background: #f8fafc;">
                <div>
                    <h4 style="color: #475569;">Update Stok ICV Harian</h4>
                    <p style="font-size: 13px; color: #ef4444; margin-top: 5px; font-weight: bold;"><i class="fas fa-lock"></i> Fitur ini sedang dikunci dengan batas waktu yang belum ditentukan. Admin dapat membukanya kembali nanti.</p>
                </div>
                <a href="javascript:void(0)" onclick="alert('Fitur Update Stok ICV Harian sedang dikunci sementara oleh Admin. Hubungi pihak BKK Kelas I Banjarmasin jika ada pertanyaan.')" class="btn-action" style="background: #94a3b8; text-align: center; margin-top: 15px; cursor: not-allowed;">Sedang Terkunci</a>
            </div>
        <?php else: ?>
            <div class="sub-card" style="border-top-color: var(--color-teal); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h4>Update Stok ICV Harian</h4>
                    <p>Laporkan posisi stok fisik blanko ICV dan e-ICV harian di klinik/fasyankes Anda.</p>
                </div>
                <a href="index.php?menu=permohonan&kategori=stok" class="btn-action" style="background: var(--color-teal); text-align: center; margin-top: 15px;">Update Stok</a>
            </div>
        <?php endif; ?>

        <div class="sub-card" style="border-top-color: var(--color-cyan); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Update Data Kelengkapan</h4>
                <p>Perbarui data tenaga kesehatan, MOU, izin, dan profil operasional lainnya.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: var(--color-cyan); text-align: center; margin-top: 15px;">Ubah Data</a>
        </div>
    </div>

<?php elseif ($kategori == 'perpanjangan'): ?>
    <a href="index.php?menu=permohonan" class="btn-action" style="background: var(--text-muted); margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="color: var(--color-orange); margin-bottom: 20px;">Form Permohonan Perpanjangan</h3>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group-admin"><label>Tanggal Surat *</label><input type="date" name="tanggal_surat" required></div>
            <div class="form-group-admin"><label>Nomor Surat *</label><input type="text" name="nomor_surat" required></div>
            <div class="form-group-admin"><label>Nama Faskes *</label><input type="text" value="<?php echo htmlspecialchars($faskes['nama_fasyankes']); ?>" readonly style="background: #f1f5f9; cursor: not-allowed;"></div>
            <div class="form-group-admin"><label>Alamat Faskes *</label><input type="text" name="alamat_faskes" required></div>
            <div class="form-group-admin"><label>Surat Permohonan (PDF) *</label><input type="file" name="surat_permohonan" accept=".pdf" required style="background: rgba(0,0,0,0.05);"></div>
            <div class="form-group-admin"><label>Lampiran Tambahan *</label><input type="file" name="lampiran_tambahan" accept=".pdf,.zip,.rar" required style="background: rgba(0,0,0,0.05);"></div>
            <button type="submit" name="submit_perpanjangan" class="btn-submit-admin" style="background: var(--color-orange); width: 100%;">Kirim Pengajuan</button>
        </form>
    </div>

<?php elseif ($kategori == 'stok'): ?>
    <a href="index.php?menu=permohonan" class="btn-action" style="background: var(--text-muted); margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="color: var(--color-teal); margin-bottom: 20px;">Form Update Stok ICV Harian</h3>
        
        <?php if ($status_stok == 'kunci'): ?>
            <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; padding: 15px; border-radius: 8px; color: #b91c1c; text-align: center;">
                <i class="fas fa-lock" style="font-size: 24px; margin-bottom: 10px;"></i>
                <p style="margin: 0; font-weight: bold;">Mohon Maaf, form ini sedang dikunci oleh Admin.</p>
                <p style="margin: 5px 0 0 0; font-size: 13px;">Anda tidak dapat mengirim data pembaruan stok saat ini.</p>
            </div>
        <?php else: ?>
            <form action="" method="POST">
                <div class="form-group-admin">
                    <label>Tanggal Input/Update Stok</label>
                    <input type="date" name="tanggal_input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group-admin">
                    <label>Jumlah ICV / e-ICV Tersedia Fisik Saat Ini</label>
                    <input type="number" name="jumlah_stok" min="0" required placeholder="Contoh: 150" style="font-size:18px; font-weight:bold; color:var(--color-red);">
                </div>
                <button type="submit" name="submit_stok" class="btn-submit-admin" style="width: 100%; background: var(--color-teal);">Simpan Update Stok</button>
            </form>
        <?php endif; ?>
    </div>

<?php elseif ($kategori == 'update_data'): ?>
    <a href="index.php?menu=permohonan" class="btn-action" style="background: var(--text-muted); margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="color: var(--color-cyan); margin-bottom: 20px;">Form Update Kelengkapan Fasyankes</h3>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <!-- DATA KLINIK / RS -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--color-cyan);">
                <h4 style="margin-bottom: 15px; color: var(--color-cyan);">Profil Fasyankes</h4>
                <div class="form-group-admin">
                    <label>Nama Klinik/Rumah Sakit *</label>
                    <input type="text" value="<?php echo htmlspecialchars($faskes['nama_fasyankes']); ?>" readonly style="background: #e2e8f0; cursor: not-allowed;">
                </div>
                <div class="form-group-admin">
                    <label>Lokasi Klinik/Rumah Sakit (Kabupaten/Kota) *</label>
                    <input type="text" value="<?php echo htmlspecialchars($faskes['nama_kabupaten']); ?>" readonly style="background: #e2e8f0; cursor: not-allowed;">
                </div>
                <div class="form-group-admin">
                    <label>Email Klinik/Rumah Sakit (realtime buku ICV) *</label>
                    <input type="email" name="email_klinik" required>
                </div>
            </div>

            <!-- PIMPINAN / PEMILIK -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--color-teal);">
                <h4 style="margin-bottom: 15px; color: var(--color-teal);">Data Pemilik/Pimpinan</h4>
                <div class="form-group-admin">
                    <label>Nama Pemilik/Pimpinan/Penanggung Jawab *</label>
                    <input type="text" name="nama_pimpinan" value="<?php echo htmlspecialchars($faskes['nama_pimpinan']); ?>" required>
                </div>
                <div class="form-group-admin">
                    <label>Nomor Handphone Pemilik/Pimpinan *</label>
                    <input type="text" name="no_hp_pimpinan" required>
                </div>
                <div class="form-group-admin">
                    <label>Masa Berlaku Izin Faskes (OSS/DPMPTSP) *</label>
                    <input type="date" name="masa_berlaku_izin_oss" required>
                </div>
            </div>

            <!-- DOKTER 1 -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--color-orange);">
                <h4 style="margin-bottom: 15px; color: var(--color-orange);">Data Dokter Vaksinator 1</h4>
                <div class="form-group-admin">
                    <label>Nama Dokter Vaksinator (1) *</label>
                    <input type="text" name="nama_dok_1" required>
                </div>
                <div class="form-group-admin">
                    <label>Masa Berlaku SIP (Sampai Dengan) *</label>
                    <input type="date" name="sip_dok_1" required>
                </div>
                <div class="form-group-admin">
                    <label>Masa Berlaku Vaccinology (Sampai Dengan) *</label>
                    <input type="date" name="vacc_dok_1" required>
                </div>
            </div>

            <!-- DOKTER 2 & 3 -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #94a3b8;">
                <h4 style="margin-bottom: 15px; color: #64748b;">Data Dokter Tambahan (Opsional)</h4>
                
                <div style="border-bottom: 1px dashed #cbd5e1; padding-bottom: 15px; margin-bottom: 15px;">
                    <div class="form-group-admin">
                        <label>Nama Dokter Vaksinator (2) (jika ada)</label>
                        <input type="text" name="nama_dok_2">
                    </div>
                    <div class="form-group-admin"><label>Masa Berlaku SIP 2</label><input type="date" name="sip_dok_2"></div>
                    <div class="form-group-admin"><label>Masa Berlaku Vaccinology 2</label><input type="date" name="vacc_dok_2"></div>
                </div>

                <div>
                    <div class="form-group-admin">
                        <label>Nama Dokter Vaksinator (3) (jika ada)</label>
                        <input type="text" name="nama_dok_3">
                    </div>
                    <div class="form-group-admin"><label>Masa Berlaku SIP 3</label><input type="date" name="sip_dok_3"></div>
                    <div class="form-group-admin"><label>Masa Berlaku Vaccinology 3</label><input type="date" name="vacc_dok_3"></div>
                </div>
            </div>

            <!-- DATA ADMIN & GRUP -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #ec4899;">
                <h4 style="margin-bottom: 15px; color: #db2777;">Data Admin & Perwakilan</h4>
                <div class="form-group-admin">
                    <label>Nama Admin *</label>
                    <input type="text" name="nama_admin" required>
                </div>
                <div class="form-group-admin">
                    <label>Nomor Kontak Klinik/RS (Admin) *</label>
                    <input type="text" name="no_hp_admin" required>
                </div>
                <div class="form-group-admin">
                    <label>Apakah ada perwakilan yang belum masuk grup "KLINIK/RS YAN ICV BKK BJM"? *</label>
                    <select name="grup_perwakilan" required style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                        <option value="Sudah">Sudah ada perwakilan</option>
                        <option value="Belum">Belum ada perwakilan</option>
                    </select>
                </div>
                <div class="form-group-admin">
                    <label>Jika Belum, isi Nomor HP Maksimal 2 Orang (Pisahkan dengan koma)</label>
                    <input type="text" name="no_hp_perwakilan">
                </div>
            </div>

            <!-- LEGALITAS BKK & LIMBAH -->
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #8b5cf6;">
                <h4 style="margin-bottom: 15px; color: #7c3aed;">Legalitas, Limbah & Apotik</h4>
                
                <div class="form-group-admin"><label>Pihak Ketiga Pengelola Sampah B3 (Nama PT) *</label><input type="text" name="pihak_ketiga_limbah" required></div>
                <div class="form-group-admin"><label>Masa Berlaku Surat Pengelolaan Limbah Medis/B3 *</label><input type="date" name="masa_berlaku_limbah" required></div>
                <div class="form-group-admin"><label>Tanggal Surat Permohonan Izin Klinik/RS Ke BKK *</label><input type="date" name="tgl_surat_permohonan_bkk" required></div>
                <div class="form-group-admin"><label>Tanggal Verifikasi Oleh BKK *</label><input type="date" name="tgl_verifikasi_bkk" required></div>
                
                <div class="form-group-admin">
                    <label>Apakah ada penolakan? *</label>
                    <select name="ada_penolakan" required style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                        <option value="Tidak">Tidak</option>
                        <option value="Ya">Ya</option>
                    </select>
                </div>
                <div class="form-group-admin"><label>Jika Ya, Tanggal Surat Penolakan</label><input type="date" name="tgl_surat_penolakan"></div>
                
                <div class="form-group-admin"><label>Tanggal TTD MOU dengan BKK *</label><input type="date" name="tgl_ttd_mou" required></div>
                <div class="form-group-admin"><label>Tanggal Berlaku Izin dari BKK *</label><input type="date" name="tgl_berlaku_izin_bkk" required></div>
                <div class="form-group-admin"><label>Masa Berlaku Kerjasama Dengan Apotik (Opsional)</label><input type="date" name="masa_berlaku_kerjasama_apotik"></div>
                
                <div class="form-group-admin">
                    <label>Foto/Scan Surat Izin Vaksinasi & ICV BKK (Max 10 MB) *</label>
                    <input type="file" name="file_izin_bkk" accept=".pdf,image/*" required style="background: rgba(0,0,0,0.05);">
                </div>
            </div>

            <button type="submit" name="submit_update_data" class="btn-submit-admin" style="background: var(--color-cyan); width: 100%; font-size: 16px;">Kirim Data Kelengkapan</button>
        </form>
    </div>
<?php endif; ?>