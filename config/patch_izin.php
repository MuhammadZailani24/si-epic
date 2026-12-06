<?php
// Patch aditif, tanpa menghapus tabel maupun data lama.
function epic_patch_izin($db) {
    static $done = false;
    if ($done) return;
    $lock = mysqli_fetch_row(mysqli_query($db, "SELECT GET_LOCK('siepic_patch_izin_v2', 30)"));
    if ((int)$lock[0] !== 1) throw new RuntimeException('Auto-patch sedang berjalan. Silakan muat ulang.');
    try {
        $col = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM dokumen_publik LIKE 'urutan'"));
        if (!$col) mysqli_query($db, "ALTER TABLE dokumen_publik ADD urutan INT DEFAULT 0 AFTER kategori");
        $col = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM pengajuan_izin_baru LIKE 'status_pengajuan'"));
        if (strpos($col['Type'], 'perbaikan_dikirim') === false) {
            mysqli_query($db, "ALTER TABLE pengajuan_izin_baru MODIFY status_pengajuan ENUM('diproses','diterima','ditolak','menunggu_jadwal','menunggu_verifikasi','ditunda','perbaikan_dikirim') DEFAULT 'diproses'");
        }
        $col = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM pengajuan_izin_baru LIKE 'kontak'"));
        if ($col['Type'] === 'varchar(50)') mysqli_query($db, "ALTER TABLE pengajuan_izin_baru MODIFY kontak VARCHAR(254) NOT NULL");
        foreach (['tanggal_verifikasi'=>'TEXT NULL','petugas_verifikasi'=>'TEXT NULL','catatan_verifikasi'=>'TEXT NULL'] as $name=>$type) {
            if (!mysqli_num_rows(mysqli_query($db, "SHOW COLUMNS FROM pengajuan_izin_baru LIKE '$name'"))) {
                mysqli_query($db, "ALTER TABLE pengajuan_izin_baru ADD $name $type");
            }
        }
        mysqli_query($db, "CREATE TABLE IF NOT EXISTS riwayat_izin_baru (
            id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
            id_pengajuan INT NOT NULL,
            status VARCHAR(40) NOT NULL,
            rincian TEXT NOT NULL,
            email_tujuan VARCHAR(254) NOT NULL,
            email_status ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
            email_waktu DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (id_pengajuan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        mysqli_query($db, "CREATE TABLE IF NOT EXISTS izin_berkas_perbaikan (
            id_berkas INT AUTO_INCREMENT PRIMARY KEY,
            id_pengajuan INT NOT NULL,
            putaran INT NOT NULL,
            nama_berkas VARCHAR(200) NOT NULL,
            file_tersimpan VARCHAR(255) NULL,
            nama_file_asli VARCHAR(255) NULL,
            uploaded_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (id_pengajuan,putaran)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $done = true;
    } finally { mysqli_query($db, "SELECT RELEASE_LOCK('siepic_patch_izin_v2')"); }
}
