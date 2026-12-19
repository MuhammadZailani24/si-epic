<?php
session_start();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
require __DIR__.'/config/koneksi.php';
require_once __DIR__.'/config/izin_perbaikan.php';

$resi = is_string($_GET['resi']??null) ? trim($_GET['resi']) : '';
if (preg_match('/^PP-(?:[A-F0-9]{16}|[0-9]+)$/iD',$resi) && $_SERVER['REQUEST_METHOD']==='GET') {
    if (($_SESSION['role']??'')==='fasyankes' && !empty($_SESSION['id_user'])) {
        header('Location: dashboard_fasyankes/index.php?menu=permohonan&kategori=perpanjangan&tracking='.rawurlencode(strtoupper($resi)),true,303);
        exit;
    }
    // Perpanjangan terkait akun; informasi dan dokumen hanya tersedia setelah login.
    $_SESSION['pp_tracking_after_login']=strtoupper($resi);
    header('Location: auth/login.php',true,303);
    exit;
}
$data_pengajuan = null;
$not_found = false;
$pesan_perbaikan = '';
$flash_perbaikan = $_SESSION['flash_perbaikan']??null;
unset($_SESSION['flash_perbaikan']);
if($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if(($_POST['aksi']??'')!=='kirim_perbaikan') throw new RuntimeException('Unggahan tidak diterima. Pastikan ukuran total file sesuai batas server, lalu coba kembali.');
        $event=epic_kirim_perbaikan($koneksi,$resi,$_POST['email_pemohon']??'',$_POST['putaran']??0,$_FILES['berkas_perbaikan']??[]);
        // Berkas dan status sudah tersimpan. WA independen dari email pemohon.
        try { $wa_ok=epic_notif_wa_perbaikan($koneksi,$event); }
        catch(Throwable $e) { $wa_ok=false; }
        if(!$wa_ok) error_log('SI-EPIC: notifikasi WA perbaikan belum berhasil, riwayat #'.(int)$event);
        try { $ok=epic_kirim_riwayat($koneksi,$event); }
        catch(Throwable $e) { $ok=false; }
        $_SESSION['flash_perbaikan']=['resi'=>$resi,'pesan'=>'Berkas perbaikan berhasil dikirim. Mohon menunggu pemeriksaan Admin.'.($ok?' Email konfirmasi telah dikirim.':' Status tetap tersimpan meskipun email belum berhasil dikirim.')];
        header('Location: cek_resi.php?resi='.rawurlencode($resi),true,303);
        exit;
    } catch(Throwable $e) {
        $pesan_perbaikan=$e instanceof mysqli_sql_exception?'Gagal menyimpan berkas perbaikan. Silakan coba kembali.':$e->getMessage();
    }
}
if ($resi!=='') {
    $stmt=mysqli_prepare($koneksi,"SELECT * FROM pengajuan_izin_baru WHERE kode_tracking=?");
    mysqli_stmt_bind_param($stmt,'s',$resi);
    mysqli_stmt_execute($stmt);
    $data_pengajuan=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $not_found=!$data_pengajuan;
}
include __DIR__.'/includes/header_landing.php';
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

        <?php if($pesan_perbaikan): ?><div role="alert" style="padding:12px;background:#fee2e2;color:#991b1b;border-radius:8px;margin-bottom:15px"><?=epic_h($pesan_perbaikan)?></div><?php endif;?>
        <?php if($flash_perbaikan && $flash_perbaikan['resi']===$resi): ?><div role="status" style="padding:12px;background:#d1fae5;color:#065f46;border-radius:8px;margin-bottom:15px"><?=epic_h($flash_perbaikan['pesan'])?></div><?php endif;?>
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
                
                <?php
                $st=$data_pengajuan['status_pengajuan'];
                $id=(int)$data_pengajuan['id_pengajuan'];
                $riwayat=mysqli_query($koneksi,"SELECT status,rincian,created_at FROM riwayat_izin_baru WHERE id_pengajuan=$id ORDER BY id_riwayat DESC");
                $list=mysqli_fetch_all($riwayat,MYSQLI_ASSOC);
                $warna=$st==='diterima'?'#0d9488':(in_array($st,['ditolak','ditunda'],true)?'#dc2626':'#d97706');
                ?>
                <div style="border-left:4px solid <?=epic_h($warna)?>;padding:15px;border-radius:6px;background:var(--surface-2)">
                    <h4 style="color:<?=epic_h($warna)?>;margin-bottom:10px"><?=epic_h(epic_status_izin($st))?></h4>
                    <?php if($list): ?><p><?=nl2br(epic_h($list[0]['rincian']))?></p>
                    <?php elseif($st==='diproses'): ?><p>Berkas sedang menunggu pemeriksaan admin.</p>
                    <?php elseif($st==='ditolak'): ?><p><?=nl2br(epic_h($data_pengajuan['alasan_penolakan']))?></p><p>Mohon perbaiki berkas dan ajukan ulang.</p><?php endif;?>
                    <?php if($st==='ditolak'): ?><a href="form_pengajuan.php" style="display:inline-block;margin-top:12px;color:var(--color-teal);font-weight:bold">Ajukan Ulang →</a><?php endif;?>
                    <?php if($st==='ditunda'): ?><p style="margin-top:10px"><?php echo epic_h(epic_pesan_tindak_lanjut($koneksi)); ?></p><?php endif;?>
                    <?php if($st==='diterima'): ?>
                        <p style="margin-top:12px">Nomor Surat Izin: <b><?=epic_h($data_pengajuan['nomor_surat_izin']??'-')?></b></p>
                        <p>Masa berlaku: <b><?=epic_h($data_pengajuan['masa_kadaluarsa_izin']?date('d F Y',strtotime($data_pengajuan['masa_kadaluarsa_izin'])):'-')?></b></p>
                        <?php if($data_pengajuan['file_izin_terbit']): ?><a href="uploads/<?=rawurlencode($data_pengajuan['file_izin_terbit'])?>" download style="background:#10b981;color:white;display:inline-block;padding:10px 18px;margin-top:12px;border-radius:6px;text-decoration:none">Unduh Surat Izin (PDF)</a><?php endif;?>
                    <?php endif;?>
                </div>
                <?php
                    $perbaikan=epic_berkas_perbaikan($koneksi,$id);
                    if($perbaikan):
                ?>
                <div style="margin-top:20px;padding:18px;border:1px solid var(--border);border-radius:8px">
                    <h3 style="margin-bottom:10px">Berkas Perbaikan — Putaran <?=(int)$perbaikan[0]['putaran']?></h3>
                    <?php if($st==='ditunda'): ?>
                    <p style="font-size:14px;margin-bottom:16px">Lengkapi semua berkas di bawah, lalu kirim sekaligus. Format PDF, JPG, JPEG, atau PNG, maksimal 10 MB per file (batas unggahan total mengikuti konfigurasi server).</p>
                    <form method="post" action="cek_resi.php?resi=<?=rawurlencode($resi)?>" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="kirim_perbaikan">
                        <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
                        <input type="hidden" name="putaran" value="<?=(int)$perbaikan[0]['putaran']?>">
                        <?php foreach($perbaikan as $i=>$b): ?>
                        <label for="berkas-<?=(int)$b['id_berkas']?>" style="display:block;font-weight:700;margin:14px 0 5px"><?=$i+1?>. <?=epic_h($b['nama_berkas'])?></label>
                        <input id="berkas-<?=(int)$b['id_berkas']?>" name="berkas_perbaikan[<?=(int)$b['id_berkas']?>]" type="file" accept=".pdf,.jpg,.jpeg,.png" required style="display:block;width:100%;max-width:100%;padding:8px;border:1px solid var(--border);border-radius:6px">
                        <?php endforeach;?>
                        <label for="email-pemohon" style="display:block;font-weight:700;margin:18px 0 5px">Konfirmasi email pendaftaran</label>
                        <input type="email" id="email-pemohon" name="email_pemohon" required autocomplete="email" maxlength="254" placeholder="Email saat mengajukan izin" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--border);border-radius:6px">
                        <button type="submit" style="margin-top:16px;width:100%;background:#0d9488;color:#fff;border:none;padding:12px;border-radius:8px;font-weight:700;cursor:pointer">Kirim Semua Berkas Perbaikan</button>
                    </form>
                    <?php else: ?>
                    <ol style="padding-left:20px">
                    <?php foreach($perbaikan as $b): ?><li style="margin:7px 0"><?=epic_h($b['nama_berkas'])?> — <strong><?=$b['file_tersimpan']?'Sudah diunggah':'Belum diunggah'?></strong></li><?php endforeach;?>
                    </ol>
                    <?php endif;?>
                </div>
                <?php elseif($st==='ditunda'): ?><p style="margin-top:15px">Daftar unggahan belum ditetapkan Admin. Silakan hubungi Admin agar daftar berkas dapat ditambahkan.</p><?php endif;?>
                <?php if($list): ?>
                <h3 style="margin:25px 0 10px">Riwayat Pengajuan</h3>
                <?php foreach($list as $event): ?>
                    <div style="padding:12px 0;border-bottom:1px solid var(--border)">
                        <small style="color:var(--text-muted)"><?=epic_h(date('d/m/Y H:i',strtotime($event['created_at'])))?> WITA</small>
                        <h4 style="margin:5px 0"><?=epic_h(epic_status_izin($event['status']))?></h4>
                        <p style="font-size:13px;line-height:1.6"><?=nl2br(epic_h($event['rincian']))?></p>
                    </div>
                <?php endforeach; endif;?>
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
                ⚠️ Pengajuan Izin Memerlukan Proses Beberapa Hari Kerja Hingga 14 Hari Kerja. Jika Memerlukan Cepat Bisa Menghubungi Nomor Admin Di Dashboard Utama
            </p>
        </div>

    </div>
</div>

<?php include 'includes/footer_landing.php'; ?>