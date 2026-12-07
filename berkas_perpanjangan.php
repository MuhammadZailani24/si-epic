<?php
session_start();
$role=$_SESSION['role']??'';
if(!in_array($role,['admin','super_admin','arsiparis','fasyankes'],true)||empty($_SESSION['id_user'])){http_response_code(403);exit('Akses ditolak.');}
require __DIR__.'/config/koneksi.php';require_once __DIR__.'/config/perpanjangan.php';pp_patch($koneksi);
$owner=$role==='fasyankes'?(int)$_SESSION['id_user']:0;
$id=(int)($_GET['id']??0);$r=pp_row($koneksi,$id,$owner);
if(!$r){http_response_code(404);exit('Berkas tidak ditemukan.');}
$type=$_GET['jenis']??'';$name='';$original='';$legacy=false;
if(in_array($type,['file_surat','file_lampiran','file_izin_terbit'],true)){
    $name=$r[$type]??'';$legacy=$type!=='file_izin_terbit';
}elseif($type==='perbaikan'){
    $bid=(int)($_GET['berkas']??0);$b=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM berkas_perbaikan_perpanjangan WHERE id_berkas=$bid AND id_pengajuan=$id"));
    $name=$b['file_tersimpan']??'';$original=$b['nama_file_asli']??'';
}
if(!$name||basename($name)!==$name){http_response_code(404);exit('Berkas tidak ditemukan.');}
$file=pp_dir().'/'.$name;
if(!is_file($file)&&$legacy)$file=__DIR__.'/uploads/permohonan/'.$name;
if(!is_file($file)){http_response_code(404);exit('Berkas tidak ditemukan.');}
$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));$mime='application/octet-stream';$view=($_GET['mode']??'')==='lihat';
if($ext==='pdf'&&@file_get_contents($file,false,null,0,5)==='%PDF-')$mime='application/pdf';
elseif(in_array($ext,['jpg','jpeg','png'],true)){$i=@getimagesize($file);if($i&&$i[2]===($ext==='png'?IMAGETYPE_PNG:IMAGETYPE_JPEG))$mime=$ext==='png'?'image/png':'image/jpeg';}
if($view&&$mime==='application/octet-stream'){http_response_code(415);exit('Gunakan tombol Unduh untuk format ini.');}
session_write_close();
header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');
header("Content-Disposition: ".($view?'inline':'attachment')."; filename*=UTF-8''".rawurlencode($original?:$name));
header('Content-Length: '.filesize($file));readfile($file);
