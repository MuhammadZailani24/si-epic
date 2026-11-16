<?php 
include 'includes/header_landing.php'; 
include 'config/koneksi.php';

$resi = isset($_GET['resi']) ? mysqli_real_escape_string($koneksi, trim($_GET['resi'])) : '';
$data_pengajuan = null;
$not_found = false;

if (!empty($resi)) {
    $query = mysqli_query($koneksi, "SELECT * FROM pengajuan_izin_baru WHERE kode_tracking = '$resi'");
    if (mysqli_num_rows($query) > 0) {
        $data_pengajuan = mysqli_fetch_assoc($query);
    } else {
        $not_found = true;
    }
}
?>

<div class="container" style="min-height: 60vh; padding: 60px 20px; display: flex; justify-content: center; align-items: flex-start;">
    <div class="card-box" style="width: 100%; max-width: 650px; border-top: 5px solid var(--color-orange); padding: 40px;">
        
        <!-- TOMBOL KEMBALI KE HALAMAN UTAMA -->
        <a href="index.php" style="display: inline-flex; align-items: center; gap: 8px; background: #64748b; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 14px; margin-bottom: 20px; font-weight: 600; transition: 0.3s;">
            <span style="font-size: 16px;">⬅️</span> Kembali ke Beranda
        </a>

        <h2 style="text-align: center; margin-bottom: 25px; color: var(--text-main);">Hasil Pelacakan Izin</h2>
        
        <!-- Formulir Pencarian Ulang -->
        <form action="cek_resi.php" method="GET" style="display: flex; gap: 10px; margin-bottom: 30px;">
            <input type="text" name="resi" value="<?php echo htmlspecialchars($resi); ?>" required placeholder="Masukkan Kode Tracking..." style="flex: 1; padding: 12px; border: 1px solid var(--border-strong); border-radius: 8px; outline: none; font-size: 15px;">
            <button type="submit" class="btn-submit-admin" style="background: var(--color-orange); border-radius: 8px; padding: 0 25px; border: none; color: white; cursor: pointer; font-weight: bold;">Cari</button>
        </form>

        <?php if (!empty($resi) && $data_pengajuan): ?>
            <div style="background: var(--surface-solid); border: 1px solid var(--border); border-radius: 12px; padding: 25px; box-shadow: var(--shadow-sm);">
                
                <h3 style="margin-bottom: 15px; color: var(--text-dark); border-bottom: 1px solid var(--border); padding-bottom: 10px;">Detail Pemohon</h3>
                <table style="width: 100%; font-size: 14px; margin-bottom: 25px;">
                    <tr><td style="padding: 6px 0; color: var(--text-muted); width: 140px;">Kode Tracking</td><td style="font-weight: bold; color: var(--text-main);">: <?php echo htmlspecialchars($data_pengajuan['kode_tracking']); ?></td></tr>
                    <tr><td style="padding: 6px 0; color: var(--text-muted);">Nama Instansi</td><td style="font-weight: bold; color: var(--text-main);">: <?php echo htmlspecialchars($data_pengajuan['nama_instansi']); ?></td></tr>
                    <tr><td style="padding: 6px 0; color: var(--text-muted);">Nama Pemohon</td><td style="font-weight: bold; color: var(--text-main);">: <?php echo htmlspecialchars($data_pengajuan['nama_pemohon']); ?></td></tr>
                    <tr><td style="padding: 6px 0; color: var(--text-muted);">Tgl Pengajuan</td><td style="font-weight: bold; color: var(--text-main);">: <?php echo date('d F Y', strtotime($data_pengajuan['created_at'])); ?></td></tr>
                </table>

                <h3 style="margin-bottom: 15px; color: var(--text-dark); border-bottom: 1px solid var(--border); padding-bottom: 10px;">Status Keputusan</h3>
                
                <?php if ($data_pengajuan['status_pengajuan'] === 'diproses'): ?>
                    <div style="background: rgba(245, 158, 11, 0.1); border-left: 4px solid var(--color-orange); padding: 15px; border-radius: 6px;">
                        <h4 style="color: var(--color-orange); margin-bottom: 5px; display: flex; align-items: center; gap: 8px;">⏳ Sedang Diproses</h4>
                        <p style="margin: 0; font-size: 13px; color: var(--text-dark); line-height: 1.5;">Berkas pengajuan izin Anda sedang dalam tahap verifikasi dan evaluasi oleh Tim BKK Kelas I Banjarmasin.</p>
                    </div>

                <?php elseif ($data_pengajuan['status_pengajuan'] === 'diterima'): ?>
                    <div style="background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10b981; padding: 15px; border-radius: 6px;">
                        <h4 style="color: #10b981; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">🎉 Diterima & Diterbitkan</h4>
                        
                        <!-- DATA NOMOR SURAT & KADALUARSA (SINKRON DENGAN ADMIN) -->
                        <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid rgba(16,185,129,0.2); margin-bottom: 15px;">
                            <p style="margin: 0 0 8px 0; font-size: 14px; color: var(--text-muted);">Nomor Surat Izin: <br><strong style="color: var(--text-main); font-size: 15px;"><?php echo htmlspecialchars($data_pengajuan['nomor_surat_izin']); ?></strong></p>
                            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Masa Berlaku (Exp): <br><strong style="color: var(--color-orange); font-size: 15px;"><?php echo date('d F Y', strtotime($data_pengajuan['masa_kadaluarsa_izin'])); ?></strong></p>
                        </div>

                        <?php if (!empty($data_pengajuan['file_izin_terbit'])): ?>
                            <a href="uploads/<?php echo htmlspecialchars($data_pengajuan['file_izin_terbit']); ?>" target="_blank" style="display: inline-block; background: #10b981; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; box-shadow: 0 4px 6px rgba(16,185,129,0.2);">
                                📄 Unduh Surat Izin (PDF)
                            </a>
                        <?php endif; ?>
                    </div>

                <?php elseif ($data_pengajuan['status_pengajuan'] === 'ditolak'): ?>
                    <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid var(--color-red); padding: 15px; border-radius: 6px;">
                        <h4 style="color: var(--color-red); margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">❌ Pengajuan Ditolak</h4>
                        <p style="margin: 0 0 10px 0; font-size: 13px; color: var(--text-dark);">Mohon maaf, pengajuan izin tidak dapat dilanjutkan dengan alasan:</p>
                        <div style="background: white; padding: 12px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.2); font-size: 14px; font-weight: 600; color: var(--color-red); line-height: 1.5;">
                            "<?php echo nl2br(htmlspecialchars($data_pengajuan['alasan_penolakan'])); ?>"
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($not_found): ?>
            <div style="text-align: center; padding: 30px; background: rgba(239, 68, 68, 0.05); border: 1px dashed var(--color-red); border-radius: 12px;">
                <h3 style="color: var(--color-red); margin-bottom: 10px;">Data Tidak Ditemukan</h3>
                <p style="color: var(--text-dark); margin: 0; font-size: 14px;">Kode tracking <b><?php echo htmlspecialchars($resi); ?></b> tidak terdaftar di sistem kami. Pastikan kode yang Anda masukkan sudah benar.</p>
            </div>
            
        <?php elseif (empty($resi)): ?>
            <div style="text-align: center; padding: 30px; color: var(--text-muted); font-size: 14px;">
                Silakan masukkan kode tracking pengajuan Anda pada kolom pencarian di atas untuk melihat status perizinan.
            </div>
        <?php endif; ?>

        <!-- KOTAK WARNING / PERINGATAN YANG MENCOLOK DI BAGIAN BAWAH -->
        <div style="margin-top: 25px; background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444; padding: 15px; border-radius: 8px; text-align: center;">
            <p style="margin: 0; font-size: 13.5px; color: #b91c1c; font-weight: 700; line-height: 1.6;">
                ⚠️ Pengajuan Izin Memerlukan Proses 3 Hari Kerja. Jika Memerlukan Cepat Bisa Menghubungi Admin Di 085166623903
            </p>
        </div>

    </div>
</div>

<?php include 'includes/footer_landing.php'; ?>