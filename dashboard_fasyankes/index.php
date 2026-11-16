<?php
session_start();
include __DIR__ . '/../config/koneksi.php';

// Proteksi halaman khusus role fasyankes
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'fasyankes') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = intval($_SESSION['id_user']);

// Ambil profil fasyankes + status akun secara real-time
$q_profil = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten, u.status_akun, u.alasan_blokir 
                                    FROM fasyankes f 
                                    JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
                                    JOIN users u ON f.id_user = u.id_user 
                                    WHERE f.id_user = '$id_user' LIMIT 1");
$faskes = mysqli_fetch_assoc($q_profil);

$status_akun = $faskes['status_akun'] ?? 'aktif';
$tgl_izin    = $faskes['masa_berlaku_izin'] ?? '';
$hari_ini    = date('Y-m-d');

// Cek apakah masa berlaku izin sudah lewat / habis
$izin_habis = (!empty($tgl_izin) && $tgl_izin !== '0000-00-00' && $tgl_izin < $hari_ini);

// Sinkronkan status_aktif menjadi nonaktif jika izin habis
if ($izin_habis && isset($faskes['status_aktif']) && $faskes['status_aktif'] === 'aktif') {
    $id_faskes_upd = intval($faskes['id_fasyankes']);
    mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = 'nonaktif' WHERE id_fasyankes = '$id_faskes_upd'");
    $faskes['status_aktif'] = 'nonaktif';
}

// Perbarui session
$_SESSION['status_akun'] = $status_akun;
$_SESSION['izin_habis']  = $izin_habis;

// Kondisi pembatasan menu (sama persis antara akun dibekukan dan akun izin habis)
$akun_terbatas = ($status_akun === 'dibekukan' || $izin_habis);

