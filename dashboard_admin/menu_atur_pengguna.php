<?php
if (!isset($_SESSION)) {
    session_start();
}
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";
$js_notif = ""; // Variabel untuk memicu pop-up JS

// =========================================================================
// AUTO-PATCH DATABASE: Tambah kolom verifikator, alasan blokir, & email klinik
// =========================================================================
$cek_col = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'masa_berlaku_izin'");
if(mysqli_num_rows($cek_col) == 0) {
    mysqli_query($koneksi, "ALTER TABLE fasyankes ADD masa_berlaku_izin DATE NULL AFTER no_surat_izin");
}

$cek_col_email = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'email'");
if(mysqli_num_rows($cek_col_email) == 0) {
    mysqli_query($koneksi, "ALTER TABLE fasyankes ADD email VARCHAR(150) NULL AFTER nama_pimpinan");
}

$cek_col_user = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'dibuat_oleh'");
if(mysqli_num_rows($cek_col_user) == 0) {
    mysqli_query($koneksi, "ALTER TABLE users ADD dibuat_oleh VARCHAR(100) NULL DEFAULT 'Sistem / Pendaftaran Mandiri'");
}

$cek_col_faskes = mysqli_query($koneksi, "SHOW COLUMNS FROM fasyankes LIKE 'dibuat_oleh'");
if(mysqli_num_rows($cek_col_faskes) == 0) {
    mysqli_query($koneksi, "ALTER TABLE fasyankes ADD dibuat_oleh VARCHAR(100) NULL DEFAULT 'Sistem / Pendaftaran Mandiri'");
}

// Kolom baru untuk menyimpan alasan penonaktifan akun
$cek_col_alasan = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'alasan_blokir'");
if(mysqli_num_rows($cek_col_alasan) == 0) {
    mysqli_query($koneksi, "ALTER TABLE users ADD alasan_blokir TEXT NULL");
}

