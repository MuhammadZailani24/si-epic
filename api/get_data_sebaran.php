<?php
header('Content-Type: application/json');
include __DIR__ . '/../config/koneksi.php';

// Helper normalisasi kunci nama kabupaten/kota agar cocok 100% dengan GeoJSON peta
function normalisasiKeyWilayah($nama_kabupaten) {
    $namaRaw = strtoupper(trim((string)$nama_kabupaten));
    $namaKey = str_replace(['KABUPATEN ', 'KOTA '], '', $namaRaw);
    $namaKey = preg_replace('/\s+/', ' ', trim($namaKey));

    if ($namaKey === 'BANJARBARU') {
        $namaKey = 'BANJAR BARU';
    } elseif ($namaKey === 'BARU' || $namaKey === 'KOTABARU') {
        $namaKey = 'KOTABARU';
    }
    return $namaKey;
}

// 1. Ambil daftar Fasyankes yang AKTIF SAJA per kabupaten/kota
$list_aktif_per_wilayah = [];
$q_aktif_list = mysqli_query($koneksi, "
    SELECT k.nama_kabupaten, f.nama_fasyankes, f.no_surat_izin
    FROM fasyankes f
    JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten
    LEFT JOIN users u ON f.id_user = u.id_user
    WHERE f.status_aktif = 'aktif'
      AND (u.status_akun = 'aktif' OR u.status_akun IS NULL)
    ORDER BY f.nama_fasyankes ASC
");

if ($q_aktif_list) {
    while ($fa = mysqli_fetch_assoc($q_aktif_list)) {
        $key = normalisasiKeyWilayah($fa['nama_kabupaten']);
        if (!isset($list_aktif_per_wilayah[$key])) {
            $list_aktif_per_wilayah[$key] = [];
        }
        $list_aktif_per_wilayah[$key][] = [
            'nama_fasyankes' => $fa['nama_fasyankes'],
            'no_surat_izin'  => $fa['no_surat_izin'] ?? ''
        ];
    }
}

// 2. Ambil data rekap jumlah AKTIF vs TIDAK AKTIF per kabupaten/kota
$query = mysqli_query($koneksi, "
    SELECT k.nama_kabupaten, 
           SUM(CASE WHEN f.status_aktif = 'aktif' AND (u.status_akun = 'aktif' OR u.status_akun IS NULL) THEN 1 ELSE 0 END) as total_aktif,
           SUM(CASE WHEN f.id_fasyankes IS NOT NULL AND (f.status_aktif != 'aktif' OR u.status_akun = 'dibekukan') THEN 1 ELSE 0 END) as total_tidak_aktif
    FROM kabupaten_kota k 
    LEFT JOIN fasyankes f ON k.id_kabupaten = f.id_kabupaten
    LEFT JOIN users u ON f.id_user = u.id_user 
    GROUP BY k.id_kabupaten, k.nama_kabupaten
");

$data_sebaran = [];
$total_aktif_all = 0;
$total_tidak_aktif_all = 0;
$total_semua = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $namaKey = normalisasiKeyWilayah($row['nama_kabupaten']);
    
    $aktif = (int)$row['total_aktif'];
    $tidak_aktif = (int)$row['total_tidak_aktif'];
    
    // Simpan jumlah beserta daftar nama Fasyankes yang AKTIF SAJA
    $data_sebaran[$namaKey] = [
        'aktif'       => $aktif,
        'tidak_aktif' => $tidak_aktif,
        'list_aktif'  => $list_aktif_per_wilayah[$namaKey] ?? []
    ];
    
    $total_aktif_all += $aktif;
    $total_tidak_aktif_all += $tidak_aktif;
    $total_semua += ($aktif + $tidak_aktif);
}

// Output JSON
echo json_encode([
    'status' => 'success',
    'stats' => [
        'total_terdaftar'   => $total_semua,
        'total_aktif'       => $total_aktif_all,
        'total_tidak_aktif' => $total_tidak_aktif_all
    ],
    'sebaran' => $data_sebaran
]);
exit;
?>