<?php
// Setiap permintaan perbaikan mempunyai putaran tersendiri. Berkas lama tidak ditimpa.
function epic_berkas_perbaikan($db,$id,$semua=false) {
    $id=(int)$id;
    $filter=$semua?'':" AND putaran=(SELECT MAX(putaran) FROM izin_berkas_perbaikan WHERE id_pengajuan=$id)";
    return mysqli_fetch_all(mysqli_query($db,"SELECT * FROM izin_berkas_perbaikan WHERE id_pengajuan=$id$filter ORDER BY putaran DESC,id_berkas ASC"),MYSQLI_ASSOC);
}
function epic_daftar_kekurangan($raw) {
    if (!is_string($raw)) throw new RuntimeException('Daftar dokumen tidak valid.');
    $rows=preg_split('/\R/u',trim($raw));
    $rows=array_values(array_unique(array_filter(array_map('trim',$rows),function($s){return $s!=='';})));
    if (count($rows)<1 || count($rows)>10) throw new RuntimeException('Masukkan 1 hingga 10 nama berkas, satu baris untuk setiap berkas.');
    foreach ($rows as $row) if (mb_strlen($row)>200) throw new RuntimeException('Nama berkas maksimal 200 karakter per baris.');
    return $rows;
}
function epic_buka_perbaikan($db,$id,$raw) {
    // Pemanggil wajib memegang lock baris pengajuan dan transaksi.
    $nama=epic_daftar_kekurangan($raw);
    $id=(int)$id;
    $row=mysqli_fetch_assoc(mysqli_query($db,"SELECT COALESCE(MAX(putaran),0) AS putaran FROM izin_berkas_perbaikan WHERE id_pengajuan=$id"));
    $putaran=(int)$row['putaran']+1;
    $s=mysqli_prepare($db,"INSERT INTO izin_berkas_perbaikan (id_pengajuan,putaran,nama_berkas) VALUES (?,?,?)");
    foreach ($nama as $n) {
        mysqli_stmt_bind_param($s,'iis',$id,$putaran,$n);
        if(!mysqli_stmt_execute($s)) throw new RuntimeException('Gagal menyimpan daftar berkas.');
    }
    return $nama;
}
function epic_dir_perbaikan() { return __DIR__.'/../uploads/izin_perbaikan'; }
function epic_simpan_file_perbaikan($f) {
    if (!is_array($f) || ($f['error']??null)!==UPLOAD_ERR_OK) throw new RuntimeException('Setiap berkas wajib diunggah.');
    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png'],true)){
        $info=@getimagesize($f['tmp_name']);
        $tipe=$ext==='png'?IMAGETYPE_PNG:IMAGETYPE_JPEG;
        if(!$info||$info[2]!==$tipe) throw new RuntimeException('File gambar tidak valid.');
    }
    // Nama acak dan hanya ekstensi yang diizinkan, di folder terlindungi.
    return epic_upload($f,['pdf','jpg','jpeg','png'],epic_dir_perbaikan(),10*1024*1024);
}
function epic_kirim_perbaikan($db,$resi,$email,$putaran,$files) {
    epic_cek_csrf();
    if (!is_string($resi)||!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Masukkan email yang digunakan ketika mengajukan izin.');
    $new=[]; mysqli_begin_transaction($db);
    try {
        $s=mysqli_prepare($db,"SELECT * FROM pengajuan_izin_baru WHERE kode_tracking=? FOR UPDATE");
        mysqli_stmt_bind_param($s,'s',$resi); mysqli_stmt_execute($s);
        $r=mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        if(!$r||!hash_equals(strtolower(trim($r['kontak'])),strtolower(trim($email)))) throw new RuntimeException('Kode tracking atau email tidak sesuai.');
        if($r['status_pengajuan']!=='ditunda') throw new RuntimeException('Pengajuan ini tidak lagi menunggu unggahan perbaikan.');
        $id=(int)$r['id_pengajuan']; $rows=epic_berkas_perbaikan($db,$id);
        if(!$rows||(int)$rows[0]['putaran']!==(int)$putaran) throw new RuntimeException('Daftar berkas telah berubah. Muat ulang halaman.');
        foreach($rows as $b) {
            if($b['file_tersimpan']) throw new RuntimeException('Berkas pada putaran ini sudah dikirim.');
            $bid=(int)$b['id_berkas'];
            $f=[];
            foreach(['name','tmp_name','error','size','type'] as $k) $f[$k]=$files[$k][$bid]??null;
            $stored=epic_simpan_file_perbaikan($f); $new[]=$stored;
            $original=mb_substr(basename(str_replace('\\','/',$f['name'])),0,255);
            $s=mysqli_prepare($db,"UPDATE izin_berkas_perbaikan SET file_tersimpan=?,nama_file_asli=?,uploaded_at=NOW() WHERE id_berkas=? AND id_pengajuan=? AND file_tersimpan IS NULL");
            mysqli_stmt_bind_param($s,'ssii',$stored,$original,$bid,$id);
            if(!mysqli_stmt_execute($s)||mysqli_stmt_affected_rows($s)!==1) throw new RuntimeException('Gagal menyimpan berkas. Coba kembali.');
        }
        $status='perbaikan_dikirim';
        if(!mysqli_query($db,"UPDATE pengajuan_izin_baru SET status_pengajuan='perbaikan_dikirim' WHERE id_pengajuan=$id AND status_pengajuan='ditunda'")||mysqli_affected_rows($db)!==1) throw new RuntimeException('Status pengajuan berubah.');
        $event=epic_riwayat($db,$id,$status,"Seluruh berkas perbaikan telah dikirim melalui kode tracking.\nBerkas: ".implode(', ',array_column($rows,'nama_berkas'))."\nMohon menunggu pemeriksaan Admin dan jadwal verifikasi ulang melalui Zoom.",$r['kontak']);
        if(!mysqli_commit($db)) throw new RuntimeException('Gagal menyimpan transaksi.');
        return $event;
    } catch(Throwable $e) {
        mysqli_rollback($db);
        foreach($new as $name) @unlink(epic_dir_perbaikan().'/'.$name);
        throw $e;
    }
}

// Notifikasi WA hanya untuk riwayat unggahan yang sudah berhasil di-commit.
function epic_notif_wa_perbaikan($db,$event) {
    $event=(int)$event;
    if($event<=0) return false;
    $s=mysqli_prepare($db,"SELECT p.nama_instansi,p.kode_tracking,h.created_at
        FROM riwayat_izin_baru h
        INNER JOIN pengajuan_izin_baru p ON p.id_pengajuan=h.id_pengajuan
        WHERE h.id_riwayat=? AND h.status='perbaikan_dikirim'");
    mysqli_stmt_bind_param($s,'i',$event);
    if(!mysqli_stmt_execute($s)) return false;
    $r=mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);
    if(!$r) return false;

    $waConfig=__DIR__.'/wa_fonnte.php';
    if(!is_file($waConfig)) return false;
    require_once $waConfig;
    if(!function_exists('kirimNotifWAGrup')) return false;

    $klinik=trim(preg_replace('/\s+/u',' ',(string)$r['nama_instansi'])) ?: '-';
    $kode=trim((string)$r['kode_tracking']);
    $waktu=date('d M Y, H:i',strtotime($r['created_at'])).' WITA';
    $pesan="*[BERKAS PERBAIKAN IZIN TELAH DIUNGGAH]*\n\n"
        ."Nama Fasyankes/Klinik: *{$klinik}*\n"
        ."Kode Tracking: *{$kode}*\n"
        ."Waktu Pengiriman: {$waktu}\n\n"
        ."Klinik yang sebelumnya belum memenuhi persyaratan telah mengirim seluruh berkas perbaikan yang diminta.\n"
        ."*Status: Berkas Perbaikan Terkirim – Menunggu Pemeriksaan Admin.*\n\n"
        ."Mohon petugas memeriksa berkas pada Dashboard Admin > Pengajuan Izin Baru > Periksa Berkas Perbaikan, sebelum menjadwalkan verifikasi ulang melalui Zoom.";
    $respons=kirimNotifWAGrup($pesan);
    // Fonnte dapat mengembalikan respons HTTP yang berisi status false.
    if(!is_string($respons)||$respons==='') return false;
    $hasil=json_decode($respons,true);
    return is_array($hasil)&&in_array($hasil['status']??false,[true,1,'true','1'],true);
}
