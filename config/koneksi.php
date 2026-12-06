<?php
// Set zona waktu default ke WITA (Kalimantan Selatan)
date_default_timezone_set('Asia/Makassar');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_siepic";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");
mysqli_query($koneksi, "SET time_zone = '+08:00'");

// Auto-patch: Pastikan kolom role pada tabel users mendukung role 'arsiparis'
$cek_role_col = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'role'");
if ($cek_role_col && mysqli_num_rows($cek_role_col) > 0) {
    $col_info = mysqli_fetch_assoc($cek_role_col);
    if (stripos($col_info['Type'], 'arsiparis') === false && stripos($col_info['Type'], 'enum') !== false) {
        mysqli_query($koneksi, "ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','admin','arsiparis','fasyankes') NOT NULL DEFAULT 'fasyankes'");
    }
}
require_once __DIR__ . "/patch_izin.php";
epic_patch_izin($koneksi);
require_once __DIR__ . "/izin_helpers.php";
?>