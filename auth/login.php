<?php
session_start();

// =========================================================================
// DAFTAR 500 KATA BAHASA BANJAR UNTUK CAPTCHA KEAMANAN LOGIN
// =========================================================================
$kata_banjar = [
    // 1 - 100: Aktivitas & Kata Kerja
    'tulak', 'bulik', 'guring', 'bangun', 'makan', 'nginum', 'bajalan', 'bukah', 'bakunyung', 'mandi',
    'basuh', 'tapih', 'bamasak', 'manjarang', 'manyanga', 'mamanggang', 'maunjun', 'malunta', 'manabang', 'mananam',
    'mangatam', 'maharaguan', 'manukar', 'bajual', 'manjulung', 'maambil', 'maangkat', 'maandak', 'maninggal', 'mahadangi',
    'maniring', 'maitihi', 'mandangar', 'bapandir', 'bakisah', 'batakun', 'manyahut', 'bakuciak', 'tatawa', 'manangis',
    'kurihing', 'sarik', 'takajut', 'takutan', 'himung', 'maras', 'uyuh', 'lapah', 'garing', 'waras',
    'duduk', 'badiri', 'rabah', 'gugur', 'tajungkal', 'takalipik', 'tahantuk', 'tajarungkup', 'baingkut', 'bajajak',
    'maluncat', 'manaiki', 'manuruni', 'manyubarang', 'bakayuh', 'balarut', 'batimbai', 'manawak', 'mamukul', 'manampar',
    'manunjul', 'manarik', 'maikat', 'mambuka', 'manutupi', 'mangunci', 'manyapu', 'manggosok', 'manjahit', 'manambal',
    'manggawi', 'bagawi', 'balajar', 'mambaca', 'manulis', 'mahitung', 'bapikir', 'maingat', 'kalupaan', 'mancari',
    'tadapat', 'bakumpulan', 'bapisah', 'baelang', 'manyambut', 'manulungi', 'mahadang', 'maatur', 'mambarasihi', 'manyimpan',

    // 101 - 200: Kata Sifat & Keadaan
    'ganal', 'halus', 'panjang', 'handap', 'tinggi', 'randah', 'libar', 'kipit', 'kandal', 'nipis',
    'barat', 'hampul', 'karas', 'lamah', 'linak', 'liat', 'ranyah', 'nyaman', 'masin', 'manis',
    'masam', 'pahit', 'padas', 'hambar', 'lamak', 'kurus', 'bungas', 'langkar', 'buruk', 'hanyar',
    'lawas', 'lakas', 'bagamat', 'laju', 'panas', 'dingin', 'hangat', 'sajuk', 'karing', 'basah',
    'jimus', 'rigat', 'barasih', 'tarang', 'kadap', 'rami', 'sunyi', 'suni', 'harat', 'bungul',
    'pintar', 'cangkal', 'kulir', 'wani', 'supan', 'jujur', 'bungasnya', 'baiik', 'jahat', 'sabar',
    'pusang', 'lingah', 'himat', 'larang', 'murah', 'sugih', 'susah', 'hibak', 'puang', 'sadang',
    'labih', 'kurang', 'parak', 'jauh', 'dalam', 'dangkal', 'landung', 'singkal', 'muak', 'muar',
    'dandam', 'sayang', 'rindu', 'dandaman', 'sunyian', 'raminya', 'nyamanbanar', 'hirang', 'putih', 'habang',
    'kuning', 'hijau', 'biru', 'habuk', 'jingga', 'bigi', 'bujur', 'salah', 'bingkuk', 'bulat',

    // 201 - 300: Alam, Sungai & Benda
    'banyu', 'sungai', 'batang', 'antasan', 'handil', 'saka', 'baruh', 'pahumaan', 'banua', 'kampuang',
    'pasar', 'jukung', 'kelotok', 'lanting', 'titian', 'jambatan', 'kartak', 'gang', 'halaman', 'watun',
    'lawang', 'lalungkang', 'hatap', 'tawing', 'lantai', 'padu', 'palatar', 'sarambi', 'tampat', 'tilam',
    'bantal', 'guling', 'salimut', 'kalambu', 'salawar', 'baju', 'kupiah', 'tanggui', 'sasirangan', 'galang',
    'utas', 'subang', 'kalung', 'sandal', 'sapatu', 'lading', 'parang', 'kapak', 'cangkul', 'tajak',
    'rinjing', 'kawah', 'panci', 'cangkir', 'piring', 'mangkuk', 'sudu', 'garpu', 'bakul', 'nyiru',
    'halu', 'lasung', 'tungku', 'kayuapi', 'harang', 'habu', 'kukus', 'api', 'tanah', 'batu',
    'karikil', 'pasir', 'licak', 'gunung', 'bukit', 'hutan', 'rimba', 'padang', 'langit', 'awan',
    'matahari', 'bulan', 'bintang', 'angin', 'hujan', 'garimis', 'patir', 'guntur', 'kilat', 'ambun',
    'kabut', 'baah', 'pasang', 'surut', 'riak', 'galumbang', 'pulau', 'tanjung', 'teluk', 'muara',

    // 301 - 400: Kuliner, Flora & Fauna Banjar
    'soto', 'katupat', 'kandangan', 'buras', 'laksa', 'lakatan', 'intalu', 'iwak', 'haruan', 'papuyu',
    'sapat', 'kelabau', 'baung', 'patin', 'lais', 'jelawat', 'tauman', 'puyau', 'saluang', 'undang',
    'kapiting', 'wadi', 'pakasam', 'mandai', 'cacapan', 'acan', 'limau', 'kuit', 'kasturi', 'kuini',
    'hambawang', 'tiwadak', 'nangka', 'tarap', 'rambai', 'langsat', 'kapul', 'ramania', 'kalangkala', 'pampakin',
    'lahung', 'mahang', 'galam', 'ulin', 'maranti', 'rumbia', 'nipah', 'purun', 'ilung', 'kumpai',
    'banih', 'baras', 'nasi', 'hintalu', 'wadai', 'bingka', 'amparan', 'ipau', 'cucur', 'apam',
    'lamang', 'dodol', 'wajik', 'sari', 'lupis', 'klepon', 'untuk', 'gagatas', 'cincin', 'kararaban',
    'pais', 'gangan', 'humbut', 'kaladi', 'gumbili', 'jawaw', 'bilungka', 'waluh', 'tarung', 'lombok',
    'sarai', 'janar', 'tipakan', 'laus', 'kancur', 'bawang', 'uyah', 'gula', 'nyiur', 'santan',
    'hadangan', 'sapi', 'kambing', 'itik', 'hayam', 'burung', 'haraguan', 'kuyuk', 'kucing', 'warik',

    // 401 - 500: Kekerabatan, Tubuh, Waktu & Ungkapan
    'ulun', 'pian', 'ikam', 'nyawa', 'sidin', 'buhannya', 'kula', 'dangsanak', 'abah', 'uma',
    'kai', 'nini', 'julak', 'gulu', 'paman', 'acil', 'angah', 'busu', 'kakai', 'ding',
    'kaka', 'anak', 'cucu', 'minantu', 'mintuha', 'ipar', 'laki', 'bini', 'kakanakan', 'lalakian',
    'babinian', 'kapala', 'muha', 'mata', 'talinga', 'hidung', 'muntung', 'gigi', 'ilat', 'tangkuk',
    'tangan', 'jariji', 'parut', 'balukuk', 'batis', 'lintuhut', 'tumit', 'hati', 'jantung', 'darah',
    'isuk', 'samalam', 'damini', 'wayahini', 'kaina', 'baisukan', 'tangahari', 'kamarian', 'malam', 'subuh',
    'sanja', 'saminggu', 'sabulan', 'satahun', 'lawasnya', 'sauting', 'dua', 'talu', 'ampat', 'lima',
    'anam', 'pitu', 'walu', 'sanga', 'sapuluh', 'salikur', 'salawi', 'saratus', 'saribu', 'sabarataan',
    'kadada', 'ada', 'inggih', 'hiih', 'kada', 'balum', 'sudah', 'handak', 'kawa', 'tapaksa',
    'mudahan', 'tarima', 'kasih', 'maaf', 'salamat', 'baiman', 'bauntung', 'batuah', 'banjar', 'kayuh'
];

