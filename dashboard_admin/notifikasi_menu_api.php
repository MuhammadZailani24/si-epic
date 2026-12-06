<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
$role=$_SESSION['role']??'';
if (!in_array($role,['admin','super_admin','arsiparis'],true)) {
    http_response_code(403);
    echo json_encode(['error'=>'Akses ditolak.']);
    exit;
}
session_write_close();
try {
    require __DIR__.'/../config/koneksi.php';
    require_once __DIR__.'/notifikasi_menu.php';
    echo json_encode(epic_notifikasi_menu($koneksi,$role));
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error'=>'Notifikasi tidak tersedia sementara.']);
}
