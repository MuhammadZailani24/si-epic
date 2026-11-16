<?php
session_start();
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'super_admin' && $_SESSION['role'] != 'admin')) {
    header("Location: ../auth/login.php?pesan=gagal");
    exit;
}
include __DIR__ . '/../config/koneksi.php';

$role = $_SESSION['role'];
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | SI-EPIC BKK</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <!-- MENGGUNAKAN VERSI TIME() UNTUK MEMBYPASS CACHE BROWSER -->
    <link rel="stylesheet" href="../assets/css/style_admin.css?v=<?php echo time(); ?>">
</head>
<body>

<div class="dashboard-container">
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-logo">
            <h2>SI-<span>EPIC</span></h2>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">Administrator BKK</div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php?menu=beranda" class="<?php echo ($menu == 'beranda') ? 'active' : ''; ?>"><span class="icon">🏠</span> Beranda & Verifikasi</a></li>
            
            <li class="menu-label">Data Fasyankes</li>
            <li><a href="index.php?menu=laporan" class="<?php echo ($menu == 'laporan') ? 'active' : ''; ?>"><span class="icon">📊</span> Laporan Bulanan</a></li>
            <li><a href="index.php?menu=permohonan" class="<?php echo ($menu == 'permohonan') ? 'active' : ''; ?>"><span class="icon">📝</span> Permohonan & Update</a></li>
            
            <li class="menu-label">Layanan Publik</li>
            <li><a href="index.php?menu=izin_baru" class="<?php echo ($menu == 'izin_baru') ? 'active' : ''; ?>"><span class="icon">📬</span> Pengajuan Izin Baru</a></li>
            
            <li class="menu-label">Pusat Dokumen & Info</li>
            <li><a href="index.php?menu=berita" class="<?php echo ($menu == 'berita') ? 'active' : ''; ?>"><span class="icon">📰</span> Kelola Berita</a></li>
            <li><a href="index.php?menu=juknis" class="<?php echo ($menu == 'juknis') ? 'active' : ''; ?>"><span class="icon">📖</span> Kelola Petunjuk Teknis</a></li>
            <li><a href="index.php?menu=format_dokumen" class="<?php echo ($menu == 'format_dokumen') ? 'active' : ''; ?>"><span class="icon">📄</span> Format Dokumen</a></li>
            <li><a href="index.php?menu=peraturan" class="<?php echo ($menu == 'peraturan') ? 'active' : ''; ?>"><span class="icon">⚖️</span> Kelola Peraturan</a></li>
            <!-- MENU ATUR KONTAK -->
            <li><a href="index.php?menu=atur_kontak" class="<?php echo ($menu == 'atur_kontak') ? 'active' : ''; ?>"><span class="icon">📞</span> Atur Kontak</a></li>
            
            <?php if ($role === 'super_admin'): ?>
            <li class="menu-label">Sistem</li>
            <li><a href="index.php?menu=atur_pengguna" class="<?php echo ($menu == 'atur_pengguna') ? 'active' : ''; ?>"><span class="icon">⚙️</span> Atur Pengguna</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-wrapper">
        <div class="topbar">
            <div class="user-info">Panel <b><?php echo strtoupper($role); ?></b>: <?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <a href="../auth/logout.php" class="btn-logout">Keluar Sistem</a>
        </div>

        <div class="content-body">
            <?php
            switch ($menu) {
                case 'laporan': include 'menu_laporan.php'; break;
                case 'permohonan': include 'menu_permohonan.php'; break;
                case 'izin_baru': include 'menu_izin_baru.php'; break;
                case 'berita': include 'menu_berita.php'; break;
                case 'juknis': include 'menu_juknis.php'; break;
                case 'format_dokumen': include 'menu_format_dokumen.php'; break;
                case 'peraturan': include 'menu_peraturan.php'; break;
                case 'atur_kontak': include 'menu_atur_kontak.php'; break; // Route ke menu atur kontak admin
                case 'atur_pengguna': if ($role === 'super_admin') { include 'menu_atur_pengguna.php'; } break;
                case 'beranda': default: include 'menu_beranda.php'; break;
            }
            ?>
        </div>
    </div>
</div>

</body>
</html>