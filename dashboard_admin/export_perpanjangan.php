<?php
session_start();
if(!in_array($_SESSION['role']??'',['admin','super_admin','arsiparis'],true)||empty($_SESSION['id_user'])){http_response_code(403);exit('Akses ditolak.');}
require __DIR__.'/../config/koneksi.php';require_once __DIR__.'/../config/perpanjangan.php';require_once __DIR__.'/../config/perpanjangan_export.php';
try{pp_patch($koneksi);$period=pp_period($_GET);$rows=pp_report_rows(pp_list($koneksi,$period));}catch(Throwable $e){http_response_code(400);exit('Tidak dapat menyiapkan laporan. Periksa periode yang dipilih.');}
$label=$period[1]?'Periode: '.$period[1].' s.d. '.$period[2]:'Periode: Semua waktu';
$format=$_GET['format']??'';session_write_close();
if($format==='pdf'){$bytes=pp_pdf($rows,$label);$mime='application/pdf';}
elseif($format==='xlsx'){$bytes=pp_xlsx($rows,$label);$mime='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';}
else{http_response_code(400);exit('Format tidak valid.');}
header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, private');
header('Content-Disposition: attachment; filename="Perpanjangan_'.date('Ymd_His').'.'.$format.'"');header('Content-Length: '.strlen($bytes));echo $bytes;
