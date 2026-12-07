<?php
function epic_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function epic_izin_habis($tgl, $hari = null) {
    return !empty($tgl) && $tgl !== '0000-00-00' && $tgl < ($hari ?? date('Y-m-d'));
}
function epic_tanggal_valid($tgl) {
    return is_string($tgl) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tgl) && checkdate((int)substr($tgl,5,2),(int)substr($tgl,8,2),(int)substr($tgl,0,4));
}
function epic_status_izin($s) {
    return [
        'diproses'=>'Menunggu Pemeriksaan Berkas',
        'menunggu_jadwal'=>'Menunggu Jadwal Verifikasi',
        'menunggu_verifikasi'=>'Menunggu Proses Verifikasi',
        'diterima'=>'Memenuhi Persyaratan – Izin Diterbitkan',
        'ditolak'=>'Berkas Ditolak',
        'ditunda'=>'Tidak Memenuhi Persyaratan – Penerbitan Izin Ditunda',
        'perbaikan_dikirim'=>'Berkas Perbaikan Terkirim – Menunggu Pemeriksaan Admin'
    ][$s] ?? $s;
}
function epic_csrf() {
    if (empty($_SESSION['epic_csrf'])) $_SESSION['epic_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['epic_csrf'];
}
function epic_cek_csrf() {
    if (!hash_equals(epic_csrf(), (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
}
function epic_admin() {
    if (!in_array($_SESSION['role'] ?? '', ['admin','super_admin'], true)) throw new RuntimeException('Akses tidak diizinkan.');
}
function epic_upload($f, $exts, $dir, $limit = 10485760) {
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] <= 0 || $f['size'] > $limit) throw new RuntimeException('File gagal diunggah atau melebihi batas ukuran.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext,$exts,true)) throw new RuntimeException('Format file tidak diizinkan.');
    if ($ext === 'pdf' && file_get_contents($f['tmp_name'],false,null,0,5) !== '%PDF-') throw new RuntimeException('File PDF tidak valid.');
    if (!is_dir($dir) && !mkdir($dir,0755,true)) throw new RuntimeException('Folder upload tidak tersedia.');
    $name = bin2hex(random_bytes(12)).'_' . substr(preg_replace('/[^a-zA-Z0-9_-]/','_',pathinfo($f['name'],PATHINFO_FILENAME)),0,100) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir.'/'.$name)) throw new RuntimeException('Gagal menyimpan file.');
    return $name;
}
function epic_riwayat($db,$id,$status,$detail,$email) {
    $s = mysqli_prepare($db,"INSERT INTO riwayat_izin_baru (id_pengajuan,status,rincian,email_tujuan) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($s,'isss',$id,$status,$detail,$email);
    mysqli_stmt_execute($s);
    return mysqli_insert_id($db);
}
// Kontak WhatsApp WA 1 (Urusan Fasyankes) memakai sumber data yang sama dengan Beranda.
function epic_kontak_admin($db) {
    try {
        $q=mysqli_query($db,"SELECT whatsapp,telepon FROM pengaturan_kontak WHERE id_kontak=1");
        if ($q) {
            $kontak=mysqli_fetch_assoc($q)??[];
            mysqli_free_result($q);
            $wa=preg_replace('/\D+/','',(string)($kontak['whatsapp']??''));
            if (strlen($wa)>=7 && strlen($wa)<=15) return 'WhatsApp +'.$wa;
            $tel=trim((string)($kontak['telepon']??''));
            if (strlen(preg_replace('/\D+/','',$tel))>=7) return 'telepon '.$tel;
        }
    } catch (Throwable $e) {
        // Tetap berikan instruksi jika pengaturan kontak tidak tersedia.
    }
    return 'nomor Admin yang tercantum di Beranda SI-EPIC';
}
function epic_pesan_tindak_lanjut($db) {
    return 'Silakan lengkapi seluruh kekurangan persyaratan dan unggah dokumen perbaikan melalui kode tracking di Beranda SI-EPIC. Jika ada yang membingungkan, silakan hubungi Admin melalui '.epic_kontak_admin($db).' (kontak resmi pada Beranda aplikasi). Setelah dokumen diperiksa oleh Admin, ikuti jadwal verifikasi ulang melalui Zoom.';
}
function epic_kirim_riwayat($db,$id) {
    // Klaim pengiriman agar klik ganda tidak mengirim email yang sama.
    $id=(int)$id;
    mysqli_query($db,"UPDATE riwayat_izin_baru SET email_status='sending',email_waktu=NOW() WHERE id_riwayat=$id AND (email_status IN ('pending','failed') OR (email_status='sending' AND email_waktu < NOW()-INTERVAL 10 MINUTE))");
    if (!mysqli_affected_rows($db)) return false;
    $r=mysqli_fetch_assoc(mysqli_query($db,"SELECT h.*,p.kode_tracking,p.nama_instansi FROM riwayat_izin_baru h JOIN pengajuan_izin_baru p ON p.id_pengajuan=h.id_pengajuan WHERE h.id_riwayat=$id"));
    $ok=false;
    try {
        require_once __DIR__.'/mail_config.php';
        if (filter_var($r['email_tujuan'],FILTER_VALIDATE_EMAIL)) {
            $tindakLanjut=$r['status']==='ditunda'?'<div style="background:#fff7ed;border-left:4px solid #ea580c;padding:14px;margin:16px 0"><strong>Tindak lanjut yang wajib dilakukan</strong><p>'.epic_h(epic_pesan_tindak_lanjut($db)).'</p></div>':'';
            $body='<div style="font-family:Arial;max-width:620px;margin:auto"><h2 style="color:#0d9488">SI-EPIC BKK Banjarmasin</h2><p>Yth. '.epic_h($r['nama_instansi']).',</p><p>Kode tracking: <strong>'.epic_h($r['kode_tracking']).'</strong></p><h3>'.epic_h(epic_status_izin($r['status'])).'</h3><p>'.nl2br(epic_h($r['rincian'])).'</p>'.$tindakLanjut.'<p>Silakan masukkan kode tracking pada beranda SI-EPIC untuk melihat perkembangan dan mengunduh izin apabila telah diterbitkan.</p><p>Email otomatis sistem.</p></div>';
            $ok=kirimSmtpGmailSSL(SMTP_GMAIL_USER,SMTP_GMAIL_PASS,SMTP_SENDER_NAME,$r['email_tujuan'],'SI-EPIC | '.epic_status_izin($r['status']).' | '.$r['kode_tracking'],$body);
        }
    } catch (Throwable $e) { error_log('SI-EPIC: pengiriman email izin gagal.'); }
    $st=$ok?'sent':'failed';
    mysqli_query($db,"UPDATE riwayat_izin_baru SET email_status='$st',email_waktu=NOW() WHERE id_riwayat=$id");
    return $ok;
}

// Kompatibel dengan schema lama yang menggunakan tidak_aktif alih-alih nonaktif.
function epic_status_nonaktif($db) {
    $r=mysqli_fetch_assoc(mysqli_query($db,"SHOW COLUMNS FROM fasyankes LIKE 'status_aktif'"));
    return strpos(strtolower($r['Type']??''),"'tidak_aktif'")!==false && strpos(strtolower($r['Type']??''),"'nonaktif'")===false ? 'tidak_aktif' : 'nonaktif';
}