// =========================================================================
// ENDPOINT RENDER GAMBAR CAPTCHA SVG TERDISTORSI (ANTI-OCR & REFRESHABLE)
// =========================================================================
if (isset($_GET['render_captcha'])) {
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $kata_terpilih = $kata_banjar[random_int(0, count($kata_banjar) - 1)];
    $_SESSION['captcha_banjar'] = $kata_terpilih;

    $width  = 270;
    $height = 76;
    $chars  = str_split($kata_terpilih);
    $len    = count($chars);

    $colors = ['#0f172a', '#1e3a8a', '#0f766e', '#3730a3', '#7c2d12', '#115e59', '#4c1d95'];
    $fonts  = [
        'Georgia, serif',
        "'Courier New', monospace",
        "'Times New Roman', serif",
        "'Trebuchet MS', sans-serif"
    ];

    $svg  = '<?xml version="1.0" encoding="UTF-8"?>';
    $svg .= '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
    $svg .= '<defs>
        <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#e2e8f0"/>
            <stop offset="50%" stop-color="#f1f5f9"/>
            <stop offset="100%" stop-color="#cbd5e1"/>
        </linearGradient>
    </defs>';
    $svg .= '<rect width="100%" height="100%" rx="8" fill="url(#bgGrad)"/>';

    // Kisi-kisi garis miring latar belakang
    for ($gx = -40; $gx < $width + 40; $gx += 16) {
        $x2 = $gx + random_int(-25, 25);
        $svg .= '<line x1="' . $gx . '" y1="0" x2="' . $x2 . '" y2="' . $height . '" stroke="#94a3b8" stroke-width="0.8" stroke-opacity="0.35"/>';
    }

    // Karakter pengecoh samar di latar belakang
    $decoy_chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($d = 0; $d < 12; $d++) {
        $dc = $decoy_chars[random_int(0, strlen($decoy_chars) - 1)];
        $dx = random_int(10, $width - 15);
        $dy = random_int(15, $height - 10);
        $dr = random_int(-45, 45);
        $svg .= '<text x="' . $dx . '" y="' . $dy . '" font-size="' . random_int(12, 18) . '" fill="#64748b" fill-opacity="0.22" transform="rotate(' . $dr . ' ' . $dx . ' ' . $dy . ')">' . $dc . '</text>';
    }

    // Kurva Bezier acak di belakang teks
    for ($c = 0; $c < 5; $c++) {
        $y1 = random_int(8, $height - 8);
        $y2 = random_int(8, $height - 8);
        $cy1 = random_int(0, $height);
        $cy2 = random_int(0, $height);
        $col = $colors[array_rand($colors)];
        $svg .= '<path d="M 0 ' . $y1 . ' C ' . intval($width * 0.33) . ' ' . $cy1 . ', ' . intval($width * 0.66) . ' ' . $cy2 . ', ' . $width . ' ' . $y2 . '" fill="none" stroke="' . $col . '" stroke-width="1.3" stroke-opacity="0.35"/>';
    }

    // Render setiap huruf kata Bahasa Banjar dengan rotasi, skew, dan gelombang acak
    $margin_x = 18;
    $usable_w = $width - ($margin_x * 2);
    $step_x   = $usable_w / max($len, 1);

    foreach ($chars as $i => $ch) {
        $cx       = round($margin_x + ($i * $step_x) + ($step_x * 0.45) + random_int(-2, 2), 1);
        $wave     = sin(($i * 1.1) + random_int(0, 3)) * 8;
        $cy       = round(($height / 2) + 8 + $wave + random_int(-4, 4), 1);
        $rot      = random_int(-24, 24);
        $skew     = random_int(-16, 16);
        $fsize    = random_int(21, 26);
        $ffamily  = $fonts[array_rand($fonts)];
        $fweight  = (random_int(0, 1) === 1) ? 'bold' : '900';
        $fstyle   = (random_int(0, 2) === 1) ? 'italic' : 'normal';
        $color    = $colors[array_rand($colors)];

        $svg .= '<text x="' . $cx . '" y="' . $cy . '" text-anchor="middle" '
              . 'font-family="' . $ffamily . '" font-size="' . $fsize . '" '
              . 'font-weight="' . $fweight . '" font-style="' . $fstyle . '" '
              . 'fill="' . $color . '" letter-spacing="-1" '
              . 'transform="rotate(' . $rot . ' ' . $cx . ' ' . $cy . ') skewX(' . $skew . ')">'
              . htmlspecialchars($ch, ENT_XML1, 'UTF-8')
              . '</text>';
    }

    // Garis pengganggu melintasi depan huruf (anti-OCR)
    for ($f = 0; $f < 4; $f++) {
        $fy1 = random_int(14, $height - 14);
        $fy2 = random_int(14, $height - 14);
        $fcy = random_int(10, $height - 10);
        $col = $colors[array_rand($colors)];
        $svg .= '<path d="M 5 ' . $fy1 . ' Q ' . intval($width / 2) . ' ' . $fcy . ', ' . ($width - 5) . ' ' . $fy2 . '" fill="none" stroke="' . $col . '" stroke-width="1.2" stroke-opacity="0.45"/>';
    }

    // Titik noise acak di seluruh area
    for ($n = 0; $n < 65; $n++) {
        $nx  = random_int(2, $width - 2);
        $ny  = random_int(2, $height - 2);
        $nr  = round(random_int(6, 16) / 10, 1);
        $col = $colors[array_rand($colors)];
        $svg .= '<circle cx="' . $nx . '" cy="' . $ny . '" r="' . $nr . '" fill="' . $col . '" fill-opacity="0.45"/>';
    }

    $svg .= '</svg>';
    echo $svg;
    exit;
}

