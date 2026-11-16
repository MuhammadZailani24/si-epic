<?php
include __DIR__ . '/../config/koneksi.php';
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// =========================================================================
// AUTO-PATCH: Pastikan tabel "pengaturan_sistem" ada untuk fitur lock/unlock
// =========================================================================
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'pengaturan_sistem'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "CREATE TABLE pengaturan_sistem (id INT(11) AUTO_INCREMENT PRIMARY KEY, nama_pengaturan VARCHAR(50), status VARCHAR(20))");
    mysqli_query($koneksi, "INSERT INTO pengaturan_sistem (nama_pengaturan, status) VALUES ('kunci_stok_icv', 'buka')");
} else {
    // Pastikan pengaturan 'kunci_stok_icv' ada
    $cek_set = mysqli_query($koneksi, "SELECT * FROM pengaturan_sistem WHERE nama_pengaturan = 'kunci_stok_icv'");
    if (mysqli_num_rows($cek_set) == 0) {
        mysqli_query($koneksi, "INSERT INTO pengaturan_sistem (nama_pengaturan, status) VALUES ('kunci_stok_icv', 'buka')");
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
if ($kategori == 'detail_update' && $detail_id > 0) {
    $q_detail = mysqli_query($koneksi, "SELECT u.*, f.nama_fasyankes, k.nama_kabupaten FROM update_data_fasyankes u JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten WHERE u.id_update = '$detail_id'");
    $detail = mysqli_fetch_assoc($q_detail);
}
?>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2>Permohonan & Update Data Fasyankes</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pilih kategori untuk memantau data yang diajukan dan diperbarui oleh seluruh Fasyankes.</p>
</div>

<?php if (empty($kategori)): ?>
    <!-- GRID KATEGORI DI ADMIN -->
    <div class="grid-cards">
        <div class="sub-card" style="border-top-color: var(--color-orange); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Permohonan Perpanjangan Masa Aktif</h4>
                <p style="font-size: 13px; color: #666; margin-top: 5px;">Tinjau pengajuan perpanjangan izin fasyankes.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=perpanjangan" class="btn-action" style="background: var(--color-orange); text-align: center; padding: 10px; border-radius: 6px; margin-top: 15px;">Buka Kategori &rarr;</a>
        </div>
        
        <!-- MENU ICV DIUBAH MENJADI AKTIF (TERINTEGRASI KE APLIKASI MONIKA) -->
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
                    <!-- Indikator Status -->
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
                
                <!-- Tombol Lock / Unlock (Hanya untuk Admin) -->
                <?php if ($status_stok == 'buka'): ?>
                    <a href="index.php?menu=permohonan&toggle_stok=kunci" onclick="return confirm('Anda yakin ingin MENGUNCI fitur input stok harian di sisi Fasyankes?')" style="background: #ef4444; color: white; text-align: center; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: bold; text-decoration: none;">Kunci Menu Fasyankes</a>
                <?php else: ?>
                    <a href="index.php?menu=permohonan&toggle_stok=buka" onclick="return confirm('Anda yakin ingin MEMBUKA KEMBALI fitur input stok harian di sisi Fasyankes?')" style="background: #10b981; color: white; text-align: center; padding: 8px; border-radius: 6px; font-size: 12px; font-weight: bold; text-decoration: none;">Buka Menu Fasyankes</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="sub-card" style="border-top-color: var(--color-cyan); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4>Update Data Profil Fasyankes</h4>
                <p style="font-size: 13px; color: #666; margin-top: 5px;">Tinjau histori perubahan kelengkapan data fasyankes.</p>
            </div>
            <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: var(--color-cyan); text-align: center; padding: 10px; border-radius: 6px; margin-top: 15px;">Buka Kategori &rarr;</a>
        </div>
    </div>

<?php elseif ($kategori == 'perpanjangan'): ?>
    <!-- DATA PERPANJANGAN IZIN -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Daftar Pengajuan Perpanjangan Masa Aktif</h3>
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
                $q = mysqli_query($koneksi, "SELECT p.*, f.nama_fasyankes FROM permohonan_perpanjangan p JOIN fasyankes f ON p.id_fasyankes = f.id_fasyankes ORDER BY p.created_at DESC");
                while($d = mysqli_fetch_assoc($q)): ?>
                <tr>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo date('d M Y', strtotime($d['created_at'])); ?></td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($d['nama_fasyankes']); ?></b></td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($d['nomor_surat']); ?></td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee; font-size: 12px;">
                        <a href="../uploads/permohonan/<?php echo $d['file_surat']; ?>" target="_blank" style="color: var(--color-teal); font-weight: bold; display: block;">👀 Surat</a>
                        <a href="../uploads/permohonan/<?php echo $d['file_lampiran']; ?>" target="_blank" style="color: var(--color-orange); font-weight: bold;">👀 Lampiran</a>
                    </td>
                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: center;"><span class="badge-pending"><?php echo $d['status_permohonan']; ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($kategori == 'stok'): ?>
    <!-- DATA STOK ICV HARIAN -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box" style="padding: 0; overflow: hidden; border-radius: 8px;">
        <div style="background: #2e7d32; color: white; padding: 15px; text-align: center; font-weight: bold; letter-spacing: 1px;">
            SUMBER : APLIKASI SINKARKES
        </div>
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
                $q = mysqli_query($koneksi, "SELECT s.*, f.nama_fasyankes, k.nama_kabupaten FROM stok_icv_harian s JOIN fasyankes f ON s.id_fasyankes = f.id_fasyankes JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten ORDER BY s.tanggal_input DESC, s.id_stok DESC");
                while($d = mysqli_fetch_assoc($q)): ?>
                <tr style="background: #e8f5e9;">
                    <td style="padding: 15px; border-bottom: 2px solid white; font-weight: bold; color: #1b5e20;"><?php echo strtoupper(htmlspecialchars($d['nama_fasyankes'])); ?></td>
                    <td style="padding: 15px; border-bottom: 2px solid white; color: #2e7d32;"><?php echo strtoupper(htmlspecialchars($d['nama_kabupaten'])); ?></td>
                    <td style="padding: 15px; border-bottom: 2px solid white; font-weight: bold; font-size: 16px; color: #c62828;"><?php echo number_format($d['jumlah_stok']); ?> BUKU</td>
                    <td style="padding: 15px; border-bottom: 2px solid white; color: #333; font-style: italic;"><?php echo date('d F Y', strtotime($d['tanggal_input'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($kategori == 'update_data'): ?>
    <!-- TABEL DATA HISTORI UPDATE PROFIL FASYANKES -->
    <a href="index.php?menu=permohonan" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali</a>
    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Riwayat Update Data Kelengkapan Fasyankes</h3>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Waktu Update</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Nama Klinik</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Pimpinan</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Admin Faskes</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Masa Izin BKK</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: center;">Detail Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $q = mysqli_query($koneksi, "SELECT u.*, f.nama_fasyankes FROM update_data_fasyankes u JOIN fasyankes f ON u.id_fasyankes = f.id_fasyankes ORDER BY u.created_at DESC");
                    while($d = mysqli_fetch_assoc($q)): ?>
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo date('d M Y, H:i', strtotime($d['created_at'])); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee; color: var(--color-cyan);"><b><?php echo htmlspecialchars($d['nama_fasyankes']); ?></b></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($d['nama_pimpinan']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($d['nama_admin']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo $d['tgl_berlaku_izin_bkk'] ? date('d M Y', strtotime($d['tgl_berlaku_izin_bkk'])) : '-'; ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                            <a href="index.php?menu=permohonan&kategori=detail_update&detail_id=<?php echo $d['id_update']; ?>" style="background: var(--color-teal); color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: bold;">Lihat Detail &rarr;</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($kategori == 'detail_update' && $detail): ?>
    <!-- HALAMAN LIHAT DETAIL FULL 25 INPUTAN -->
    <a href="index.php?menu=permohonan&kategori=update_data" class="btn-action" style="background: #ff5252; padding: 8px 15px; border-radius: 6px; margin-bottom: 20px; display: inline-block;">&larr; Kembali ke Tabel</a>
    
    <div class="card-box">
        <h3 style="margin-bottom: 5px; color: var(--color-cyan);">Detail Data Fasyankes</h3>
        <p style="color: #666; margin-bottom: 20px; font-size: 14px;">Diperbarui pada: <?php echo date('d F Y, H:i', strtotime($detail['created_at'])); ?></p>
        
        <table style="width: 100%; border-collapse: collapse;">
            <!-- PROFIL -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-cyan);">PROFIL FASYANKES</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee; width: 35%;">Nama Klinik/RS</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight:bold;"><?php echo htmlspecialchars($detail['nama_fasyankes']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Lokasi (Kabupaten/Kota)</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_kabupaten']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Email Klinik/RS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['email_klinik']); ?></td></tr>
            
            <!-- PIMPINAN -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-teal); border-top: 2px solid #fff;">DATA PIMPINAN</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_pimpinan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nomor Handphone Pimpinan</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['no_hp_pimpinan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin OSS</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['masa_berlaku_izin_oss']; ?></td></tr>

            <!-- DOKTER -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: var(--color-orange); border-top: 2px solid #fff;">DATA DOKTER VAKSINATOR</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 1</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($detail['nama_dok_1']); ?></b> <br>SIP: <?php echo $detail['sip_dok_1']; ?> | Vaccinology: <?php echo $detail['vacc_dok_1']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 2</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo $detail['nama_dok_2'] ? htmlspecialchars($detail['nama_dok_2']) : '-'; ?></b> <br>SIP: <?php echo $detail['sip_dok_2'] ?: '-'; ?> | Vaccinology: <?php echo $detail['vacc_dok_2'] ?: '-'; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Dokter 3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><b><?php echo $detail['nama_dok_3'] ? htmlspecialchars($detail['nama_dok_3']) : '-'; ?></b> <br>SIP: <?php echo $detail['sip_dok_3'] ?: '-'; ?> | Vaccinology: <?php echo $detail['vacc_dok_3'] ?: '-'; ?></td></tr>

            <!-- ADMIN -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #db2777; border-top: 2px solid #fff;">ADMIN & PERWAKILAN GRUP</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Nama Admin Faskes</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['nama_admin']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Admin</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['no_hp_admin']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masuk Grup ICV?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['grup_perwakilan']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Kontak Belum Masuk Grup</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['no_hp_perwakilan'] ?: '-'; ?></td></tr>

            <!-- LEGALITAS & LIMBAH -->
            <tr style="background: #f8fafc;"><td colspan="2" style="padding: 10px; font-weight: bold; color: #7c3aed; border-top: 2px solid #fff;">LEGALITAS, LIMBAH & BKK</td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">PT Pengelola Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($detail['pihak_ketiga_limbah']); ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Limbah B3</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['masa_berlaku_limbah']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Permohonan BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['tgl_surat_permohonan_bkk']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl Verifikasi BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['tgl_verifikasi_bkk']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Tgl TTD MOU BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['tgl_ttd_mou']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Berlaku Izin BKK</td><td style="padding: 10px; border-bottom: 1px solid #eee; font-weight:bold; color:var(--color-teal);"><?php echo $detail['tgl_berlaku_izin_bkk']; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Ada Penolakan?</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['ada_penolakan']; ?> <?php if($detail['ada_penolakan']=='Ya') echo "(".$detail['tgl_surat_penolakan'].")"; ?></td></tr>
            <tr><td style="padding: 10px; border-bottom: 1px solid #eee;">Masa Kerjasama Apotik</td><td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo $detail['masa_berlaku_kerjasama_apotik'] ?: '-'; ?></td></tr>
            <tr>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">Berkas Izin BKK</td>
                <td style="padding: 10px; border-bottom: 1px solid #eee;">
                    <?php if(!empty($detail['file_izin_bkk'])): ?>
                        <a href="../uploads/permohonan/<?php echo $detail['file_izin_bkk']; ?>" target="_blank" style="background:var(--color-cyan); color:white; padding:5px 10px; border-radius:4px; text-decoration:none; font-size:12px;">Lihat / Unduh Dokumen</a>
                    <?php else: ?>
                        <span style="color:red;">Tidak ada file dilampirkan</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
<?php endif; ?>