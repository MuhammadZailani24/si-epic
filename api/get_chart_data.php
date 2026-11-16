<?php
header('Content-Type: application/json');

// Perbaikan jalur include yang benar dari dalam folder api/
include __DIR__ . '/../config/koneksi.php';

// Cek keamanan jika koneksi gagal dimuat
if (!isset($koneksi)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Koneksi database gagal dimuat.'
    ]);
    exit;
}

// Mengambil data statistik fasyankes per status
$q_all = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM fasyankes");
$r_all = mysqli_fetch_assoc($q_all);

$q_akt = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM fasyankes WHERE status_aktif = 'aktif'");
$r_akt = mysqli_fetch_assoc($q_akt);

$total_reg = (int)$r_all['jml'];
$total_akt = (int)$r_akt['jml'];
$total_non = $total_reg - $total_akt;

// Kirim data dalam format JSON untuk dikonsumsi Chart.js
echo json_encode([
    'status' => 'success',
    'labels' => ['Total Terdaftar', 'Fasyankes Aktif', 'Fasyankes Tidak Aktif'],
    'data' => [$total_reg, $total_akt, $total_non]
]);
exit;
?>