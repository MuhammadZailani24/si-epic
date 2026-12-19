<?php
session_start();
if(($_GET['menu']??'')==='permohonan'&&($_GET['kategori']??'')==='perpanjangan'&&$_SERVER['REQUEST_METHOD']==='POST') ob_start();
include __DIR__ . '/../config/koneksi.php';

// Proteksi halaman khusus role fasyankes
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'fasyankes') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = intval($_SESSION['id_user']);

// Ambil profil fasyankes + status akun & alasan blokir secara real-time
$q_profil = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten, u.status_akun, u.alasan_blokir 
                                    FROM fasyankes f 
                                    LEFT JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten 
                                    JOIN users u ON f.id_user = u.id_user 
                                    WHERE f.id_user = '$id_user' LIMIT 1");
$faskes = ($q_profil && mysqli_num_rows($q_profil) > 0) ? mysqli_fetch_assoc($q_profil) : [];
if (!$faskes) {
    unset($_SESSION['id_user'], $_SESSION['username'], $_SESSION['role'], $_SESSION['status_akun'], $_SESSION['izin_habis']);
    header("Location: ../auth/login.php?pesan=profil_belum_lengkap");
    exit;
}


$status_akun   = $faskes['status_akun'] ?? 'aktif';
$alasan_blokir = trim($faskes['alasan_blokir'] ?? '');
$tgl_izin      = $faskes['masa_berlaku_izin'] ?? '';
$hari_ini      = date('Y-m-d');

// Cek apakah masa berlaku izin sudah lewat / habis
$izin_habis = epic_izin_habis($tgl_izin, $hari_ini);

// Format tanggal Indonesia untuk tampilan pemberitahuan
$bulan_indo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tgl_izin_teks = '';
if (!empty($tgl_izin) && $tgl_izin !== '0000-00-00') {
    $ts_izin = strtotime($tgl_izin);
    $tgl_izin_teks = date('d', $ts_izin) . ' ' . $bulan_indo[(int)date('m', $ts_izin)] . ' ' . date('Y', $ts_izin);
}

// Sinkronkan status_aktif menjadi nonaktif jika izin habis
if ($izin_habis && isset($faskes['status_aktif']) && $faskes['status_aktif'] === 'aktif') {
    $id_faskes_upd = intval($faskes['id_fasyankes']);
    mysqli_query($koneksi, "UPDATE fasyankes SET status_aktif = '".epic_status_nonaktif($koneksi)."' WHERE id_fasyankes = '$id_faskes_upd' AND status_aktif='aktif' AND masa_berlaku_izin < CURDATE()");
    $faskes['status_aktif'] = epic_status_nonaktif($koneksi);
}

// Perbarui session
$_SESSION['status_akun'] = $status_akun;
$_SESSION['izin_habis']  = $izin_habis;