// Tentukan menu aktif: jika dibekukan atau izin habis, paksa buka menu 'permohonan'
$menu = isset($_GET['menu']) ? $_GET['menu'] : ($akun_terbatas ? 'permohonan' : 'beranda');
if ($akun_terbatas) {
    $menu = 'permohonan';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Fasyankes | SI-EPIC BKK Banjarmasin</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --color-teal: #0d9488;
            --color-cyan: #0ea5e9;
            --color-orange: #f59e0b;
            --color-lime: #84cc16;
            --color-red: #ef4444;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --text-muted: #64748b;
            --bg-body: #f4f7fe;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Figtree', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-dark);
            display: flex;
            min-height: 100vh;
            padding: 20px;
            gap: 24px;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            min-width: 260px;
            background: #ffffff;
            border-radius: 18px;
            padding: 26px 18px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 40px);
            position: sticky;
            top: 20px;
            overflow-y: auto;
        }
        .sidebar-brand {
            text-align: center;
            padding-bottom: 22px;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 18px;
        }
        .sidebar-brand h1 {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #6366f1, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 0.5px;
        }
        .sidebar-brand span {
            display: block;
            font-size: 12px;
            color: #94a3b8;
            margin-top: 4px;
            font-weight: 500;
        }
        .menu-section-title {
            font-size: 10.5px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 18px 0 8px 12px;
        }
        .nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border-radius: 12px;
            text-decoration: none;
            color: #475569;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 4px;
            transition: all 0.2s ease;
        }
        .nav-item-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .nav-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #6366f1;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        }
        .nav-item:hover:not(.is-locked) {
            background: #f8fafc;
            color: #4f46e5;
        }
        .nav-item.active {
            background: #eef2ff;
            color: #4f46e5;
            font-weight: 700;
        }
        .nav-item.active .nav-icon {
            background: #4f46e5;
            color: #ffffff;
        }
        .nav-item.is-locked {
            opacity: 0.45;
            pointer-events: none;
            cursor: not-allowed;
            user-select: none;
        }

        /* MAIN CONTENT */
        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar {
            background: #ffffff;
            border-radius: 16px;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            margin-bottom: 24px;
        }
        .topbar-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .avatar-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #a855f7, #ec4899);
            flex-shrink: 0;
        }
        .faskes-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #1e293b;
        }
        .faskes-title span {
            font-weight: 500;
            color: #64748b;
        }
        .izin-status {
            font-size: 12px;
            font-weight: 600;
            margin-top: 3px;
        }
        .btn-logout {
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
            padding: 9px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }
        .btn-logout:hover {
            background: #ffe4e6;
        }

        /* SHARED UI CLASSES UNTUK MENU CHILD */
        .card-box {
            background: #ffffff;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        }
        .card-box h2 { font-size: 20px; color: #1e293b; margin-bottom: 6px; }
        .card-box h3 { font-size: 17px; color: #1e293b; margin-bottom: 10px; }
        .card-box p { font-size: 14px; color: #64748b; line-height: 1.5; }
        .grid-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }
        .sub-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 22px;
            border-top: 4px solid var(--color-teal);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .sub-card h4 { font-size: 16px; color: #1e293b; margin-bottom: 8px; }
        .sub-card p { font-size: 13.5px; color: #64748b; line-height: 1.5; }
        .btn-action {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .btn-action:hover { opacity: 0.9; }
        .form-group-admin { margin-bottom: 15px; }
        .form-group-admin label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-group-admin input,
        .form-group-admin select,
        .form-group-admin textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .btn-submit-admin {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            color: #ffffff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR NAVIGASI -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h1>SI-EPIC</h1>
            <span>Portal Fasyankes</span>
        </div>

        <a href="index.php?menu=beranda" class="nav-item <?php echo ($menu == 'beranda') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-home"></i></span>
                <span>Beranda & Berita</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <div class="menu-section-title">LAPORAN & PENGAJUAN</div>

        <a href="index.php?menu=laporan" class="nav-item <?php echo ($menu == 'laporan') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
                <span>Laporan Bulanan</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <!-- MENU PERMOHONAN & UPDATE SELALU TERBUKA (TERMASUK SAAT DIBEKUKAN ATAU IZIN HABIS) -->
        <a href="index.php?menu=permohonan" class="nav-item <?php echo ($menu == 'permohonan') ? 'active' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-edit"></i></span>
                <span>Permohonan & Update</span>
            </div>
        </a>

        <div class="menu-section-title">PUSAT INFORMASI</div>

        <a href="index.php?menu=juknis" class="nav-item <?php echo ($menu == 'juknis') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-book-open"></i></span>
                <span>Petunjuk Teknis</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <a href="index.php?menu=format_dokumen" class="nav-item <?php echo ($menu == 'format_dokumen') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-file-alt"></i></span>
                <span>Format Dokumen</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <a href="index.php?menu=peraturan" class="nav-item <?php echo ($menu == 'peraturan') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-balance-scale"></i></span>
                <span>Peraturan & Hukum</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <a href="index.php?menu=faq" class="nav-item <?php echo ($menu == 'faq') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-question-circle"></i></span>
                <span>Helpdesk & FAQ</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>

        <a href="index.php?menu=kontak" class="nav-item <?php echo ($menu == 'kontak') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
            <div class="nav-item-left">
                <span class="nav-icon"><i class="fas fa-phone-alt"></i></span>
                <span>Hubungi Kami</span>
            </div>
            <?php if ($akun_terbatas): ?><i class="fas fa-lock" style="font-size: 11px;"></i><?php endif; ?>
        </a>
    </aside>

    <!-- KONTEN UTAMA -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-info">
                <div class="avatar-circle"></div>
                <div>
                    <div class="faskes-title">
                        Fasyankes: <?php echo htmlspecialchars($faskes['nama_fasyankes'] ?? '-'); ?> 
                        <span>(<?php echo htmlspecialchars($faskes['nama_kabupaten'] ?? '-'); ?>)</span>
                    </div>
                    <?php if (empty($tgl_izin) || $tgl_izin === '0000-00-00'): ?>
                        <div class="izin-status" style="color: #f59e0b;">&bull; Data Tanggal Izin Tidak Ditemukan</div>
                    <?php elseif ($izin_habis): ?>
                        <div class="izin-status" style="color: #dc2626;">&bull; Masa Berlaku Izin Habis (Berakhir: <?php echo date('d M Y', strtotime($tgl_izin)); ?>)</div>
                    <?php else: ?>
                        <div class="izin-status" style="color: #16a34a;">&bull; Masa Berlaku Izin s/d <?php echo date('d M Y', strtotime($tgl_izin)); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <a href="../auth/logout.php" class="btn-logout">Keluar Sistem</a>
        </header>

        <main>
            <?php
            $file_map = [
                'beranda'        => 'menu_beranda.php',
                'laporan'        => 'menu_laporan.php',
                'permohonan'     => 'menu_permohonan.php',
                'juknis'         => 'menu_juknis.php',
                'format_dokumen' => 'menu_format_dokumen.php',
                'peraturan'      => 'menu_peraturan.php',
                'faq'            => 'menu_faq.php',
                'kontak'         => 'menu_kontak.php',
            ];

            $target_file = isset($file_map[$menu]) ? __DIR__ . '/' . $file_map[$menu] : __DIR__ . '/menu_permohonan.php';
            if (file_exists($target_file)) {
                include $target_file;
            } else {
                echo "<div class='card-box'><p>Halaman tidak ditemukan.</p></div>";
            }
            ?>
        </main>
    </div>

</body>
</html>