// =========================================================================
// SINKRONISASI OTOMATIS EMAIL KLINIK LAMA DARI KOLOM 'kontak' pengajuan_izin_baru
// =========================================================================
mysqli_query($koneksi, "
    UPDATE fasyankes f
    JOIN pengajuan_izin_baru p ON TRIM(f.no_surat_izin) = TRIM(p.nomor_surat_izin)
    SET f.email = TRIM(p.kontak)
    WHERE (f.email IS NULL OR TRIM(f.email) = '')
      AND p.kontak IS NOT NULL
      AND TRIM(p.kontak) LIKE '%@%'
");

$current_admin = isset($_SESSION['username']) ? $_SESSION['username'] : 'Super Admin';

// =========================================================================
// TANGKAP NOTIFIKASI DARI URL (Redirect Actions)
// =========================================================================
if (isset($_GET['notif'])) {
    if ($_GET['notif'] == 'hapus_sukses') $js_notif = "showToast('✅ Akun berhasil dihapus secara permanen!', false);";
    if ($_GET['notif'] == 'aktif_sukses') $js_notif = "showToast('✅ Akun berhasil diaktifkan kembali!', false);";
    if ($_GET['notif'] == 'beku_sukses') $js_notif = "showToast('🔒 Akun berhasil dinonaktifkan/dibekukan!', false);";
    if ($_GET['notif'] == 'email_sukses') $js_notif = "showToast('✅ Email klinik berhasil diperbarui!', false);";
}

// =========================================================================
// PROSES EKSPOR DATA FASYANKES (EXCEL & PDF)
// =========================================================================
if (isset($_GET['export'])) {
    if (ob_get_level()) ob_end_clean(); 
    
    $mode = $_GET['export'];
    $filter = "";
    $nama_wilayah = "Semua Wilayah";
    
    if (isset($_GET['kab']) && $_GET['kab'] !== 'all') {
        $id_k = intval($_GET['kab']);
        $filter = " AND f.id_kabupaten = '$id_k'";
        $qk = mysqli_query($koneksi, "SELECT nama_kabupaten FROM kabupaten_kota WHERE id_kabupaten = '$id_k'");
        if ($dk = mysqli_fetch_assoc($qk)) { $nama_wilayah = $dk['nama_kabupaten']; }
    }
    
    $q_exp = mysqli_query($koneksi, "
        SELECT u.username, f.nama_fasyankes, f.email, f.no_surat_izin, f.masa_berlaku_izin, k.nama_kabupaten, f.status_aktif, f.dibuat_oleh 
        FROM users u 
        JOIN fasyankes f ON u.id_user = f.id_user 
        JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
        WHERE u.role = 'fasyankes' $filter 
        ORDER BY k.nama_kabupaten ASC, f.nama_fasyankes ASC
    ");

    $bulan_indo = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $tgl_sekarang = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

    $html_content = "
    <div style=\"font-family: 'Times New Roman', Times, serif; color: #000; width: 100%;\">
        <!-- KOP SURAT RESMI -->
        <table width=\"100%\" style=\"border: none; border-bottom: 3px solid black; margin-bottom: 2px;\">
            <tr>
                <td width=\"15%\" align=\"center\" valign=\"middle\" style=\"border: none;\">
                    <img src=\"../assets/img/kemenkes.png\" style=\"max-width: 100px; max-height: 80px;\" alt=\"Logo Kemenkes\">
                </td>
                <td width=\"70%\" align=\"center\" valign=\"middle\" style=\"border: none; line-height: 1.2;\">
                    <h3 style=\"margin:0; font-size: 18px; font-weight: normal;\">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</h3>
                    <h2 style=\"margin:0; font-size: 20px; font-weight: bold;\">BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</h2>
                    <p style=\"margin:5px 0 0 0; font-size: 13px;\">Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</p>
                    <p style=\"margin:2px 0 0 0; font-size: 13px;\">Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</p>
                </td>
                <td width=\"15%\" align=\"center\" valign=\"middle\" style=\"border: none;\">
                    <img src=\"../assets/img/bkk.png\" style=\"max-width: 80px; max-height: 80px;\" alt=\"Logo BKK\">
                </td>
            </tr>
        </table>
        
        <div style=\"border-top: 1px solid black; margin-bottom: 25px;\"></div>
        <h3 style=\"text-align: center; text-decoration: underline; margin-bottom: 5px; font-size: 16px; font-weight: bold;\">LAPORAN REKAPITULASI DATA AKUN FASYANKES</h3>
        <p style=\"text-align: center; margin-top: 0; margin-bottom: 25px; font-size: 14px;\">Wilayah: {$nama_wilayah}</p>

        <table border=\"1\" cellpadding=\"8\" cellspacing=\"0\" style=\"width:100%; border-collapse:collapse; font-size: 12px; text-align: left; border: 1px solid black;\">
            <thead>
                <tr style=\"background-color:#f2f2f2; text-align: center; font-weight: bold;\">
                    <th style=\"width: 4%;\">NO</th>
                    <th style=\"width: 12%;\">USERNAME</th>
                    <th style=\"width: 18%;\">INSTANSI / KLINIK</th>
                    <th style=\"width: 16%;\">EMAIL</th>
                    <th style=\"width: 13%;\">WILAYAH</th>
                    <th style=\"width: 12%;\">NO. SURAT IZIN</th>
                    <th style=\"width: 9%;\">MASA BERLAKU</th>
                    <th style=\"width: 8%;\">STATUS</th>
                    <th style=\"width: 8%;\">DIBUAT OLEH</th>
                </tr>
            </thead>
            <tbody>";
    
    $n = 1;
    while ($r = mysqli_fetch_assoc($q_exp)) {
        if ($r['masa_berlaku_izin'] && $r['masa_berlaku_izin'] != '0000-00-00') {
            $m = (int)date('m', strtotime($r['masa_berlaku_izin']));
            $tgl_izin = date('d', strtotime($r['masa_berlaku_izin'])) . ' ' . $bulan_indo[$m] . ' ' . date('Y', strtotime($r['masa_berlaku_izin']));
        } else {
            $tgl_izin = '-';
        }
        
        $email_txt = !empty($r['email']) ? htmlspecialchars($r['email']) : '-';
        $status = strtoupper(str_replace('_', ' ', $r['status_aktif']));
        $verifikator = !empty($r['dibuat_oleh']) ? $r['dibuat_oleh'] : 'Sistem / Mandiri';
        $html_content .= "
            <tr>
                <td align=\"center\">{$n}</td>
                <td>{$r['username']}</td>
                <td>{$r['nama_fasyankes']}</td>
                <td>{$email_txt}</td>
                <td>{$r['nama_kabupaten']}</td>
                <td>{$r['no_surat_izin']}</td>
                <td align=\"center\">{$tgl_izin}</td>
                <td align=\"center\"><b>{$status}</b></td>
                <td align=\"center\">{$verifikator}</td>
            </tr>";
        $n++;
    }

    $html_content .= "
            </tbody>
        </table>
        <br><br><br>
        <table width=\"100%\" style=\"border: none;\">
            <tr>
                <td width=\"65%\" style=\"border: none;\"></td>
                <td width=\"35%\" align=\"center\" style=\"border: none; font-size: 14px;\">
                    Banjarmasin, {$tgl_sekarang}<br>
                    <b>BKK Kelas I Banjarmasin</b>
                    <br><br><br><br><br><br>
                    <u><b>Tim Kerja 4</b></u>
                </td>
            </tr>
        </table>
    </div>";

    if ($mode === 'excel') {
        header("Content-type: application/vnd-ms-excel");
        header("Content-Disposition: attachment; filename=Laporan_Akun_Fasyankes_".$nama_wilayah.".xls");
        echo "<html><head><meta charset=\"utf-8\"></head><body>";
        echo $html_content;
        echo "</body></html>";
        exit;
    } elseif ($mode === 'pdf') {
        $clean_html = addslashes(str_replace(array("\r", "\n"), '', $html_content));
        echo "<!DOCTYPE html>
        <html lang=\"id\">
        <head>
            <meta charset=\"UTF-8\">
            <title>Cetak PDF Data Fasyankes</title>
            <style>
                @media print {
                    @page { size: landscape; margin: 15mm; }
                    body { margin: 0; padding: 0; background: #fff; -webkit-print-color-adjust: exact; }
                }
            </style>
        </head>
        <body>
            <script>
                document.body.innerHTML = ''; 
                document.body.innerHTML = '{$clean_html}';
                document.body.style.padding = '20px';
                setTimeout(function() {
                    window.print();
                    window.onafterprint = function() { window.close(); }
                }, 500);
            </script>
        </body>
        </html>";
        exit;
    }
}

// =========================================================================
// PROSES TAMBAH ADMIN
// =========================================================================
if (isset($_POST['tambah_admin'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $cek = mysqli_query($koneksi, "SELECT id_user FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        $js_notif = "showToast('❌ Username admin sudah digunakan!', true);";
    } else {
        $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, dibuat_oleh) VALUES (?, ?, 'admin', ?)");
        mysqli_stmt_bind_param($stmt_ins, "sss", $username, $password, $current_admin);
        mysqli_stmt_execute($stmt_ins);
        mysqli_stmt_close($stmt_ins);
        $js_notif = "showToast('✅ Akun Admin/Pegawai berhasil ditambahkan!', false);";
    }
}

// =========================================================================
// PROSES TAMBAH FASYANKES MANUAL
// =========================================================================
if (isset($_POST['tambah_faskes'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_fasyankes = mysqli_real_escape_string($koneksi, $_POST['nama_fasyankes']);
    $email_faskes = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $id_kab = intval($_POST['id_kabupaten']);
    $no_izin = mysqli_real_escape_string($koneksi, $_POST['no_surat_izin']);
    $masa_berlaku = $_POST['masa_berlaku'];

    $cek = mysqli_query($koneksi, "SELECT id_user FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        $js_notif = "showToast('❌ Username Fasyankes sudah digunakan!', true);";
    } else {
        $stmt_u = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, status_akun, dibuat_oleh) VALUES (?, ?, 'fasyankes', 'aktif', ?)");
        mysqli_stmt_bind_param($stmt_u, "sss", $username, $password, $current_admin);
        mysqli_stmt_execute($stmt_u);
        $id_user_baru = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt_u);
        
        $stmt_f = mysqli_prepare($koneksi, "INSERT INTO fasyankes (id_user, nama_fasyankes, email, id_kabupaten, no_surat_izin, masa_berlaku_izin, status_aktif, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, 'aktif', ?)");
        mysqli_stmt_bind_param($stmt_f, "ississs", $id_user_baru, $nama_fasyankes, $email_faskes, $id_kab, $no_izin, $masa_berlaku, $current_admin);
        mysqli_stmt_execute($stmt_f);
        mysqli_stmt_close($stmt_f);
        
        $js_notif = "showToast('✅ Akun Fasyankes manual berhasil dibuat!', false);";
    }
}

// =========================================================================
// PROSES UPDATE EMAIL KLINIK
// =========================================================================
if (isset($_POST['update_email_faskes'])) {
    $id_user_email = intval($_POST['id_user_email']);
    $email_baru = trim($_POST['email_baru']);

    if (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
        $js_notif = "showToast('❌ Format email tidak valid!', true);";
    } else {
        $stmt_em = mysqli_prepare($koneksi, "UPDATE fasyankes SET email = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_em, "si", $email_baru, $id_user_email);
        mysqli_stmt_execute($stmt_em);
        mysqli_stmt_close($stmt_em);
        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=email_sukses';</script>";
        exit;
    }
}

// =========================================================================
// PROSES RESET KATA SANDI
// =========================================================================
if (isset($_POST['reset_password'])) {
    $id_user_reset = intval($_POST['id_user_reset']);
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    
    $cek_role = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT role FROM users WHERE id_user = '$id_user_reset'"));
    if ($cek_role['role'] !== 'super_admin' || $_SESSION['role'] === 'super_admin') {
        mysqli_query($koneksi, "UPDATE users SET password = '$new_password' WHERE id_user = '$id_user_reset'");
        $js_notif = "showToast('✅ Kata sandi berhasil diatur ulang!', false);";
    } else {
        $js_notif = "showToast('❌ Akses ditolak mereset sandi Super Admin!', true);";
    }
}

// =========================================================================
// PROSES HAPUS, AKTIFKAN, DAN BEKUKAN (DENGAN ALASAN)
// =========================================================================
if (isset($_GET['hapus_user'])) {
    $id_u = intval($_GET['hapus_user']);
    $cek_super = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT role FROM users WHERE id_user = '$id_u'"));
    if ($cek_super['role'] !== 'super_admin') {
        mysqli_query($koneksi, "DELETE FROM users WHERE id_user = '$id_u'");
        echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=hapus_sukses';</script>"; exit;
    }
}

if (isset($_GET['aktifkan'])) {
    $id_a = intval($_GET['aktifkan']);
    mysqli_query($koneksi, "UPDATE users SET status_akun = 'aktif', alasan_blokir = NULL WHERE id_user = '$id_a'");
    echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=aktif_sukses';</script>"; exit;
}

// PROSES SUBMIT ALASAN BEKUKAN (Dari Modal)
if (isset($_POST['submit_bekukan'])) {
    $id_b = intval($_POST['id_user_bekukan']);
    $alasan = mysqli_real_escape_string($koneksi, trim($_POST['alasan_blokir']));
    
    mysqli_query($koneksi, "UPDATE users SET status_akun = 'dibekukan', alasan_blokir = '$alasan' WHERE id_user = '$id_b' AND role != 'super_admin'");
    echo "<script>window.location.href = 'index.php?menu=atur_pengguna&notif=beku_sukses';</script>"; exit;
}


// =========================================================================
// DATA FETCHING
// =========================================================================
$query_admin = mysqli_query($koneksi, "SELECT * FROM users WHERE role IN ('super_admin', 'admin') ORDER BY role DESC, username ASC");
$query_faskes = mysqli_query($koneksi, "
    SELECT u.*, f.nama_fasyankes, f.email, f.status_aktif, f.masa_berlaku_izin, k.nama_kabupaten, 
           COALESCE(f.dibuat_oleh, u.dibuat_oleh, 'Sistem / Mandiri') as verifikator 
    FROM users u 
    LEFT JOIN fasyankes f ON u.id_user = f.id_user 
    LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
    WHERE u.role = 'fasyankes' 
    ORDER BY u.username ASC
");
$q_kab = mysqli_query($koneksi, "SELECT * FROM kabupaten_kota ORDER BY nama_kabupaten ASC");
?>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2>Manajemen Pengguna (Super Admin)</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Kelola akun Pegawai/Admin dan Fasyankes beserta riwayat pertanggungjawaban verifikator.</p>
</div>

<!-- FORM PEMBUATAN AKUN -->
<div class="grid-cards" style="margin-bottom: 24px; align-items: start;">
    <div class="card-box" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 15px; color: var(--color-teal);">+ Tambah Akun Admin Baru</h3>
        <form action="index.php?menu=atur_pengguna" method="POST">
            <div class="form-group-admin">
                <label>Username Admin</label>
                <input type="text" name="username" required placeholder="Username...">
            </div>
            <div class="form-group-admin">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Password...">
            </div>
            <button type="submit" name="tambah_admin" class="btn-submit-admin" style="background-color: var(--color-teal); width: 100%;">Buat Akun Admin</button>
        </form>
    </div>

    <div class="card-box" style="margin-bottom: 0; border-top: 4px solid var(--color-orange);">
        <h3 style="margin-bottom: 15px; color: var(--color-orange);">+ Buat Akun Fasyankes Manual</h3>
        <form action="index.php?menu=atur_pengguna" method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group-admin">
                    <label>Username Login</label>
                    <input type="text" name="username" required placeholder="Misal: klinik_sehat">
                </div>
                <div class="form-group-admin">
                    <label>Password Login</label>
                    <input type="password" name="password" required placeholder="Password...">
                </div>
                <div class="form-group-admin">
                    <label>Nama Instansi / Klinik</label>
                    <input type="text" name="nama_fasyankes" required placeholder="Klinik Pratama Sehat">
                </div>
                <div class="form-group-admin">
                    <label>Email / Gmail Klinik</label>
                    <input type="email" name="email" required placeholder="kliniksehat@gmail.com">
                </div>
                <div class="form-group-admin">
                    <label>Pilih Wilayah</label>
                    <select name="id_kabupaten" required>
                        <option value="">-- Pilih Kab/Kota --</option>
                        <?php mysqli_data_seek($q_kab, 0); while($k = mysqli_fetch_assoc($q_kab)): ?>
                            <option value="<?php echo $k['id_kabupaten']; ?>"><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group-admin">
                    <label>Masa Kadaluarsa Izin</label>
                    <input type="date" name="masa_berlaku" required>
                </div>
                <div class="form-group-admin" style="grid-column: span 2;">
                    <label>No Surat Izin (Opsional)</label>
                    <input type="text" name="no_surat_izin" placeholder="Nomor izin operasional...">
                </div>
            </div>
            <button type="submit" name="tambah_faskes" class="btn-submit-admin" style="background-color: var(--color-orange); width: 100%;">Buat Akun Fasyankes</button>
        </form>
    </div>
</div>

<!-- TABEL AKUN ADMIN -->
<div class="card-box" style="border-top: 4px solid var(--color-teal);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3>Daftar Akun Admin & Pegawai Internal</h3>
        <input type="text" id="searchAdmin" placeholder="🔍 Cari Admin..." style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; width: 250px; background: var(--surface-2);">
    </div>
    <div class="table-responsive">
        <table id="tableAdmin">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username Login</th>
                    <th>Role / Status</th>
                    <th>Dibuat Oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while($a = mysqli_fetch_assoc($query_admin)): ?>
                <tr class="tr-admin">
                    <td><?php echo $no++; ?></td>
                    <td><b><?php echo htmlspecialchars($a['username']); ?></b></td>
                    <td>
                        <?php if($a['role'] === 'super_admin'): ?>
                            <span class="badge-aktif" style="background: var(--color-orange); color: white;">SUPER ADMIN</span>
                        <?php else: ?>
                            <span class="badge-aktif" style="background: var(--color-teal); color: white;">ADMIN</span>
                        <?php endif; ?>
                        <?php if($a['status_akun'] === 'dibekukan'): ?>
                            <span class="badge-nonaktif" style="background: #ff9800; color: white; margin-left: 5px;">DIBEKUKAN</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="font-size: 13px; color: var(--text-dark); font-weight: 600;">
                            <?php echo htmlspecialchars(!empty($a['dibuat_oleh']) ? $a['dibuat_oleh'] : 'Sistem Utama'); ?>
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <?php if($a['role'] !== 'super_admin'): ?>
                                <button type="button" onclick="openResetModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username']); ?>')" class="btn-aksi" style="background: var(--color-cyan); color: white; border: none; cursor: pointer; padding: 6px 12px; font-size:12px;">Reset Sandi</button>
                                <?php if($a['status_akun'] === 'aktif'): ?>
                                    <button type="button" onclick="openBekukanModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username']); ?>')" class="btn-aksi" style="background: #ff9800; color: white; border:none; cursor:pointer; padding: 6px 12px; font-size:12px;">Bekukan</button>
                                <?php else: ?>
                                    <a href="index.php?menu=atur_pengguna&aktifkan=<?php echo $a['id_user']; ?>" class="btn-aksi btn-acc" style="padding: 6px 12px; font-size:12px;">Aktifkan</a>
                                <?php endif; ?>
                                <a href="index.php?menu=atur_pengguna&hapus_user=<?php echo $a['id_user']; ?>" class="btn-aksi btn-rej" style="padding: 6px 12px; font-size:12px;" onclick="return confirm('Yakin ingin menghapus akun pegawai ini secara permanen?')">Hapus</a>
                            <?php else: ?>
                                <button type="button" onclick="openResetModal(<?php echo $a['id_user']; ?>, '<?php echo htmlspecialchars($a['username']); ?>')" class="btn-aksi" style="background: var(--color-cyan); color: white; border: none; cursor: pointer; padding: 6px 12px; font-size:12px;">Reset Sandi</button>
                                <span style="color:var(--text-light); font-size:12px; font-style: italic; margin-left:10px;">Sistem Inti</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL AKUN FASYANKES -->
<div class="card-box" style="border-top: 4px solid var(--color-cyan);">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px;">
        <h3>Daftar Akun Fasyankes Wilayah</h3>
        <div style="display: flex; gap: 10px; align-items: center;">
            <select id="exportFilterKab" style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2);">
                <option value="all">Semua Wilayah</option>
                <?php mysqli_data_seek($q_kab, 0); while($k = mysqli_fetch_assoc($q_kab)): ?>
                    <option value="<?php echo $k['id_kabupaten']; ?>"><?php echo htmlspecialchars($k['nama_kabupaten']); ?></option>
                <?php endwhile; ?>
            </select>
            <button onclick="exportData('excel')" class="btn-aksi" style="background: #10b981; color: white; border:none; cursor:pointer; padding: 10px 15px;">📥 Unduh Excel</button>
            <button onclick="exportData('pdf')" class="btn-aksi" style="background: #f43f5e; color: white; border:none; cursor:pointer; padding: 10px 15px;">📄 Unduh PDF</button>
        </div>
    </div>
    
    <div style="margin-bottom: 15px;">
        <input type="text" id="searchFaskes" placeholder="🔍 Cari Username, Instansi, Email, atau Wilayah..." style="padding: 10px 14px; border: 1px solid var(--border-strong); border-radius: 8px; width: 100%; max-width: 420px; background: var(--surface-2);">
    </div>

    <div class="table-responsive">
        <table id="tableFaskes">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Instansi / Klinik</th>
                    <th>Email Klinik</th>
                    <th>Wilayah</th>
                    <th>Kadaluarsa Izin</th>
                    <th>Status</th>
                    <th>Dibuat / Diverifikasi Oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($f = mysqli_fetch_assoc($query_faskes)): ?>
                <tr class="tr-faskes">
                    <td><b><?php echo htmlspecialchars($f['username']); ?></b></td>
                    <td><?php echo htmlspecialchars($f['nama_fasyankes'] ?? '-'); ?></td>
                    <td>
                        <?php if (!empty($f['email'])): ?>
                            <span style="font-size: 13px; color: #0369a1; font-weight: 600;">
                                <?php echo htmlspecialchars($f['email']); ?>
                            </span>
                        <?php else: ?>
                            <span style="font-size: 12px; color: var(--text-muted); font-style: italic;">Belum ada email</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($f['nama_kabupaten'] ?? '-'); ?></td>
                    <td>
                        <?php 
                            if ($f['masa_berlaku_izin'] && $f['masa_berlaku_izin'] != '0000-00-00') {
                                $tgl = date('Y-m-d');
                                if ($f['masa_berlaku_izin'] >= $tgl) {
                                    echo "<span style='color: var(--mint-strong); font-weight:700;'>".date('d M Y', strtotime($f['masa_berlaku_izin']))."</span>";
                                } else {
                                    echo "<span style='color: var(--rose-strong); font-weight:700;'>".date('d M Y', strtotime($f['masa_berlaku_izin']))." (Habis)</span>";
                                }
                            } else {
                                echo "<span style='color: var(--text-muted); font-size:12px;'>Belum Diatur</span>";
                            }
                        ?>
                    </td>
                    <td>
                        <?php if($f['status_aktif'] === 'aktif'): ?>
                            <span class="badge-aktif">AKTIF</span>
                        <?php elseif($f['status_aktif'] === 'menunggu_verifikasi'): ?>
                            <span class="badge-pending">MENUNGGU</span>
                        <?php else: ?>
                            <span class="badge-nonaktif">TIDAK AKTIF</span>
                        <?php endif; ?>
                        
                        <?php if($f['status_akun'] === 'dibekukan'): ?>
                            <br><span class="badge-nonaktif" style="background: #ff9800; color: white; margin-top: 6px; display: inline-block;">AKUN DIBEKUKAN</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="font-size: 13px; color: var(--text-dark); font-weight: 600; display: inline-block; background: var(--surface-2); padding: 4px 10px; border-radius: 6px; border: 1px solid var(--border);">
                            👤 <?php echo htmlspecialchars($f['verifikator']); ?>
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <button type="button" onclick="openEmailModal(<?php echo $f['id_user']; ?>, '<?php echo htmlspecialchars($f['nama_fasyankes'] ?? $f['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($f['email'] ?? '', ENT_QUOTES); ?>')" class="btn-aksi" style="background: #0d9488; color: white; border: none; cursor: pointer; padding: 6px 12px; font-size:12px;">Edit Email</button>
                            <button type="button" onclick="openResetModal(<?php echo $f['id_user']; ?>, '<?php echo htmlspecialchars($f['username']); ?>')" class="btn-aksi" style="background: var(--color-cyan); color: white; border: none; cursor: pointer; padding: 6px 12px; font-size:12px;">Reset Sandi</button>
                            <?php if($f['status_akun'] === 'aktif'): ?>
                                <button type="button" onclick="openBekukanModal(<?php echo $f['id_user']; ?>, '<?php echo htmlspecialchars($f['username']); ?>')" class="btn-aksi" style="background: #ff9800; color: white; border:none; cursor:pointer; padding: 6px 12px; font-size:12px;">Bekukan</button>
                            <?php else: ?>
                                <a href="index.php?menu=atur_pengguna&aktifkan=<?php echo $f['id_user']; ?>" class="btn-aksi btn-acc" style="padding: 6px 12px; font-size:12px;">Aktifkan</a>
                            <?php endif; ?>
                            <a href="index.php?menu=atur_pengguna&hapus_user=<?php echo $f['id_user']; ?>" class="btn-aksi btn-rej" style="padding: 6px 12px; font-size:12px;" onclick="return confirm('PERINGATAN: Menghapus akun ini juga akan menghapus seluruh data laporan dan profil fasyankes ini secara permanen!')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL 1: RESET PASSWORD -->
<div id="modalResetPassword" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
    <div style="background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 400px; position: relative; animation: slideDown 0.3s ease-out;">
        <span onclick="closeResetModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
        <h3 style="color: var(--text-main); margin-bottom: 20px; text-align: center;">Atur Ulang Kata Sandi</h3>
        <form action="index.php?menu=atur_pengguna" method="POST">
            <input type="hidden" name="id_user_reset" id="id_user_reset">
            <div class="form-group-admin">
                <label>Username</label>
                <input type="text" id="username_reset" readonly style="background: var(--surface-2); color: var(--text-muted); cursor: not-allowed;">
            </div>
            <div class="form-group-admin">
                <label>Kata Sandi Baru</label>
                <input type="password" name="new_password" required placeholder="Masukkan sandi baru...">
            </div>
            <button type="submit" name="reset_password" class="btn-submit-admin" style="background: linear-gradient(135deg, var(--primary), var(--primary-2)); width: 100%; margin-top: 10px;">Simpan Sandi Baru</button>
        </form>
    </div>
</div>

<!-- MODAL 2: ALASAN BEKUKAN AKUN -->
<div id="modalBekukanAkun" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
    <div style="background: var(--surface); border: 1px solid var(--color-orange); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 450px; position: relative; animation: slideDown 0.3s ease-out;">
        <span onclick="closeBekukanModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
        <h3 style="color: var(--color-orange); margin-bottom: 10px; text-align: center;">🔒 Konfirmasi Penonaktifan</h3>
        <p style="text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
            Akun <b id="username_bekukan_label" style="color: var(--text-main);"></b> akan dibekukan dan dibatasi akses menunya.
        </p>
        <form action="index.php?menu=atur_pengguna" method="POST">
            <input type="hidden" name="id_user_bekukan" id="id_user_bekukan">
            <div class="form-group-admin">
                <label style="color: var(--text-dark); font-weight: bold;">Alasan Penonaktifan (Wajib):</label>
                <textarea name="alasan_blokir" rows="4" required placeholder="Tulis alasan pelanggaran atau mengapa akun ini dibekukan agar diketahui oleh pengguna..." style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ccc; font-family: inherit; margin-top: 8px;"></textarea>
            </div>
            <button type="submit" name="submit_bekukan" class="btn-submit-admin" style="background: #ff9800; width: 100%; margin-top: 10px; font-size: 15px;">Ya, Bekukan Akun Ini</button>
        </form>
    </div>
</div>

<!-- MODAL 3: EDIT EMAIL KLINIK -->
<div id="modalEditEmail" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); backdrop-filter: blur(8px); justify-content: center; align-items: center;">
    <div style="background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-lg); padding: 30px; border-radius: var(--radius); width: 90%; max-width: 420px; position: relative; animation: slideDown 0.3s ease-out;">
        <span onclick="closeEmailModal()" style="position: absolute; top: 15px; right: 20px; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted);">&times;</span>
        <h3 style="color: #0d9488; margin-bottom: 20px; text-align: center;">Atur Email / Gmail Klinik</h3>
        <form action="index.php?menu=atur_pengguna" method="POST">
            <input type="hidden" name="id_user_email" id="id_user_email">
            <div class="form-group-admin">
                <label>Instansi / Klinik</label>
                <input type="text" id="nama_klinik_email" readonly style="background: var(--surface-2); color: var(--text-muted); cursor: not-allowed;">
            </div>
            <div class="form-group-admin">
                <label>Alamat Email / Gmail Aktif</label>
                <input type="email" name="email_baru" id="email_baru_input" required placeholder="Contoh: klinik@gmail.com">
            </div>
            <button type="submit" name="update_email_faskes" class="btn-submit-admin" style="background: #0d9488; width: 100%; margin-top: 10px;">Simpan Email Klinik</button>
        </form>
    </div>
</div>

<!-- POP-UP TOAST NOTIFICATION -->
<style>
@keyframes slideDown { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
@keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
.toast-popup {
    display: none; position: fixed; bottom: 30px; right: 30px; z-index: 99999;
    padding: 16px 24px; border-radius: 8px; color: white; font-weight: bold; font-size: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2); animation: slideInRight 0.4s ease-out;
}
</style>
<div id="toastPopup" class="toast-popup"><span id="toastText"></span></div>

<script>
function showToast(message, isError = false) {
    const toast = document.getElementById('toastPopup');
    document.getElementById('toastText').innerText = message;
    toast.style.background = isError ? 'linear-gradient(135deg, #ef4444, #dc2626)' : 'linear-gradient(135deg, #10b981, #059669)';
    toast.style.display = 'block';
    setTimeout(() => { toast.style.display = 'none'; }, 4500);
}

<?php if(!empty($js_notif)) echo $js_notif; ?>

document.addEventListener("DOMContentLoaded", function() {
    document.getElementById("searchAdmin").addEventListener("keyup", function() {
        let keyword = this.value.toLowerCase();
        let rows = document.querySelectorAll("#tableAdmin .tr-admin");
        rows.forEach(function(row) {
            let text = row.cells[1].textContent.toLowerCase() + " " + row.cells[2].textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? "" : "none";
        });
    });

    document.getElementById("searchFaskes").addEventListener("keyup", function() {
        let keyword = this.value.toLowerCase();
        let rows = document.querySelectorAll("#tableFaskes .tr-faskes");
        rows.forEach(function(row) {
            let text = row.cells[0].textContent.toLowerCase() + " " + 
                       row.cells[1].textContent.toLowerCase() + " " + 
                       row.cells[2].textContent.toLowerCase() + " " + 
                       row.cells[3].textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? "" : "none";
        });
    });
});

function openResetModal(id, username) {
    document.getElementById('id_user_reset').value = id;
    document.getElementById('username_reset').value = username;
    document.getElementById('modalResetPassword').style.display = 'flex';
}
function closeResetModal() { document.getElementById('modalResetPassword').style.display = 'none'; }

function openBekukanModal(id, username) {
    document.getElementById('id_user_bekukan').value = id;
    document.getElementById('username_bekukan_label').innerText = username;
    document.getElementById('modalBekukanAkun').style.display = 'flex';
}
function closeBekukanModal() { document.getElementById('modalBekukanAkun').style.display = 'none'; }

function openEmailModal(id, namaKlinik, emailSaatIni) {
    document.getElementById('id_user_email').value = id;
    document.getElementById('nama_klinik_email').value = namaKlinik;
    document.getElementById('email_baru_input').value = emailSaatIni;
    document.getElementById('modalEditEmail').style.display = 'flex';
}
function closeEmailModal() { document.getElementById('modalEditEmail').style.display = 'none'; }

function exportData(tipe) {
    var kab = document.getElementById('exportFilterKab').value;
    window.open("index.php?menu=atur_pengguna&export=" + tipe + "&kab=" + kab, "_blank");
}
</script>