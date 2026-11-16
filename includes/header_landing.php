<?php
// Folder dasar situs, dihitung otomatis dari lokasi index.php.
// Contoh: /siepic/index.php -> "/siepic/"   |   di root domain -> "/"
// Dengan ini semua link relatif (auth/login.php, assets/...) selalu benar,
// meskipun alamat dibuka tanpa garis miring di akhir (mis. localhost/siepic).
$base_path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI-EPIC | Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</title>
    
    <!-- Favicon agar tidak polosan saat di-deploy -->
    <link rel="icon" type="image/webp" href="assets/img/logo_si-epic.webp">

    <!-- <base> harus paling atas: semua jalur relatif di halaman ini mengacu ke folder utama situs -->
    <base href="<?php echo htmlspecialchars($base_path, ENT_QUOTES); ?>">
    
    <!-- Font & Icon -->
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="assets/css/style_landing.css?v=<?php echo time(); ?>">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="brand" style="display: flex; align-items: center; gap: 10px;">
            <!-- Logo di sebelah kiri tulisan SI-EPIC -->
            <img src="assets/img/logo_si-epic.webp" alt="Logo" style="height: 38px; width: auto; object-fit: contain;">
            <span>SI-<span>EPIC</span></span>
        </div>
        <div class="nav-buttons">
            <a href="auth/login.php" class="btn-login">Masuk</a>
        </div>
    </nav>