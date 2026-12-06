<?php
session_start();
if(!in_array($_SESSION['role']??'', ['admin','super_admin'],true)){http_response_code(403);exit('Akses ditolak.');}
require __DIR__.'/../config/koneksi.php';
require_once __DIR__.'/../config/izin_perbaikan.php';
$id=(int)($_GET['id']??0);
$r=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT file_tersimpan,nama_file_asli FROM izin_berkas_perbaikan WHERE id_berkas=$id"));
if(!$r||empty($r['file_tersimpan'])){http_response_code(404);exit('Berkas tidak ditemukan.');}
$file=epic_dir_perbaikan().'/'.basename($r['file_tersimpan']);
if(!is_file($file)){http_response_code(404);exit('Berkas tidak ditemukan.');}
// Pratinjau hanya untuk format unggahan yang diizinkan. Mode bawaan tetap unduh.
$lihat=($_GET['mode']??'')==='lihat';
$mime='application/octet-stream';
if($lihat){
    $ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));
    if($ext==='pdf' && @file_get_contents($file,false,null,0,5)==='%PDF-'){
        $mime='application/pdf';
    } elseif(in_array($ext,['jpg','jpeg','png'],true)){
        $info=@getimagesize($file);
        $tipe=$ext==='png'?IMAGETYPE_PNG:IMAGETYPE_JPEG;
        if($info && $info[2]===$tipe) $mime=$ext==='png'?'image/png':'image/jpeg';
    }
    if($mime==='application/octet-stream'){
        http_response_code(415);
        exit('Berkas tidak dapat dipratinjau. Gunakan tombol Unduh Berkas.');
    }
}
// Jangan mengunci sesi admin selama browser membaca/menyimpan dokumen.
session_write_close();
header('Content-Type: '.$mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header("Content-Disposition: ".($lihat?'inline':'attachment')."; filename*=UTF-8''".rawurlencode($r['nama_file_asli']?:basename($file)));
header('Content-Length: '.filesize($file));
readfile($file);
exit;