// Kondisi pembatasan menu (berlaku jika akun dibekukan atau masa berlaku izin habis)
$akun_dibekukan = ($status_akun === 'dibekukan');
$akun_terbatas  = ($akun_dibekukan || $izin_habis);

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style_fasyankes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/css/epic-actions.css?v=7">
    <script>
        // Terapkan tema tersimpan sebelum halaman dirender agar tidak berkedip
        (function() {
            var savedTheme = localStorage.getItem('siepic_theme') || localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <style>
        .sidebar-subtitle {
            display: block;
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
            font-weight: 600;
        }
        .sidebar-menu li a.is-locked {
            opacity: 0.45;
            pointer-events: none;
            cursor: not-allowed;
            user-select: none;
        }
        .sidebar-menu li a .lock-icon {
            margin-left: auto;
            font-size: 11px;
            opacity: 0.8;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .user-info::before {
            flex-shrink: 0;
        }
        .user-meta {
            display: flex;
            flex-direction: column;
            line-height: 1.35;
        }
        .user-meta-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-main);
        }
        .user-meta-name span {
            font-weight: 500;
            color: var(--text-muted);
        }
        .user-meta-izin {
            font-size: 12px;
            font-weight: 600;
            margin-top: 2px;
        }

        /* BANNER PEMBERITAHUAN MERAH (AKUN DIBEKUKAN / IZIN HABIS) */
        .alert-merah-faskes {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 6px solid #dc2626;
            color: #7f1d1d;
            padding: 18px 22px;
            border-radius: 14px;
            margin-bottom: 22px;
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.08);
        }
        [data-theme="dark"] .alert-merah-faskes {
            background: rgba(220, 38, 38, 0.14);
            border-color: rgba(248, 113, 113, 0.35);
            border-left-color: #ef4444;
            color: #fecaca;
        }
        .alert-merah-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #dc2626;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .alert-merah-body {
            flex: 1;
            min-width: 0;
        }
        .alert-merah-title {
            margin: 0 0 6px 0;
            font-size: 16px;
            font-weight: 800;
            color: #b91c1c;
            letter-spacing: 0.2px;
        }
        [data-theme="dark"] .alert-merah-title {
            color: #fca5a5;
        }
        .alert-merah-desc {
            margin: 0;
            font-size: 14px;
            line-height: 1.6;
            color: #991b1b;
        }
        [data-theme="dark"] .alert-merah-desc {
            color: #fee2e2;
        }
        .alert-alasan-box {
            margin-top: 10px;
            padding: 11px 14px;
            background: rgba(220, 38, 38, 0.08);
            border: 1px dashed rgba(220, 38, 38, 0.35);
            border-radius: 8px;
            font-size: 13.5px;
            line-height: 1.55;
            color: #7f1d1d;
        }
        [data-theme="dark"] .alert-alasan-box {
            background: rgba(15, 23, 42, 0.45);
            border-color: rgba(248, 113, 113, 0.4);
            color: #fecaca;
        }
        @media (max-width: 600px) {
            .alert-merah-faskes {
                flex-direction: column;
                gap: 12px;
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <!-- OVERLAY MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR NAVIGASI -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <h2>SI-<span>EPIC</span></h2>
            <span class="sidebar-subtitle">Portal Fasyankes</span>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="index.php?menu=beranda" class="<?php echo ($menu == 'beranda') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-home"></i></span>
                    <span>Beranda & Berita</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <li class="menu-label">LAPORAN & PENGAJUAN</li>

            <li>
                <a href="index.php?menu=laporan" class="<?php echo ($menu == 'laporan') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-chart-bar"></i></span>
                    <span>Laporan Bulanan</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <!-- MENU PERMOHONAN & UPDATE SELALU TERBUKA (TERMASUK SAAT DIBEKUKAN ATAU IZIN HABIS) -->
            <li>
                <a href="index.php?menu=permohonan" class="<?php echo ($menu == 'permohonan') ? 'active' : ''; ?>">
                    <span class="icon"><i class="fas fa-edit"></i></span>
                    <span>Permohonan & Update</span>
                </a>
            </li>

            <li class="menu-label">PUSAT INFORMASI</li>

            <li>
                <a href="index.php?menu=juknis" class="<?php echo ($menu == 'juknis') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-book-open"></i></span>
                    <span>Petunjuk Teknis</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <li>
                <a href="index.php?menu=format_dokumen" class="<?php echo ($menu == 'format_dokumen') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-file-alt"></i></span>
                    <span>Format Dokumen</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <li>
                <a href="index.php?menu=peraturan" class="<?php echo ($menu == 'peraturan') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-balance-scale"></i></span>
                    <span>Peraturan & Hukum</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <li>
                <a href="index.php?menu=helpdesk" class="<?php echo ($menu == 'helpdesk' || $menu == 'faq') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-question-circle"></i></span>
                    <span>Helpdesk & FAQ</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>

            <li>
                <a href="index.php?menu=kontak" class="<?php echo ($menu == 'kontak') ? 'active' : ''; ?> <?php echo $akun_terbatas ? 'is-locked' : ''; ?>">
                    <span class="icon"><i class="fas fa-phone-alt"></i></span>
                    <span>Hubungi Kami</span>
                    <?php if ($akun_terbatas): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                </a>
            </li>
        </ul>
    </aside>

    <!-- KONTEN UTAMA -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka Navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div class="user-info">
                    <div class="user-meta">
                        <div class="user-meta-name">
                            Fasyankes: <?php echo htmlspecialchars($faskes['nama_fasyankes'] ?? '-'); ?>
                            <span>(<?php echo htmlspecialchars($faskes['nama_kabupaten'] ?? '-'); ?>)</span>
                        </div>
                        <?php if ($akun_dibekukan): ?>
                            <div class="user-meta-izin" style="color: #dc2626;">&bull; Status Akun: DIBEKUKAN / DINONAKTIFKAN ADMIN</div>
                        <?php elseif (empty($tgl_izin) || $tgl_izin === '0000-00-00'): ?>
                            <div class="user-meta-izin" style="color: var(--color-orange);">&bull; Data Tanggal Izin Tidak Ditemukan</div>
                        <?php elseif ($izin_habis): ?>
                            <div class="user-meta-izin" style="color: #dc2626;">&bull; Masa Berlaku Izin Habis (Berakhir: <?php echo $tgl_izin_teks; ?>)</div>
                        <?php else: ?>
                            <div class="user-meta-izin" style="color: var(--mint-strong);">&bull; Masa Berlaku Izin s/d <?php echo $tgl_izin_teks; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="topbar-right">
                <button type="button" class="theme-toggle" id="themeToggle" title="Ganti Tema Terang / Gelap" aria-label="Ganti Tema">
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>
                <a href="../auth/logout.php" class="btn-logout">Keluar Sistem</a>
            </div>
        </header>

        <main class="content-body">
            <?php if ($akun_dibekukan): ?>
                <div class="alert-merah-faskes" role="alert">
                    <div class="alert-merah-icon">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="alert-merah-body">
                        <h3 class="alert-merah-title">PERINGATAN: AKUN ANDA SEDANG DIBEKUKAN / DINONAKTIFKAN</h3>
                        <p class="alert-merah-desc">
                            Akses ke menu pelaporan dan informasi lainnya sementara dikunci oleh Admin BKK Kelas I Banjarmasin. Anda hanya dapat mengakses menu <strong>Permohonan &amp; Update</strong> di bawah ini untuk melengkapi data atau mengajukan tindak lanjut.
                        </p>
                        <div class="alert-alasan-box">
                            <strong>Alasan Penonaktifan dari Admin:</strong><br>
                            <?php echo !empty($alasan_blokir) ? nl2br(htmlspecialchars($alasan_blokir)) : 'Tidak ada keterangan tambahan dari Admin.'; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($izin_habis): ?>
                <div class="alert-merah-faskes" role="alert">
                    <div class="alert-merah-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="alert-merah-body">
                        <h3 class="alert-merah-title">PERINGATAN: MASA BERLAKU IZIN OPERASIONAL ANDA TELAH HABIS</h3>
                        <p class="alert-merah-desc">
                            Masa berlaku izin operasional Fasyankes Anda telah berakhir pada tanggal <strong><?php echo $tgl_izin_teks; ?></strong>. Seluruh fitur pelaporan dikunci sementara hingga izin diperpanjang. Silakan segera ajukan pembaruan melalui kartu <strong>1. Permohonan Perpanjangan Masa Aktif</strong> pada menu <strong>Permohonan &amp; Update</strong> di bawah ini.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php
            $file_map = [
                'beranda'        => 'menu_beranda.php',
                'laporan'        => 'menu_laporan.php',
                'permohonan'     => 'menu_permohonan.php',
                'juknis'         => 'menu_juknis.php',
                'format_dokumen' => 'menu_format_dokumen.php',
                'peraturan'      => 'menu_peraturan.php',
                'helpdesk'       => 'menu_helpdesk.php',
                'faq'            => 'menu_helpdesk.php',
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle Tema Terang / Gelap
    var themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var root = document.documentElement;
            root.classList.add('theme-switching');
            var current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            localStorage.setItem('siepic_theme', next);
            localStorage.setItem('theme', next);
            setTimeout(function () {
                root.classList.remove('theme-switching');
            }, 420);
        });
    }

    // Toggle Sidebar Mobile
    var menuToggle = document.getElementById('menuToggle');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    function closeSidebar() {
        document.body.classList.remove('sidebar-open');
    }
    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }
});
</script>

</body>
</html>