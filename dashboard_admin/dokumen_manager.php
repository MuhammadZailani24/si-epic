<?php
// Pengelolaan dokumen publik untuk admin dan superadmin, tanpa pembatasan pengunggah.
function epic_kelola_dokumen($db,$kategori,$judul_panel,$url,$exts=['pdf','doc','docx']) {
    epic_admin();
    $kat=mysqli_real_escape_string($db,$kategori);
    $dir=__DIR__.'/../uploads';
    $msg='';
    $newFile=null; $transaction=false;
    if (isset($_POST['dok_aksi'])) {
        try {
            epic_cek_csrf();
            mysqli_begin_transaction($db); $transaction=true;
            $rows=mysqli_fetch_all(mysqli_query($db,"SELECT * FROM dokumen_publik WHERE kategori='$kat' ORDER BY urutan ASC, ".($kategori==='juknis_landing'?'created_at DESC,id_dokumen DESC':'created_at ASC,id_dokumen ASC')." FOR UPDATE"),MYSQLI_ASSOC);
            $ids=array_map('intval',array_column($rows,'id_dokumen'));
            $id=(int)($_POST['dok_id']??0); $pos=array_search($id,$ids,true);
            $aksi=$_POST['dok_aksi'];
            if ($aksi==='upload'||$aksi==='edit') {
                $judul=trim($_POST['judul']??'');
                if ($judul===''||mb_strlen($judul)>200) throw new RuntimeException('Judul wajib diisi, maksimal 200 karakter.');
                if ($aksi==='edit' && $pos===false) throw new RuntimeException('Dokumen tidak ditemukan.');
                $f=$_FILES['file_dok']??null;
                if ($aksi==='upload'||($f && $f['error']!==UPLOAD_ERR_NO_FILE)) $newFile=epic_upload($f,$exts,$dir,30*1024*1024);
                if ($aksi==='upload') {
                    $uid=(int)$_SESSION['id_user']; $u=count($ids);
                    $s=mysqli_prepare($db,'INSERT INTO dokumen_publik (judul_dokumen,kategori,urutan,nama_file,diunggah_oleh) VALUES (?,?,?,?,?)');
                    mysqli_stmt_bind_param($s,'ssisi',$judul,$kategori,$u,$newFile,$uid); mysqli_stmt_execute($s);
                    if($kategori==='juknis_landing') array_unshift($ids,mysqli_insert_id($db)); else $ids[]=mysqli_insert_id($db);
                } else {
                    $file=$newFile??$rows[$pos]['nama_file'];
                    $s=mysqli_prepare($db,'UPDATE dokumen_publik SET judul_dokumen=?,nama_file=? WHERE id_dokumen=? AND kategori=?');
                    mysqli_stmt_bind_param($s,'ssis',$judul,$file,$id,$kategori); mysqli_stmt_execute($s);
                    // Simpan file lama agar tautan historis dan cadangan tetap terjaga.
                }
            } elseif ($pos===false) throw new RuntimeException('Dokumen tidak ditemukan.');
            elseif ($aksi==='hapus') {
                mysqli_query($db,"DELETE FROM dokumen_publik WHERE id_dokumen=$id AND kategori='$kat'");
                array_splice($ids,$pos,1);
            } elseif (in_array($aksi,['naik','turun'],true)) {
                $other=$pos+($aksi==='naik'?-1:1);
                if(isset($ids[$other])) { $tmp=$ids[$pos]; $ids[$pos]=$ids[$other]; $ids[$other]=$tmp; }
            } else throw new RuntimeException('Aksi tidak valid.');
            foreach($ids as $u=>$docId) mysqli_query($db,"UPDATE dokumen_publik SET urutan=$u WHERE id_dokumen=$docId AND kategori='$kat'");
            mysqli_commit($db); $transaction=false;
            $msg='<div class="alert-success">Perubahan dokumen berhasil disimpan.</div>';
        } catch(Throwable $e) {
            if($transaction) mysqli_rollback($db);
            if($newFile) @unlink($dir.'/'.$newFile);
            $msg='<div class="alert-error">'.epic_h($e instanceof mysqli_sql_exception?'Gagal menyimpan dokumen.':$e->getMessage()).'</div>';
        }
    }
    $rows=mysqli_fetch_all(mysqli_query($db,"SELECT d.*,u.username AS pengunggah FROM dokumen_publik d LEFT JOIN users u ON d.diunggah_oleh=u.id_user WHERE d.kategori='$kat' ORDER BY d.urutan ASC, ".($kategori==='juknis_landing'?'d.created_at DESC,d.id_dokumen DESC':'d.created_at ASC,d.id_dokumen ASC')),MYSQLI_ASSOC);
    $edit=null;
    foreach($rows as $r) if((int)$r['id_dokumen']===(int)($_GET['edit_dok']??0)) $edit=$r;
    if(isset($_POST['dok_aksi']) && $msg && strpos($msg,'alert-success')!==false) $edit=null;
    echo $msg;
    ?>
    <div class="epic-ui"><div class="card-box" style="border-top:4px solid var(--color-cyan)">
        <h3 style="margin-bottom:15px"><?=epic_h($judul_panel)?></h3>
        <form action="<?=epic_h($url.($edit?'&edit_dok='.(int)$edit['id_dokumen']:''))?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>">
            <input type="hidden" name="dok_aksi" value="<?=$edit?'edit':'upload'?>">
            <?php if($edit): ?><input type="hidden" name="dok_id" value="<?=$edit['id_dokumen']?>"><?php endif; ?>
            <div class="form-group-admin"><label><?=$edit?'Edit judul dokumen':'Judul dokumen baru'?></label>
                <input type="text" name="judul" maxlength="200" required value="<?=epic_h($edit['judul_dokumen']??'')?>"></div>
            <div class="form-group-admin"><label><?=$edit?'Ganti file (opsional, kosongkan untuk mempertahankan file lama)':'File dokumen'?></label>
                <?php if($edit): ?><p>File saat ini: <?=epic_h($edit['nama_file'])?></p><?php endif; ?>
                <input type="file" name="file_dok" accept="<?=epic_h('.'.implode(',.',$exts))?>" <?=$edit?'':'required'?>></div>
            <div class="epic-actions epic-footer"><button class="epic-btn" type="submit"><?=$edit?'Simpan Perubahan':'Upload Dokumen'?></button>
            <?php if($edit): ?><a class="epic-btn epic-secondary" href="<?=epic_h($url)?>">Batal</a><?php endif; ?></div>
        </form>
    </div>
    <div class="card-box" style="border-top:4px solid var(--color-cyan)">
        <h3 style="margin-bottom:15px">Daftar Dokumen</h3>
        <?php if(!$rows): ?><p>Belum ada dokumen yang diunggah.</p><?php else: ?>
        <div class="table-responsive"><table class="epic-table-docs"><thead><tr><th>No.</th><th>Judul Dokumen</th><th>Diunggah Oleh</th><th>Posisi</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach($rows as $i=>$r): $id=(int)$r['id_dokumen']; ?>
        <tr><td><?=$i+1?></td><td><b><?=epic_h($r['judul_dokumen'])?></b><br><small><?=epic_h($r['created_at'])?></small></td><td><?=epic_h($r['pengunggah']??'Admin')?></td>
        <td><form method="post" action="<?=epic_h($url)?>" class="epic-order-actions">
            <input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>"><input type="hidden" name="dok_id" value="<?=$id?>">
            <button class="epic-btn epic-secondary" name="dok_aksi" value="naik" aria-label="Naikkan posisi" title="Naikkan posisi" <?=$i===0?'disabled':''?>>▲</button>
            <button class="epic-btn epic-secondary" name="dok_aksi" value="turun" aria-label="Turunkan posisi" title="Turunkan posisi" <?=$i===count($rows)-1?'disabled':''?>>▼</button>
        </form></td><td><div class="epic-doc-actions">
            <a class="epic-btn epic-view" href="../lihat_dokumen.php?id=<?=$id?>" target="_blank" rel="noopener">Lihat</a>
            <a class="epic-btn epic-download" href="../uploads/<?=rawurlencode($r['nama_file'])?>" download>Unduh</a>
            <a class="epic-btn epic-process" href="<?=epic_h($url.'&edit_dok='.$id)?>">Edit</a>
            <form method="post" action="<?=epic_h($url)?>" onsubmit="return confirm('Hapus dokumen ini dari daftar?')"><input type="hidden" name="csrf" value="<?=epic_h(epic_csrf())?>"><input type="hidden" name="dok_id" value="<?=$id?>"><button class="epic-btn epic-danger" name="dok_aksi" value="hapus">Hapus</button></form>
        </div></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif;?>
    </div></div>
    <?php
}