// Redirect jika sudah login
if (isset($_SESSION['role'])) {
    if (in_array($_SESSION['role'], ['super_admin', 'admin', 'arsiparis'])) {
        header("Location: ../dashboard_admin/index.php");
    } else {
        header("Location: ../dashboard_fasyankes/index.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SI-EPIC BKK Banjarmasin</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="stylesheet" href="../assets/css/style_landing.css">
    <link rel="stylesheet" href="../assets/css/style_auth.css">
    <style>
        .captcha-box {
            margin-bottom: 18px;
        }
        .captcha-box label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 14px;
        }
        .captcha-preview-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .captcha-img-wrap {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 64px;
            user-select: none;
            -webkit-user-select: none;
        }
        .captcha-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: fill;
            display: block;
            pointer-events: none;
        }
        .btn-refresh-captcha {
            background: #0d9488;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            height: 64px;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: background 0.2s ease, transform 0.15s ease;
            flex-shrink: 0;
        }
        .btn-refresh-captcha:hover {
            background: #0f766e;
        }
        .btn-refresh-captcha:active {
            transform: scale(0.96);
        }
        .captcha-hint {
            display: block;
            font-size: 11.5px;
            color: #64748b;
            margin-top: 5px;
        }
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h2>SI-<span>EPIC</span></h2>
            <p>Silakan masuk menggunakan akun terdaftar</p>
        </div>

        <?php if(isset($_GET['pesan'])): ?>
            <?php if($_GET['pesan'] == 'gagal'): ?>
                <div class="alert-error">Username atau Password salah!</div>

            <?php elseif($_GET['pesan'] == 'profil_belum_lengkap'): ?>
                <div class="alert-error">Profil klinik belum terbentuk. Hubungi Superadmin untuk melengkapi pemulihan akun.</div>
            <?php elseif($_GET['pesan'] == 'captcha_salah'): ?>
                <div class="alert-error">Kode Captcha Bahasa Banjar salah! Silakan ketik ulang kata pada gambar.</div>
                
            <?php elseif($_GET['pesan'] == 'dibekukan'): ?>
                <div style="background-color: #ffebee; color: #c62828; padding: 15px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; border: 1px solid #ef5350;">
                    <strong>AKUN ANDA DIBEKUKAN / DINONAKTIFKAN!</strong><br><br>
                    <span style="color: #424242;">Alasan Penonaktifan:</span><br>
                    <span style="font-weight: bold; font-style: italic;">
                        "<?php echo isset($_GET['alasan']) ? htmlspecialchars(urldecode($_GET['alasan'])) : 'Tidak ada alasan spesifik'; ?>"
                    </span><br><br>
                    Hubungi Super Admin BKK untuk informasi lebih lanjut.
                </div>
                
            <?php elseif($_GET['pesan'] == 'registrasi_berhasil'): ?>
                <div style="background-color: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">
                    Registrasi berhasil! Akun Anda sedang menunggu verifikasi Admin.
                </div>

            <?php elseif($_GET['pesan'] == 'reset_berhasil'): ?>
                <div style="background-color: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600; border: 1px solid #a5d6a7;">
                    Password akun berhasil diperbarui! Silakan masuk menggunakan username dan password baru Anda.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>
            
            <div style="text-align: right; margin-top: -10px; margin-bottom: 16px; font-size: 13px;">
                <a href="lupa_akun.php" style="color: #0d9488; font-weight: 600; text-decoration: none;">Lupa Username / Password?</a>
            </div>

            <!-- CAPTCHA BAHASA BANJAR -->
            <div class="form-group captcha-box">
                <label for="captchaInput">Kode Keamanan (Kata Bahasa Banjar)</label>
                <div class="captcha-preview-row">
                    <div class="captcha-img-wrap" title="Ketik kata Bahasa Banjar yang tampil pada gambar">
                        <img id="captchaImg" src="login.php?render_captcha=1&t=<?php echo time(); ?>" alt="Captcha Bahasa Banjar">
                    </div>
                    <button type="button" class="btn-refresh-captcha" onclick="refreshCaptcha()" title="Ganti kata Bahasa Banjar baru">
                        <span style="font-size: 18px; line-height: 1;">&#x21bb;</span>
                        <span>Refresh</span>
                    </button>
                </div>
                <input type="text" name="captcha" id="captchaInput" required autocomplete="off" spellcheck="false" placeholder="Ketik kata Bahasa Banjar di atas">
                <small class="captcha-hint">Sulit dibaca? Klik tombol <b>Refresh</b> untuk mengganti kata acak baru.</small>
            </div>

            <button type="submit" class="btn-submit">Masuk Sistem</button>
        </form>

        <div class="auth-footer">
            <p>Belum punya akun Fasyankes? <a href="register.php">Daftar di sini</a></p>
            <p style="margin-top: 10px;"><a href="../index.php">&larr; Kembali ke Beranda Utama</a></p>
        </div>
    </div>
</div>

<script>
function refreshCaptcha() {
    var img = document.getElementById('captchaImg');
    var input = document.getElementById('captchaInput');
    img.src = 'login.php?render_captcha=1&t=' + new Date().getTime();
    if (input) {
        input.value = '';
        input.focus();
    }
}
</script>
</body>
</html>