<?php
// SI-EPIC V8: penyimpanan atomik akun + profil, kompatibel schema NAS lama.
require_once __DIR__.'/izin_helpers.php';

class EpicAkunException extends RuntimeException {
    private $reason;
    public function __construct($message, $reason='validation') {
        parent::__construct($message);
        $this->reason=$reason;
    }
    public function reason(){return $this->reason;}
}
function epic_akun_query($db,$sql) {
    $r=mysqli_query($db,$sql);
    if($r===false) throw new RuntimeException('Query akun gagal ('.mysqli_errno($db).').');
    return $r;
}
function epic_akun_columns($db,$table) {
    if(!in_array($table,['users','fasyankes'],true)) throw new LogicException('Tabel tidak diizinkan.');
    $q=epic_akun_query($db,"SHOW COLUMNS FROM `$table`");
    $cols=[];
    while($r=mysqli_fetch_assoc($q)) $cols[$r['Field']]=$r;
    mysqli_free_result($q);
    return $cols;
}
function epic_akun_schema($db) {
    // Pada schema asli, kedua kolom tanggal sudah tersedia: tidak menjalankan ALTER.
    // Hanya untuk instalasi lama tanpa kolom modern, patch aditif sebelum transaksi.
    $f=epic_akun_columns($db,'fasyankes');
    if(!isset($f['masa_berlaku_izin']) || !isset($f['email'])) {
        $lock=mysqli_fetch_row(epic_akun_query($db,"SELECT GET_LOCK('siepic_akun_schema_v8',15)"));
        if((int)($lock[0]??0)!==1) throw new EpicAkunException('Pembaruan struktur sedang berjalan. Silakan coba lagi.');
        try {
            $f=epic_akun_columns($db,'fasyankes');
            if(!isset($f['masa_berlaku_izin'])) {
                epic_akun_query($db,"ALTER TABLE fasyankes ADD COLUMN masa_berlaku_izin DATE NULL");
                if(isset($f['masa_kadaluarsa_izin'])) {
                    epic_akun_query($db,"UPDATE fasyankes SET masa_berlaku_izin=masa_kadaluarsa_izin WHERE masa_berlaku_izin IS NULL AND masa_kadaluarsa_izin >= '1000-01-01'");
                }
            }
            if(!isset($f['email'])) epic_akun_query($db,"ALTER TABLE fasyankes ADD COLUMN email VARCHAR(150) NULL");
            $f=epic_akun_columns($db,'fasyankes');
        } finally { epic_akun_query($db,"SELECT RELEASE_LOCK('siepic_akun_schema_v8')"); }
    }
    return $f;
}
function epic_akun_limit($col,$fallback) {
    return preg_match('/^(?:var)?char\((\d+)\)/i',$col['Type']??'',$m) ? (int)$m[1] : $fallback;
}
function epic_akun_length($s) {
    return function_exists('mb_strlen')?mb_strlen($s,'UTF-8'):strlen($s);
}
function epic_akun_post($a,$k) {
    if(!isset($a[$k])) return '';
    if(!is_string($a[$k]) && !is_int($a[$k])) throw new EpicAkunException('Data formulir tidak valid.');
    return trim((string)$a[$k]);
}
function epic_akun_stmt($db,$sql,$types,$values) {
    $s=mysqli_prepare($db,$sql);
    if(!$s) throw new RuntimeException('Persiapan query akun gagal ('.mysqli_errno($db).').');
    try {
        if($types!=='' && !mysqli_stmt_bind_param($s,$types,...$values)) throw new RuntimeException('Parameter query akun gagal.');
        if(!mysqli_stmt_execute($s)) throw new RuntimeException('Penyimpanan akun gagal ('.mysqli_stmt_errno($s).').');
        return $s;
    } catch(Throwable $e) { mysqli_stmt_close($s); throw $e; }
}
function epic_akun_row($db,$sql,$types,$values) {
    $s=epic_akun_stmt($db,$sql,$types,$values);
    try {
        $r=mysqli_stmt_get_result($s);
        if(!$r) throw new RuntimeException('Pembacaan akun gagal.');
        return mysqli_fetch_assoc($r)?:null;
    } finally {mysqli_stmt_close($s);}
}
function epic_akun_exec($db,$sql,$types,$values) {
    $s=epic_akun_stmt($db,$sql,$types,$values);
    $id=(int)mysqli_stmt_insert_id($s);
    mysqli_stmt_close($s);
    return $id;
}
function epic_akun_transactional($db) {
    $q=epic_akun_query($db,"SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','fasyankes')");
    $engines=[];
    while($r=mysqli_fetch_assoc($q)) $engines[strtolower($r['TABLE_NAME'])]=strtolower($r['ENGINE']??'');
    mysqli_free_result($q);
    if(($engines['users']??'')!=='innodb'||($engines['fasyankes']??'')!=='innodb')
        throw new EpicAkunException('Penyimpanan dibatalkan: tabel akun dan profil harus menggunakan InnoDB. Hubungi pengelola server.','engine');
}
// mode 'manual' atau 'mandiri'; pemulihan hanya diizinkan untuk superadmin yang mengonfirmasi.
function epic_akun_buat($db,$data,$mode,$actor='',$recover=false) {
    if(!in_array($mode,['manual','mandiri'],true)) throw new LogicException('Mode akun tidak valid.');
    if($mode==='manual' && ($_SESSION['role']??'')!=='super_admin')
        throw new EpicAkunException('Akses tidak diizinkan.');
    if($mode!=='manual') $recover=false;

    $username=epic_akun_post($data,'username');
    $raw=$data['password']??'';
    $nama=epic_akun_post($data,'nama_fasyankes');
    $pimpinan=epic_akun_post($data,'nama_pimpinan');
    $email=epic_akun_post($data,'email');
    $nomor=epic_akun_post($data,'no_surat_izin');
    $tgl=epic_akun_post($data,'masa_berlaku_izin');
    $kab=filter_var($data['id_kabupaten']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($username===''||!is_string($raw)||$raw===''||strpos($raw,"\0")!==false||strlen($raw)>72||$nama===''||!$kab)
        throw new EpicAkunException('Isi username, password (maksimal 72 byte), nama klinik, dan wilayah dengan benar.');
    if($mode==='mandiri'&&($pimpinan===''||$nomor==='')) throw new EpicAkunException('Nama pimpinan dan nomor izin wajib diisi.');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new EpicAkunException('Email klinik tidak valid.');
    if(!epic_tanggal_valid($tgl)||$tgl<'1000-01-01') throw new EpicAkunException('Tanggal masa berlaku izin tidak valid.','date');

    $f=epic_akun_schema($db);
    $u=epic_akun_columns($db,'users');
    foreach([[$username,$u['username']??[],50,'Username'],[$nama,$f['nama_fasyankes']??[],150,'Nama klinik'],[$pimpinan,$f['nama_pimpinan']??[],150,'Nama pimpinan'],[$email,$f['email']??[],150,'Email'],[$nomor,$f['no_surat_izin']??[],100,'Nomor izin']] as $field) {
        if(epic_akun_length($field[0])>epic_akun_limit($field[1],$field[2])) throw new EpicAkunException($field[3].' terlalu panjang.');
    }
    epic_akun_transactional($db);
    $status=$mode==='mandiri'?'menunggu_verifikasi':(epic_izin_habis($tgl)?epic_status_nonaktif($db):'aktif');
    $hash=password_hash($raw,PASSWORD_DEFAULT);
    if(!is_string($hash)||$hash==='') throw new RuntimeException('Pembuatan hash password gagal.');
    if(!mysqli_begin_transaction($db)) throw new RuntimeException('Transaksi akun gagal dimulai.');
    try {
        $wilayah=epic_akun_row($db,"SELECT id_kabupaten FROM kabupaten_kota WHERE id_kabupaten=? LIMIT 1",'i',[$kab]);
        if(!$wilayah) throw new EpicAkunException('Kabupaten/kota tidak ditemukan.');
        $existing=epic_akun_row($db,"SELECT id_user,role,status_akun FROM users WHERE username=? FOR UPDATE",'s',[$username]);
        $recovered=false;
        if($existing) {
            $id=(int)$existing['id_user'];
            $profile=epic_akun_row($db,"SELECT id_fasyankes FROM fasyankes WHERE id_user=? LIMIT 1 FOR UPDATE",'i',[$id]);
            $canRecover=$mode==='manual'&&$existing['role']==='fasyankes'&&$existing['status_akun']==='aktif'&&!$profile;
            if(!$canRecover) throw new EpicAkunException('Username sudah digunakan akun lain. Tidak ada akun yang diubah.','duplicate');
            if(!$recover) throw new EpicAkunException('Username sudah tercatat tanpa profil klinik. Pastikan ini akun yang gagal dibuat, lalu centang konfirmasi pemulihan dan kirim ulang.','orphan');
            // Tidak menghapus atau membuat username baru. Pembaruan password juga ditransaksikan.
            epic_akun_exec($db,"UPDATE users SET password=? WHERE id_user=? AND role='fasyankes'",'si',[$hash,$id]);
            $recovered=true;
        } else {
            $uc=['username','password','role','status_akun'];$uv=[$username,$hash,'fasyankes','aktif'];
            if($mode==='manual'&&isset($u['dibuat_oleh'])) {$uc[]='dibuat_oleh';$uv[]=$actor;}
            $id=epic_akun_exec($db,"INSERT INTO users (`".implode('`,`',$uc)."`) VALUES (".implode(',',array_fill(0,count($uc),'?')).")",str_repeat('s',count($uv)),$uv);
            if($id<=0) throw new RuntimeException('ID akun baru tidak tersedia.');
        }
        $fc=['id_user','id_kabupaten','nama_fasyankes','nama_pimpinan','email','no_surat_izin','masa_berlaku_izin','status_aktif'];
        $fv=[$id,$kab,$nama,$pimpinan,$email,$nomor,$tgl,$status];$ft='iissssss';
        // Kolom lama NAS NOT NULL tanpa DEFAULT harus SELALU diisi jika tersedia.
        if(isset($f['masa_kadaluarsa_izin'])) {$fc[]='masa_kadaluarsa_izin';$fv[]=$tgl;$ft.='s';}
        if($mode==='manual'&&isset($f['dibuat_oleh'])) {$fc[]='dibuat_oleh';$fv[]=$actor;$ft.='s';}
        epic_akun_exec($db,"INSERT INTO fasyankes (`".implode('`,`',$fc)."`) VALUES (".implode(',',array_fill(0,count($fc),'?')).")",$ft,$fv);
        if(!mysqli_commit($db)) throw new RuntimeException('Commit akun gagal.');
        return ['id_user'=>$id,'recovered'=>$recovered];
    } catch(Throwable $e) {
        try { mysqli_rollback($db); } catch(Throwable $ignored) {}
        if($e instanceof mysqli_sql_exception && (int)$e->getCode()===1062)
            throw new EpicAkunException('Username sudah digunakan. Silakan periksa daftar akun.','duplicate');
        throw $e;
    }
}
