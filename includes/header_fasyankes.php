<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'fasyankes') { header("Location: ../login.php"); exit; }
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Fasyankes | SI-EPIC</title>
    <link rel="icon" type="image/webp" href="assets/img/logo_si-epic.webp">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- PANGGIL CSS FASYANKES (LIGHT/MEDIS) -->
   <!-- SEBELUMNYA: <link rel="stylesheet" href="../assets/css/style_fasyankes.css"> -->
<!-- GANTI MENJADI: -->
<link rel="stylesheet" href="../assets/css/style_fasyankes.css?v=<?php echo time(); ?>">
    <style>
        body { margin: 0; overflow: hidden; background: #f4f7f6; }
        .dashboard-container { display: flex; height: 100vh; width: 100vw; }
        
        /* Sidebar Light Mode */
        .sidebar { width: 280px; background: #ffffff; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; padding: 20px 0; z-index: 10; box-shadow: 2px 0 10px rgba(0,0,0,0.02); }
        .sidebar-logo { padding: 0 25px 20px; border-bottom: 1px solid #f1f5f9; margin-bottom: 20px; }
        .sidebar-logo h2 { color: #0d9488; font-weight: 800; font-size: 24px; margin: 0; }
        .sidebar-logo span { color: #f59e0b; }
        
        .sidebar-menu { padding: 0 15px; flex: 1; overflow-y: auto; }
        .menu-label { font-size: 11px; color: #94a3b8; text-transform: uppercase; margin: 15px 10px 5px; font-weight: 700; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 15px; color: #475569; text-decoration: none; border-radius: 8px; margin-bottom: 4px; font-size: 14px; font-weight: 500; transition: 0.3s; }
        .sidebar-menu a i { width: 24px; color: #94a3b8; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: #f0fdfa; color: #0d9488; border-left: 3px solid #0d9488; }
        .sidebar-menu a:hover i, .sidebar-menu a.active i { color: #0d9488; }
        
        .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        
        /* Topbar Light Mode */
        .topbar { height: 70px; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .topbar-title { font-size: 18px; font-weight: 600; color: #1e293b; }
        .user-profile { display: flex; align-items: center; gap: 10px; color: #475569; font-size: 14px; font-weight: 500; }
        .user-avatar { width: 35px; height: 35px; background: #0d9488; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .btn-logout { background: #fef2f2 !important; color: #ef4444 !important; margin-top: auto; border: 1px solid #fee2e2; }
        .btn-logout:hover { background: #fee2e2 !important; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="sidebar">
        <div class="sidebar-logo"><h2>SI-<span>EPIC</span></h2><div style="font-size:12px; color:#64748b;">Portal Fasyankes</div></div>
        <div class="sidebar-menu">
            <div class="menu-label">Menu Utama</div>
            <a href="index.php?menu=dashboard" class="<?php echo ($menu == 'dashboard') ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard Utama</a>
            <div class="menu-label">Laporan & Pengajuan</div>
            <a href="index.php?menu=laporan" class="<?php echo ($menu == 'laporan') ? 'active' : ''; ?>"><i class="fas fa-file-upload"></i> Laporan Bulanan</a>
            <a href="index.php?menu=permohonan" class="<?php echo ($menu == 'permohonan') ? 'active' : ''; ?>"><i class="fas fa-sync-alt"></i> Permohonan & Update</a>
            <a href="../logout.php" class="btn-logout" style="margin-top:30px;"><i class="fas fa-sign-out-alt"></i> Keluar (Logout)</a>
        </div>
    </div>
    <div class="main-wrapper">
        <div class="topbar">
            <div class="topbar-title">Dashboard Fasilitas Kesehatan</div>
            <div class="user-profile"><span>Halo, Klinik/RS Anda</span><div class="user-avatar"><i class="fas fa-clinic-medical"></i></div></div>
        </div>
        <div class="main-content">