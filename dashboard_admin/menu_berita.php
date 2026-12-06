<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";
epic_admin();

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

// Pengeditan berita: boleh dilakukan oleh admin dan superadmin, terlepas dari penulis.
$edit_id = (int)($_GET['edit_berita'] ?? 0);
$edit_berita = $edit_id ? mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM berita_fasyankes WHERE id_berita=$edit_id")) : null;
if(isset($_POST['kirim_berita'])) {
    $newFiles=[];
    try {
        epic_cek_csrf();
        $id=(int)($_POST['edit_id']??0);
        $old=$id?mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM berita_fasyankes WHERE id_berita=$id")):null;
        if($id&&!$old) throw new RuntimeException('Berita tidak ditemukan.');
        $judul=trim($_POST['judul_berita']??''); $isi=trim($_POST['isi_berita']??'');
        if($judul===''||$isi==='') throw new RuntimeException('Judul dan isi berita wajib diisi.');
        $foto=$old['foto']??null; $video=$old['video']??null;
        $f=$_FILES['foto_berita']??null;
        if($f && !empty($f['name'][0])){
            $uploaded=[];
            foreach($f['name'] as $i=>$name){
                $single=['name'=>$name,'tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]];
                $nf=epic_upload($single,['jpg','jpeg','png','gif','webp','bmp'],$target_dir,30*1024*1024);
                $uploaded[]=$nf; $newFiles[]=$nf;
            }
            $foto=json_encode($uploaded);
        }
        $v=$_FILES['video_berita']??null;
        if($v && $v['error']!==UPLOAD_ERR_NO_FILE){
            $video=epic_upload($v,['mp4','webm','ogg','ogv'],$target_dir,200*1024*1024); $newFiles[]=$video;
        }
        if($id){
            $stmt=mysqli_prepare($koneksi,'UPDATE berita_fasyankes SET judul_berita=?,isi_berita=?,foto=?,video=? WHERE id_berita=?');
            mysqli_stmt_bind_param($stmt,'ssssi',$judul,$isi,$foto,$video,$id);
        } else {
            $uid=(int)$_SESSION['id_user'];
            $stmt=mysqli_prepare($koneksi,'INSERT INTO berita_fasyankes (judul_berita,isi_berita,foto,video,id_penulis) VALUES (?,?,?,?,?)');
            mysqli_stmt_bind_param($stmt,'ssssi',$judul,$isi,$foto,$video,$uid);
        }
        if(!mysqli_stmt_execute($stmt)) throw new RuntimeException('Gagal menyimpan berita.');
        $edit_berita=null; $newFiles=[];
        $pesan_notif='<div class="alert-success">Berita berhasil disimpan.</div>';
    } catch(Throwable $e){
        foreach($newFiles as $f) @unlink($target_dir.'/'.$f);
        $pesan_notif='<div class="alert-error">'.epic_h($e instanceof mysqli_sql_exception?'Gagal menyimpan berita.':$e->getMessage()).'</div>';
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
    <h3 style="margin-bottom: 15px;"><?= $edit_berita?'Edit Pengumuman':'Buat Pengumuman Baru' ?></h3>
    <form action="index.php?menu=berita<?= $edit_berita?'&edit_berita='.(int)$edit_berita['id_berita']:'' ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
        <input type="hidden" name="edit_id" value="<?= (int)($edit_berita['id_berita']??0) ?>">
        <div class="form-group-admin">
            <label>Judul Pengumuman</label>
            <input type="text" name="judul_berita" value="<?=epic_h($edit_berita['judul_berita']??'')?>" required placeholder="Contoh: Jadwal Pengambilan Blanko ICV Bulan Depan...">
        </div>
        <div class="form-group-admin">
            <label>Isi Berita Lengkap</label>
            <textarea name="isi_berita" rows="5" required placeholder="Tuliskan detail informasi di sini..."><?=epic_h($edit_berita['isi_berita']??'')?></textarea>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group-admin">
                <label>Upload Foto (Bisa lebih dari 1)</label><?php if($edit_berita): ?><small>Pilih foto baru untuk mengganti seluruh foto lama; kosongkan agar tetap.</small><?php endif;?>
                <input type="file" name="foto_berita[]" multiple accept="image/*" style="background: var(--bg-light);">
            </div>
            <div class="form-group-admin">
                <label>Upload Video (Opsional, Maks 1 Video)</label><?php if($edit_berita): ?><small>Kosongkan agar video lama tetap tersedia.</small><?php endif;?>
                <input type="file" name="video_berita" accept="video/mp4,video/webm,video/ogg" style="background: var(--bg-light);">
            </div>
        </div>
        <button type="submit" name="kirim_berita" class="btn-submit-admin" style="background-color: var(--color-cyan); margin-top: 10px; width: 100%;"><?= $edit_berita?'Simpan Perubahan':'Kirim & Siarkan' ?></button><?php if($edit_berita): ?><a href="index.php?menu=berita" class="btn-aksi">Batal</a><?php endif;?>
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
                    <a class="btn-aksi" style="background:var(--color-orange)" href="index.php?menu=berita&edit_berita=<?=(int)$b['id_berita']?>">Edit</a>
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