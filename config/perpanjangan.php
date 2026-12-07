<?php
require_once __DIR__.'/izin_helpers.php';
require_once __DIR__.'/izin_perbaikan.php';
function pp_columns($db,$table) {
    $out=[]; $q=mysqli_query($db,"SHOW COLUMNS FROM `$table`");
    while($r=mysqli_fetch_assoc($q)) $out[$r['Field']]=$r;
    return $out;
}
function pp_patch($db) {
    static $done=false;
    if($done) return;
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $lock=mysqli_fetch_row(mysqli_query($db,"SELECT GET_LOCK('siepic_perpanjangan_v6',30)"));
    if((int)$lock[0]!==1) throw new RuntimeException('Auto-patch sedang berjalan.');
    try {
        $cols=pp_columns($db,'permohonan_perpanjangan');
        if(stripos($cols['status_permohonan']['Type'],'enum')!==false || !preg_match('/varchar\(([4-9][0-9]|[1-9][0-9]{2,})\)/i',$cols['status_permohonan']['Type']))
            mysqli_query($db,"ALTER TABLE permohonan_perpanjangan MODIFY status_permohonan VARCHAR(40) NULL DEFAULT 'Diproses'");
        foreach(['kode_tracking'=>'VARCHAR(50) NULL','email_pemohon'=>'VARCHAR(254) NULL','alasan_penolakan'=>'TEXT NULL','tanggal_verifikasi'=>'TEXT NULL','petugas_verifikasi'=>'TEXT NULL','catatan_verifikasi'=>'TEXT NULL','nomor_surat_izin'=>'VARCHAR(100) NULL','masa_kadaluarsa_izin'=>'DATE NULL','file_izin_terbit'=>'VARCHAR(255) NULL','diproses_oleh'=>'VARCHAR(100) NULL'] as $c=>$def)
            if(!isset($cols[$c])) mysqli_query($db,"ALTER TABLE permohonan_perpanjangan ADD `$c` $def");
        mysqli_query($db,"CREATE TABLE IF NOT EXISTS riwayat_perpanjangan (
          id_riwayat INT AUTO_INCREMENT PRIMARY KEY,id_pengajuan INT NOT NULL,status VARCHAR(40) NOT NULL,rincian TEXT NOT NULL,email_tujuan VARCHAR(254) NOT NULL,email_status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',email_waktu DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(id_pengajuan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($db,"CREATE TABLE IF NOT EXISTS berkas_perbaikan_perpanjangan (
          id_berkas INT AUTO_INCREMENT PRIMARY KEY,id_pengajuan INT NOT NULL,putaran INT NOT NULL,nama_berkas VARCHAR(200) NOT NULL,file_tersimpan VARCHAR(255) NULL,nama_file_asli VARCHAR(255) NULL,uploaded_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(id_pengajuan,putaran)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $done=true;
    } finally { mysqli_query($db,"SELECT RELEASE_LOCK('siepic_perpanjangan_v6')"); }
}
function pp_idcol($db) {
    static $col=null;
    if($col===null){$cols=pp_columns($db,'permohonan_perpanjangan');foreach(['id_perpanjangan','id_permohonan','id'] as $c) if(isset($cols[$c])) {$col=$c;break;}}
    if(!$col) throw new RuntimeException('Kolom identitas perpanjangan tidak ditemukan.');
    return $col;
}
function pp_status($status) {
    $s=strtolower(trim((string)$status));
    if(in_array($s,['','menunggu','pending','diproses'],true)) return 'diproses';
    if($s==='disetujui') return 'diterima';
    return $s;
}
function pp_label($s){if(strtolower(trim((string)$s))==='disetujui')return 'Disetujui (Data Lama)';$s=pp_status($s); return $s==='diterima'?'Memenuhi Persyaratan – Izin Perpanjangan Terbit':epic_status_izin($s);}
function pp_code($r){return ($r['kode_tracking']??'')?:'PP-'.(int)$r['pp_id'];}
function pp_row($db,$id,$owner=0,$lock=false) {
    $c=pp_idcol($db);$id=(int)$id;$owner=(int)$owner;
    return mysqli_fetch_assoc(mysqli_query($db,"SELECT p.*,p.`$c` AS pp_id,f.nama_fasyankes,COALESCE(NULLIF(TRIM(f.email),''),(SELECT TRIM(n.kontak) FROM pengajuan_izin_baru n WHERE TRIM(n.nomor_surat_izin)=TRIM(f.no_surat_izin) AND n.status_pengajuan='diterima' ORDER BY n.id_pengajuan DESC LIMIT 1)) AS email_akun,f.masa_berlaku_izin AS masa_akun,f.no_surat_izin AS nomor_akun,f.status_aktif,u.status_akun FROM permohonan_perpanjangan p JOIN fasyankes f ON p.id_fasyankes=f.id_fasyankes JOIN users u ON f.id_user=u.id_user WHERE p.`$c`=$id".($owner?" AND f.id_user=$owner":'').($lock?' FOR UPDATE':'')));
}
function pp_dir(){return __DIR__.'/../uploads/perpanjangan_izin';}
function pp_email($r){return trim((string)(($r['email_pemohon']??'')?:($r['email_akun']??'')));}
function pp_event($db,$id,$status,$detail,$email){
    $s=mysqli_prepare($db,"INSERT INTO riwayat_perpanjangan(id_pengajuan,status,rincian,email_tujuan) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($s,'isss',$id,$status,$detail,$email);mysqli_stmt_execute($s);return mysqli_insert_id($db);
}
function pp_history($db,$id){$id=(int)$id;return mysqli_fetch_all(mysqli_query($db,"SELECT * FROM riwayat_perpanjangan WHERE id_pengajuan=$id ORDER BY id_riwayat DESC"),MYSQLI_ASSOC);}
function pp_docs($db,$id,$all=false){$id=(int)$id;$filter=$all?'':" AND putaran=(SELECT MAX(putaran) FROM berkas_perbaikan_perpanjangan WHERE id_pengajuan=$id)";return mysqli_fetch_all(mysqli_query($db,"SELECT * FROM berkas_perbaikan_perpanjangan WHERE id_pengajuan=$id$filter ORDER BY putaran DESC,id_berkas"),MYSQLI_ASSOC);}
function pp_new_docs($db,$id,$raw){
    $names=epic_daftar_kekurangan($raw);$id=(int)$id;
    $r=mysqli_fetch_assoc(mysqli_query($db,"SELECT COALESCE(MAX(putaran),0) AS n FROM berkas_perbaikan_perpanjangan WHERE id_pengajuan=$id"));
    $round=(int)$r['n']+1;$s=mysqli_prepare($db,"INSERT INTO berkas_perbaikan_perpanjangan(id_pengajuan,putaran,nama_berkas) VALUES(?,?,?)");
    foreach($names as $name){mysqli_stmt_bind_param($s,'iis',$id,$round,$name);mysqli_stmt_execute($s);}return $names;
}
function pp_upload($f,$exts,$limit=10485760){
    if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['name']??null)||$f['name']==='') throw new RuntimeException('File wajib diunggah.');
    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png'],true)){
        $i=@getimagesize($f['tmp_name']);if(!$i||$i[2]!==($ext==='png'?IMAGETYPE_PNG:IMAGETYPE_JPEG))throw new RuntimeException('Gambar tidak valid.');
    }
    return epic_upload($f,$exts,pp_dir(),$limit);
}
function pp_submit($db,$owner,$post,$files){
    epic_cek_csrf();$owner=(int)$owner;
    if(($_SESSION['role']??'')!=='fasyankes'||$owner<=0||$owner!==(int)($_SESSION['id_user']??0))throw new RuntimeException('Akses ditolak.');
    $num=trim($post['nomor_surat']??'');$email=trim($post['email_pemohon']??'');$date=$post['tanggal_surat']??date('Y-m-d');
    if(!$num||mb_strlen($num)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!epic_tanggal_valid($date))throw new RuntimeException('Nomor surat, tanggal surat, dan email wajib valid.');
    $new=[];mysqli_begin_transaction($db);
    try {
        $f=mysqli_fetch_assoc(mysqli_query($db,"SELECT * FROM fasyankes WHERE id_user=$owner LIMIT 1 FOR UPDATE"));
        if(!$f)throw new RuntimeException('Akun fasyankes tidak ditemukan.');
        $fid=(int)$f['id_fasyankes'];
        $pending=mysqli_fetch_row(mysqli_query($db,"SELECT COUNT(*) FROM permohonan_perpanjangan WHERE id_fasyankes=$fid AND LOWER(TRIM(COALESCE(status_permohonan,''))) NOT IN ('diterima','disetujui','ditolak')"));
        if((int)$pending[0]>0)throw new RuntimeException('Masih ada permohonan yang sedang berjalan. Lihat riwayat di bawah.');
        $new[]= $surat=pp_upload($files['file_surat']??null,['pdf','jpg','jpeg','png'],30*1024*1024);
        $new[]= $lamp=pp_upload($files['file_lampiran']??null,['pdf','jpg','jpeg','png','zip','rar'],30*1024*1024);
        $code='PP-'.strtoupper(bin2hex(random_bytes(8)));
        $cols=pp_columns($db,'permohonan_perpanjangan');$addr=(string)($f['alamat']??$f['alamat_fasyankes']??'');
        $fields=['id_fasyankes'=>$fid,'nomor_surat'=>$num,'file_surat'=>$surat,'file_lampiran'=>$lamp,'status_permohonan'=>'diproses','kode_tracking'=>$code,'email_pemohon'=>$email];
        if(isset($cols['tanggal_surat']))$fields['tanggal_surat']=$date;
        if(isset($cols['alamat_faskes']))$fields['alamat_faskes']=$addr;
        $keys=implode(',',array_keys($fields));$vals=implode(',',array_map(function($v)use($db){return "'".mysqli_real_escape_string($db,(string)$v)."'";},$fields));
        mysqli_query($db,"INSERT INTO permohonan_perpanjangan ($keys,created_at) VALUES ($vals,NOW())");
        $id=mysqli_insert_id($db);
        $event=pp_event($db,$id,'diproses','Permohonan perpanjangan telah diterima sistem. Mohon menunggu pemeriksaan berkas.',$email);
        if(!mysqli_commit($db))throw new RuntimeException('Gagal menyimpan transaksi.');return [$id,$event];
    }catch(Throwable $e){mysqli_rollback($db);foreach($new as $n)@unlink(pp_dir().'/'.$n);throw $e;}
}
function pp_process($db,$post,$files){
    epic_admin();epic_cek_csrf();$id=(int)($post['pp_id']??0);$c=pp_idcol($db);$new=null;mysqli_begin_transaction($db);
    try{
        $r=pp_row($db,$id,0,true);if(!$r)throw new RuntimeException('Permohonan tidak ditemukan.');
        $awal=pp_status($r['status_permohonan']);if($awal!==($post['status_awal']??''))throw new RuntimeException('Status sudah berubah. Muat ulang halaman.');
        $a=$post['izin_aksi']??'';$st=$awal;$alasan=$r['alasan_penolakan'];$jadwal=$r['tanggal_verifikasi'];$petugas=$r['petugas_verifikasi'];$catatan=$r['catatan_verifikasi'];$nomor=$r['nomor_surat_izin'];$exp=$r['masa_kadaluarsa_izin'];$file=$r['file_izin_terbit'];
        if($awal==='diproses'&&$a==='berkas_terima'){$st='menunggu_jadwal';$alasan=null;$detail='Berkas diterima. Mohon menunggu jadwal verifikasi.';}
        elseif($awal==='diproses'&&$a==='berkas_tolak'){$alasan=trim($post['alasan']??'');if(!$alasan)throw new RuntimeException('Alasan penolakan wajib diisi.');$st='ditolak';$detail="Berkas ditolak: $alasan\nSilakan ajukan ulang melalui Permohonan Perpanjangan Masa Aktif.";}
        elseif(in_array($awal,['menunggu_jadwal','perbaikan_dikirim'],true)&&$a==='jadwal'){
            $t=$post['tanggal_verifikasi']??[];$n=$post['petugas_verifikasi']??[];
            if(!is_array($t)||!count($t)||count($t)>366||!is_array($n)||count($n)!==4)throw new RuntimeException('Isi minimal satu tanggal dan empat nama petugas.');
            foreach($t as $v)if(!epic_tanggal_valid($v))throw new RuntimeException('Tanggal tidak valid.');
            $t=array_values(array_unique($t));sort($t);$n=array_map('trim',$n);
            foreach($n as $v)if(!$v||mb_strlen($v)>200)throw new RuntimeException('Empat nama petugas wajib diisi.');
            $jadwal=json_encode($t,JSON_UNESCAPED_UNICODE);$petugas=json_encode($n,JSON_UNESCAPED_UNICODE);$st='menunggu_verifikasi';
            $detail=($awal==='perbaikan_dikirim'?'Berkas perbaikan telah diperiksa. Jadwal verifikasi ulang melalui Zoom.':'Jadwal verifikasi telah ditetapkan.')."\nTanggal: ".implode(', ',$t)."\nPetugas: ".implode(', ',$n);
        }elseif(($awal==='menunggu_verifikasi'&&$a==='hasil_tunda')||(in_array($awal,['ditunda','perbaikan_dikirim'],true)&&$a==='minta_perbaikan')){
            $catatan=trim($post['catatan']??'');if(!$catatan)throw new RuntimeException('Catatan kekurangan wajib diisi.');
            if($a==='minta_perbaikan'){$d=pp_docs($db,$id);if(($d?(int)$d[0]['putaran']:0)!==(int)($post['putaran_awal']??-1))throw new RuntimeException('Daftar perbaikan berubah. Muat ulang.');}
            $names=pp_new_docs($db,$id,$post['daftar_berkas']??'');$st='ditunda';
            $detail="Tidak memenuhi persyaratan; penerbitan izin ditunda.\nKekurangan: $catatan\nDokumen yang perlu dilengkapi:\n- ".implode("\n- ",$names)."\nSilakan lengkapi dan unggah melalui menu Permohonan & Update > Perpanjangan Masa Aktif di akun SI-EPIC (kode tracking ".pp_code($r)."). Jika ada yang membingungkan, hubungi Admin melalui ".epic_kontak_admin($db).". Ikuti verifikasi ulang melalui Zoom setelah berkas diperiksa.";
        }elseif(($awal==='menunggu_verifikasi'&&$a==='hasil_terbit')||($awal==='diterima'&&$a==='edit_izin'&&$file)){
            if($a==='hasil_terbit'){
                $nomor=trim($post['nomor_surat_izin']??'');$exp=$post['masa_kadaluarsa_izin']??'';
                if(!$nomor||mb_strlen($nomor)>100||!epic_tanggal_valid($exp)||$exp<date('Y-m-d')||($r['masa_akun']&&$exp<=$r['masa_akun']))throw new RuntimeException('Nomor izin dan tanggal baru wajib valid; masa berlaku harus lebih panjang dari izin sebelumnya dan belum kedaluwarsa.');
                if($r['status_aktif']==='menunggu_verifikasi')throw new RuntimeException('Akun masih menunggu verifikasi akun baru.');
            }
            $new=$file=pp_upload($files['file_izin_terbit']??null,['pdf'],30*1024*1024);$st='diterima';$alasan=null;
            if($a==='hasil_terbit'){
                $fid=(int)$r['id_fasyankes'];
                $dup=mysqli_prepare($db,"SELECT id_fasyankes FROM fasyankes WHERE TRIM(no_surat_izin)=? AND id_fasyankes<>? LIMIT 1");
                mysqli_stmt_bind_param($dup,'si',$nomor,$fid);mysqli_stmt_execute($dup);
                if(mysqli_fetch_assoc(mysqli_stmt_get_result($dup)))throw new RuntimeException('Nomor izin sudah terhubung ke fasyankes lain.');
                $s=mysqli_prepare($db,"UPDATE fasyankes SET no_surat_izin=?,masa_berlaku_izin=?,status_aktif=IF(status_aktif='menunggu_verifikasi',status_aktif,'aktif') WHERE id_fasyankes=?");
                mysqli_stmt_bind_param($s,'ssi',$nomor,$exp,$fid);mysqli_stmt_execute($s);
                // Preserve registered recovery email when the original permit number is replaced.
                $registered=trim((string)($r['email_akun']??''));
                if(filter_var($registered,FILTER_VALIDATE_EMAIL)&&strlen($registered)<=150){
                    $e=mysqli_prepare($db,"UPDATE fasyankes SET email=? WHERE id_fasyankes=? AND (email IS NULL OR TRIM(email)='')");
                    mysqli_stmt_bind_param($e,'si',$registered,$fid);mysqli_stmt_execute($e);
                }
                $cols=pp_columns($db,'fasyankes');if(isset($cols['masa_kadaluarsa_izin'])){$s=mysqli_prepare($db,"UPDATE fasyankes SET masa_kadaluarsa_izin=? WHERE id_fasyankes=?");mysqli_stmt_bind_param($s,'si',$exp,$fid);mysqli_stmt_execute($s);}
            }
            $detail=($a==='edit_izin'?'File izin diperbarui.':'Memenuhi persyaratan. Surat izin perpanjangan diterbitkan dan masa aktif akun diperbarui.')."\nNomor izin: $nomor\nBerlaku sampai: $exp\nUnduh izin melalui akun SI-EPIC.";
        }else throw new RuntimeException('Tindakan tidak sesuai tahapan.');
        $by=substr((string)($_SESSION['username']??'Admin'),0,100);
        $email=pp_email($r);
        $s=mysqli_prepare($db,"UPDATE permohonan_perpanjangan SET status_permohonan=?,alasan_penolakan=?,tanggal_verifikasi=?,petugas_verifikasi=?,catatan_verifikasi=?,nomor_surat_izin=?,masa_kadaluarsa_izin=?,file_izin_terbit=?,diproses_oleh=?,email_pemohon=? WHERE `$c`=?");
        mysqli_stmt_bind_param($s,'ssssssssssi',$st,$alasan,$jadwal,$petugas,$catatan,$nomor,$exp,$file,$by,$email,$id);mysqli_stmt_execute($s);
        $event=pp_event($db,$id,$st,$detail,$email);if(!mysqli_commit($db))throw new RuntimeException('Gagal menyimpan transaksi.');return $event;
    }catch(Throwable $e){mysqli_rollback($db);if($new)@unlink(pp_dir().'/'.$new);throw $e;}
}
function pp_repair($db,$owner,$post,$files){
    epic_cek_csrf();$owner=(int)$owner;if(($_SESSION['role']??'')!=='fasyankes'||$owner<=0||$owner!==(int)($_SESSION['id_user']??0))throw new RuntimeException('Akses ditolak.');$id=(int)($post['pp_id']??0);$c=pp_idcol($db);$new=[];mysqli_begin_transaction($db);
    try{
        $r=pp_row($db,$id,$owner,true);if(!$r||pp_status($r['status_permohonan'])!=='ditunda')throw new RuntimeException('Tidak ada permintaan perbaikan aktif.');
        $rows=pp_docs($db,$id);if(!$rows||(int)$rows[0]['putaran']!==(int)($post['putaran']??0))throw new RuntimeException('Daftar berkas berubah.');
        foreach($rows as $b){$bid=(int)$b['id_berkas'];if($b['file_tersimpan'])throw new RuntimeException('Berkas sudah dikirim.');
            $f=[];foreach(['name','tmp_name','error','size','type'] as $k)$f[$k]=$files[$k][$bid]??null;
            $new[]=$name=pp_upload($f,['pdf','jpg','jpeg','png']);$original=mb_substr(basename(str_replace('\\','/',$f['name'])),0,255);
            $s=mysqli_prepare($db,"UPDATE berkas_perbaikan_perpanjangan SET file_tersimpan=?,nama_file_asli=?,uploaded_at=NOW() WHERE id_berkas=? AND id_pengajuan=? AND file_tersimpan IS NULL");
            mysqli_stmt_bind_param($s,'ssii',$name,$original,$bid,$id);mysqli_stmt_execute($s);if(mysqli_stmt_affected_rows($s)!==1)throw new RuntimeException('Berkas sudah berubah.');
        }
        mysqli_query($db,"UPDATE permohonan_perpanjangan SET status_permohonan='perbaikan_dikirim' WHERE `$c`=$id");
        $event=pp_event($db,$id,'perbaikan_dikirim','Seluruh berkas perbaikan telah dikirim. Mohon menunggu pemeriksaan Admin dan jadwal verifikasi ulang melalui Zoom.',pp_email($r));if(!mysqli_commit($db))throw new RuntimeException('Gagal menyimpan transaksi.');return $event;
    }catch(Throwable $e){mysqli_rollback($db);foreach($new as $n)@unlink(pp_dir().'/'.$n);throw $e;}
}
function pp_mail($db,$event){
    $event=(int)$event;
    mysqli_query($db,"UPDATE riwayat_perpanjangan SET email_status='sending',email_waktu=NOW() WHERE id_riwayat=$event AND (email_status IN ('pending','failed') OR (email_status='sending' AND email_waktu<NOW()-INTERVAL 10 MINUTE))");
    if(!mysqli_affected_rows($db))return false;
    $h=mysqli_fetch_assoc(mysqli_query($db,"SELECT * FROM riwayat_perpanjangan WHERE id_riwayat=$event"));$r=pp_row($db,$h['id_pengajuan']);$ok=false;
    try{require_once __DIR__.'/mail_config.php';if($r&&filter_var($h['email_tujuan'],FILTER_VALIDATE_EMAIL)){
        $body='<div style="font-family:Arial"><h2>SI-EPIC — Perpanjangan Masa Aktif</h2><p>Yth. '.epic_h($r['nama_fasyankes']).'</p><p>Kode tracking: <b>'.epic_h(pp_code($r)).'</b></p><h3>'.epic_h(pp_label($h['status'])).'</h3><p>'.nl2br(epic_h($h['rincian'])).'</p><p>Masuk ke SI-EPIC &gt; Permohonan &amp; Update &gt; Perpanjangan Masa Aktif untuk melihat riwayat, mengunggah perbaikan atau mengunduh izin.</p></div>';
        $ok=kirimSmtpGmailSSL(SMTP_GMAIL_USER,SMTP_GMAIL_PASS,SMTP_SENDER_NAME,$h['email_tujuan'],'SI-EPIC | Perpanjangan | '.pp_label($h['status']).' | '.pp_code($r),$body);
    }}catch(Throwable $e){error_log('SI-EPIC: email perpanjangan gagal.');}
    $st=$ok?'sent':'failed';mysqli_query($db,"UPDATE riwayat_perpanjangan SET email_status='$st',email_waktu=NOW() WHERE id_riwayat=$event");return $ok;
}
function pp_wa($db,$id,$repair=false){
    try{$r=pp_row($db,$id);if(!$r)return false;require_once __DIR__.'/wa_fonnte.php';
        $msg=($repair?'*[BERKAS PERBAIKAN PERPANJANGAN TELAH DIUNGGAH]*':'*[PERMOHONAN PERPANJANGAN MASA AKTIF]*')."\n\nFasyankes: *".$r['nama_fasyankes']."*\nKode tracking: *".pp_code($r)."*\nWaktu: ".date('d M Y, H:i')." WITA\n\n".($repair?'Seluruh berkas perbaikan telah dikirim. Mohon periksa sebelum verifikasi ulang melalui Zoom.':'Mohon periksa berkas pengajuan.')."\nDashboard Admin > Permohonan & Update > Perpanjangan Masa Aktif.";
        return kirimNotifWAGrup($msg);
    }catch(Throwable $e){error_log('SI-EPIC: WA perpanjangan gagal.');return false;}
}
function pp_period($g){
    $p=$g['periode']??'semua';$now=date('Y-m-d');$a=$b='';
    switch($p){case 'hari':$a=$b=$now;break;case 'bulan':$a=date('Y-m-01');$b=date('Y-m-t');break;case 'tahun':$a=date('Y-01-01');$b=date('Y-12-31');break;case 'custom':$a=$g['mulai']??'';$b=$g['sampai']??'';if(!epic_tanggal_valid($a)||!epic_tanggal_valid($b)||$a>$b)throw new RuntimeException('Rentang tanggal tidak valid.');break;default:$p='semua';}
    return [$p,$a,$b];
}
function pp_list($db,$period,$owner=0){
    $c=pp_idcol($db);$owner=(int)$owner;[$p,$a,$b]=$period;
    $where=$owner?" WHERE f.id_user=$owner":' WHERE 1=1';
    if($a){$where.=" AND p.created_at >= '$a 00:00:00' AND p.created_at <= '$b 23:59:59.999999'";}
    return mysqli_fetch_all(mysqli_query($db,"SELECT p.*,p.`$c` AS pp_id,f.nama_fasyankes,f.email AS email_akun,f.masa_berlaku_izin AS masa_akun FROM permohonan_perpanjangan p JOIN fasyankes f ON p.id_fasyankes=f.id_fasyankes JOIN users u ON f.id_user=u.id_user $where ORDER BY p.created_at DESC,p.`$c` DESC"),MYSQLI_ASSOC);
}
function pp_file_links($id,$type,$name,$bid=0){
    if(!$name)return '—';
    $url='../berkas_perpanjangan.php?id='.(int)$id.'&jenis='.rawurlencode($type).($bid?'&berkas='.(int)$bid:'');
    $view=in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),['pdf','jpg','jpeg','png'],true);
    return ($view?'<a class="btn-aksi" href="'.epic_h($url.'&mode=lihat').'" target="_blank" rel="noopener">Lihat</a> ':'').'<a class="btn-aksi" href="'.epic_h($url).'">Unduh</a>';
}
