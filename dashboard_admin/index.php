<?php
session_start();
if(($_GET['menu']??'')==='permohonan'&&($_GET['kategori']??'')==='perpanjangan'&&$_SERVER['REQUEST_METHOD']==='POST') ob_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['super_admin', 'admin', 'arsiparis'])) {
    header("Location: ../auth/login.php?pesan=gagal");
    exit;
}
include __DIR__ . '/../config/koneksi.php';

$role = $_SESSION['role'];
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'beranda';

// Batasi akses menu khusus role Arsiparis
$menu_arsiparis = ['beranda', 'laporan', 'permohonan', 'daftar_fasyankes'];
if ($role === 'arsiparis' && !in_array($menu, $menu_arsiparis)) {
    $menu = 'beranda';
}

require_once __DIR__ . '/notifikasi_menu.php';
$menu_notifikasi = epic_notifikasi_menu($koneksi, $role);

// Label tampilan role di topbar
$label_role = strtoupper(str_replace('_', ' ', $role));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard <?php echo htmlspecialchars($label_role); ?> | SI-EPIC BKK</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="stylesheet" href="../assets/css/style_admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/css/epic-actions.css?v=7">
    <script>
        (function() {
            var savedTheme = localStorage.getItem('siepic_theme') || localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
</head>
<body>

<div class="dashboard-container">
    <!-- OVERLAY MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <h2>SI-<span>EPIC</span></h2>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                <?php echo ($role === 'arsiparis') ? 'Panel Arsiparis BKK' : 'Administrator BKK'; ?>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php?menu=beranda" class="<?php echo ($menu == 'beranda') ? 'active' : ''; ?>"><span class="icon">🏠</span> Beranda</a></li>
            
            <li class="menu-label">Data Fasyankes</li>
            <li><a href="index.php?menu=laporan" class="<?php echo ($menu == 'laporan') ? 'active' : ''; ?>"><span class="icon">📊</span> Laporan Bulanan</a></li>
            <li><a href="index.php?menu=permohonan" class="<?php echo ($menu == 'permohonan') ? 'active' : ''; ?>"><span class="icon">📝</span> <span class="menu-notif-label">Permohonan & Update</span><?php echo epic_badge_menu('permohonan', $menu_notifikasi['permohonan'] ?? 0); ?></a></li>

            <?php if ($role === 'arsiparis'): ?>
            <li><a href="index.php?menu=daftar_fasyankes" class="<?php echo ($menu == 'daftar_fasyankes') ? 'active' : ''; ?>"><span class="icon">🏥</span> Daftar Fasyankes</a></li>
            <?php else: ?>
            <li class="menu-label">Layanan Publik</li>
            <li><a href="index.php?menu=izin_baru" class="<?php echo ($menu == 'izin_baru') ? 'active' : ''; ?>"><span class="icon">📬</span> <span class="menu-notif-label">Pengajuan Izin Baru</span><?php echo epic_badge_menu('izin_baru', $menu_notifikasi['izin_baru'] ?? 0); ?></a></li>
            
            <li class="menu-label">Pusat Dokumen & Info</li>
            <li><a href="index.php?menu=berita" class="<?php echo ($menu == 'berita') ? 'active' : ''; ?>"><span class="icon">📰</span> Kelola Berita</a></li>
            <li><a href="index.php?menu=juknis" class="<?php echo ($menu == 'juknis') ? 'active' : ''; ?>"><span class="icon">📖</span> Kelola Petunjuk Teknis</a></li>
            <li><a href="index.php?menu=format_dokumen" class="<?php echo ($menu == 'format_dokumen') ? 'active' : ''; ?>"><span class="icon">📄</span> Format Dokumen</a></li>
            <li><a href="index.php?menu=peraturan" class="<?php echo ($menu == 'peraturan') ? 'active' : ''; ?>"><span class="icon">⚖️</span> Kelola Peraturan</a></li>
            <li><a href="index.php?menu=atur_kontak" class="<?php echo ($menu == 'atur_kontak') ? 'active' : ''; ?>"><span class="icon">📞</span> Atur Kontak</a></li>
            <li><a href="index.php?menu=daftar_fasyankes" class="<?php echo ($menu == 'daftar_fasyankes') ? 'active' : ''; ?>"><span class="icon">🏥</span> Daftar Fasyankes</a></li>
            
            <?php if ($role === 'super_admin'): ?>
            <li class="menu-label">Sistem</li>
            <li><a href="index.php?menu=atur_pengguna" class="<?php echo ($menu == 'atur_pengguna') ? 'active' : ''; ?>"><span class="icon">⚙️</span> <span class="menu-notif-label">Atur Pengguna</span><?php echo epic_badge_menu('atur_pengguna', $menu_notifikasi['atur_pengguna'] ?? 0); ?></a></li>
            <?php endif; ?>
            <?php endif; ?>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-wrapper">
        <div class="topbar">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka Navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <div class="user-info">Panel <b><?php echo htmlspecialchars($label_role); ?></b>: <?php echo htmlspecialchars($_SESSION['username']); ?></div>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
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
        </div>

        <div class="content-body">
            <?php
            switch ($menu) {
                case 'laporan':
                    include 'menu_laporan.php';
                    break;
                case 'permohonan':
                    include 'menu_permohonan.php';
                    break;
                case 'daftar_fasyankes':
                    include 'menu_daftar_fasyankes.php';
                    break;
                case 'izin_baru':
                    if ($role !== 'arsiparis') { include 'menu_izin_baru.php'; }
                    break;
                case 'berita':
                    if ($role !== 'arsiparis') { include 'menu_berita.php'; }
                    break;
                case 'juknis':
                    if ($role !== 'arsiparis') { include 'menu_juknis.php'; }
                    break;
                case 'format_dokumen':
                    if ($role !== 'arsiparis') { include 'menu_format_dokumen.php'; }
                    break;
                case 'peraturan':
                    if ($role !== 'arsiparis') { include 'menu_peraturan.php'; }
                    break;
                case 'atur_kontak':
                    if ($role !== 'arsiparis') { include 'menu_atur_kontak.php'; }
                    break;
                case 'atur_pengguna':
                    if ($role === 'super_admin') { include 'menu_atur_pengguna.php'; }
                    break;
                case 'beranda':
                default:
                    include 'menu_beranda.php';
                    break;
            }
            ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Perbarui setelah tindakan admin maupun ketika pengajuan baru masuk.
    var badgeRequest = false;
    function refreshMenuNotifications() {
        if (badgeRequest || document.hidden) return;
        badgeRequest = true;
        fetch('notifikasi_menu_api.php', {cache:'no-store', credentials:'same-origin'})
            .then(function(response) {
                if (!response.ok) throw new Error('Notifikasi tidak tersedia');
                return response.json();
            })
            .then(function(counts) {
                document.querySelectorAll('[data-menu-notif]').forEach(function(badge) {
                    var num = counts[badge.dataset.menuNotif];
                    if (!Number.isInteger(num) || num < 0) return;
                    if (badge.textContent !== String(num)) badge.textContent = String(num);
                    badge.hidden = num === 0;
                    var label = num + ' pengajuan menunggu tindakan';
                    badge.title = label;
                    badge.setAttribute('aria-label', label);
                });
            })
            .catch(function() { /* Tampilan terakhir dipertahankan jika koneksi gagal. */ })
            .finally(function() { badgeRequest = false; });
    }
    refreshMenuNotifications();
    setInterval(refreshMenuNotifications, 15000);
    document.addEventListener('visibilitychange', refreshMenuNotifications);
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

    var menuToggle = document.getElementById('menuToggle');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }
});
</script>

</body>
</html>