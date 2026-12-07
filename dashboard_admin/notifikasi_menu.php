<?php
// Hanya data yang masih menunggu tindakan; tidak mengubah data database.
function epic_hitung_pending_menu($db,$sql) {
    try {
        $q=mysqli_query($db,$sql);
        if (!$q) return null;
        $row=mysqli_fetch_assoc($q);
        mysqli_free_result($q);
        return max(0,(int)($row['total']??0));
    } catch (Throwable $e) {
        return null;
    }
}

function epic_notifikasi_menu($db,$role) {
    if (!in_array($role,['admin','super_admin','arsiparis'],true)) return [];
    $update=epic_hitung_pending_menu($db,"
        SELECT COUNT(*) AS total FROM update_data_fasyankes u
        INNER JOIN fasyankes f ON u.id_fasyankes=f.id_fasyankes
        INNER JOIN users usr ON f.id_user=usr.id_user
        WHERE u.status_verifikasi='menunggu'");
    $perpanjangan=epic_hitung_pending_menu($db,"
        SELECT COUNT(*) AS total FROM permohonan_perpanjangan p
        INNER JOIN fasyankes f ON p.id_fasyankes=f.id_fasyankes
        INNER JOIN users usr ON f.id_user=usr.id_user
        WHERE LOWER(TRIM(COALESCE(p.status_permohonan,''))) IN ('','menunggu','pending','diproses','menunggu_jadwal','menunggu_verifikasi','perbaikan_dikirim')");
    $counts=['permohonan'=>($update===null && $perpanjangan===null)?null:($update??0)+($perpanjangan??0)];
    if ($role!=='arsiparis') {
        $counts['izin_baru']=epic_hitung_pending_menu($db,"
            SELECT COUNT(*) AS total FROM pengajuan_izin_baru
            WHERE status_pengajuan IN ('diproses','menunggu_jadwal','menunggu_verifikasi','perbaikan_dikirim')");
    }
    if ($role==='super_admin') {
        $counts['atur_pengguna']=epic_hitung_pending_menu($db,"
            SELECT COUNT(*) AS total FROM fasyankes f
            INNER JOIN users u ON f.id_user=u.id_user
            WHERE f.status_aktif='menunggu_verifikasi' AND u.role='fasyankes'");
    }
    return $counts;
}

function epic_badge_menu($key,$count) {
    $n=max(0,(int)$count);
    $label=$n.' pengajuan menunggu tindakan';
    return '<span class="menu-notif-badge" data-menu-notif="'.htmlspecialchars($key,ENT_QUOTES,'UTF-8').'"'
        .($n===0?' hidden':'').' title="'.$label.'" aria-label="'.$label.'" aria-live="polite">'
        .$n.'</span>';
}
