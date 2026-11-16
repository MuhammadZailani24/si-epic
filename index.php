<?php
// =========================================================================
// REDIRECT PINTAR: STOK ICV WILAYAH KALIMANTAN SELATAN (SINKARKES)
// Harus berada paling atas, sebelum ada output HTML apa pun.
// Cara kerja: server membaca form filter di portal Sinkarkes, mencari
// dropdown "Provinsi" yang berisi "Kalimantan Selatan", lalu membentuk URL
// filter yang tepat (nama parameter + nilai aslinya) dan langsung redirect.
// =========================================================================
if (isset($_GET['aksi']) && $_GET['aksi'] === 'stok_icv') {
    $base_url  = 'https://sinkarkes.kemkes.go.id/portal/rumah_sakit';
    $fallback  = $base_url . '?search=Kalimantan+Selatan';
    $cache_file = sys_get_temp_dir() . '/sinkarkes_kalsel_url.txt';
    $cache_ttl  = 86400; // 24 jam

    // 1) Pakai cache jika masih segar
    if (is_file($cache_file) && (time() - filemtime($cache_file) < $cache_ttl)) {
        $cached = trim((string) @file_get_contents($cache_file));
        if (strpos($cached, 'https://sinkarkes.kemkes.go.id/') === 0) {
            header('Location: ' . $cached, true, 302);
            exit;
        }
    }

    // 2) Ambil halaman portal
    $html = '';
    if (function_exists('curl_init')) {
        foreach ([true, false] as $verify) {
            $ch = curl_init($base_url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_SSL_VERIFYPEER => $verify,
                CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
                CURLOPT_ENCODING       => '',
            ]);
            $res = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res !== false && $code >= 200 && $code < 400 && $res !== '') {
                $html = $res;
                break;
            }
        }
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 12, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
        $res = @file_get_contents($base_url, false, $ctx);
        if ($res !== false) { $html = $res; }
    }

    // 3) Cari dropdown yang memuat opsi "Kalimantan Selatan"
    $target = '';
    if ($html !== '' && class_exists('DOMDocument')) {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        foreach ($dom->getElementsByTagName('select') as $select) {
            $sel_name = $select->getAttribute('name');
            if ($sel_name === '') { continue; }

            $opt_value = null;
            foreach ($select->getElementsByTagName('option') as $opt) {
                if (strcasecmp(trim(preg_replace('/\s+/u', ' ', $opt->textContent)), 'Kalimantan Selatan') === 0) {
                    $opt_value = $opt->hasAttribute('value') ? $opt->getAttribute('value') : trim($opt->textContent);
                    break;
                }
            }
            if ($opt_value === null) { continue; }

            // Ambil form induk (untuk action & input tersembunyi)
            $params = [];
            $action = $base_url;
            $form = $select->parentNode;
            while ($form && !($form instanceof DOMElement && strtolower($form->tagName) === 'form')) {
                $form = $form->parentNode;
            }
            if ($form instanceof DOMElement) {
                $act = trim($form->getAttribute('action'));
                if ($act !== '') {
                    if (preg_match('#^https?://#i', $act)) {
                        $action = $act;
                    } elseif ($act[0] === '/') {
                        $action = 'https://sinkarkes.kemkes.go.id' . $act;
                    } else {
                        $action = 'https://sinkarkes.kemkes.go.id/portal/' . ltrim($act, './');
                    }
                }
                foreach ($form->getElementsByTagName('input') as $inp) {
                    $n = $inp->getAttribute('name');
                    if ($n !== '' && strtolower($inp->getAttribute('type')) === 'hidden') {
                        $params[$n] = $inp->getAttribute('value');
                    }
                }
            }
            $params[$sel_name] = $opt_value;
            $target = strtok($action, '?') . '?' . http_build_query($params);
            break;
        }
    }

    // 4) Simpan cache & redirect (jika gagal, pakai URL cadangan)
    if ($target === '') {
        $target = $fallback;
    } else {
        @file_put_contents($cache_file, $target);
    }
    header('Location: ' . $target, true, 302);
    exit;
}

include 'includes/header_landing.php'; 
include 'config/koneksi.php';

// Ambil statistik awal untuk SSR (Server Side Rendering)
$q_all = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM fasyankes");
$r_all = mysqli_fetch_assoc($q_all);

$q_akt = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM fasyankes WHERE status_aktif = 'aktif'");
$r_akt = mysqli_fetch_assoc($q_akt);

$total_reg = $r_all['jml'];
$total_akt = $r_akt['jml'];
$total_non = $total_reg - $total_akt;
?>

<!-- Hero Section -->
<section class="hero">
    <div style="display: flex; align-items: center; justify-content: center; gap: 25px; margin-bottom: 25px; flex-wrap: wrap;">
        <img src="assets/img/logo_bkk.webp" alt="Logo BKK" style="height: clamp(60px, 8vw, 200px); width: auto; object-fit: contain;">
        <img src="assets/img/logo_karantina.webp" alt="Logo Karantina" style="height: clamp(60px, 8vw, 200px); width: auto; object-fit: contain;">
    </div>

    <h1 style="margin-bottom: 20px;">Sistem Informasi Electronic Pelayanan Vaksinasi dan ICV Clinic</h1>
    <p>Portal terpadu pengawasan dan perizinan vaksinasi internasional wilayah Kalimantan Selatan di bawah binaan Balai Kekarantinaan Kesehatan Kelas I Banjarmasin.</p>
</section>

<!-- Section Penjelasan Tentang SI-EPIC -->
<div class="container about-section">
    <div class="about-image">
        <img src="assets/img/gambar_penjelasan.webp" alt="Ilustrasi SI-EPIC" style="width: 100%; max-width: 450px; height: auto; border-radius: 12px; filter: drop-shadow(0 20px 30px rgba(0,0,0,0.1)); position: relative; z-index: 1;">
    </div>
    <div class="about-text">
        <h2>SI-EPIC: Transformasi Digital Pelayanan Vaksinasi Internasional dan Penerbitan ICV/eICV oleh BKK Kelas I Banjarmasin</h2>
        <p><strong>SI-EPIC</strong> (singkatan dari <strong>Aplikasi Electronic Pelayanan Vaksinasi & ICV Clinic</strong>) merupakan platform digital terpadu yang dirancang untuk mengintegrasikan seluruh proses administrasi, pelaporan, dan edukasi terkait pelayanan vaksinasi serta penerbitan <em>International Certificate of Vaccination</em> (ICV/eICV) di Fasilitas Pelayanan Kesehatan (Fasyankes) di bawah binaan Balai Kekarantinaan Kesehatan Kelas I Banjarmasin.</p>
        <p>Aplikasi ini hadir sebagai solusi satu pintu (<em>one-stop solution</em>) untuk memastikan pelayanan vaksinasi internasional dan penerbitan ICV/eICV oleh Fasyankes berjalan secara terstandar, transparan, dan akuntabel di Wilayah Kerja Balai Kekarantinaan Kesehatan Kelas I Banjarmasin.</p>
    </div>
</div>

<div class="container">
    <!-- Peta Sebaran & Statistik -->
    <h2 class="section-title">Peta Sebaran Fasyankes Kalimantan Selatan</h2>
    <div class="map-wrapper">
        <div id="map-kalsel" class="map-container"></div>

        <div class="map-legend" aria-label="Keterangan warna peta">
            <span class="legend-item"><i class="legend-dot is-aktif"></i>Fasyankes Aktif</span>
            <span class="legend-item"><i class="legend-dot is-nonaktif"></i>Fasyankes Tidak Aktif</span>
            <span class="legend-hint">Arahkan kursor ke wilayah untuk melihat detail</span>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card" style="border-top-color: var(--color-cyan);">
                <h4>Total Fasyankes Terdaftar</h4>
                <h3 id="stat-total"><?php echo $total_reg; ?></h3>
            </div>
            <div class="stat-card" style="border-top-color: var(--color-lime);">
                <h4>Fasyankes Aktif</h4>
                <h3><span id="stat-aktif" style="color: #2e7d32;"><?php echo $total_akt; ?></span></h3>
            </div>
            <div class="stat-card" style="border-top-color: var(--color-orange);">
                <h4>Fasyankes Tidak Aktif</h4>
                <h3><span id="stat-nonaktif" style="color: #c62828;"><?php echo $total_non; ?></span></h3>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- CARD: TOMBOL CEK STOK ICV SINKARKES (LANGSUNG FILTER KALIMANTAN SELATAN) -->
    <!-- ========================================================================= -->
    <div style="background: #ffffff; border-radius: 12px; padding: 25px; margin-top: 30px; border-left: 6px solid var(--color-teal); box-shadow: 0 4px 6px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div>
            <h3 style="margin: 0 0 5px 0; color: #1e293b; font-size: 18px;">Pantau Ketersediaan Stok ICV</h3>
            <p style="margin: 0; color: #64748b; font-size: 14px;">Cek real-time ketersediaan buku ICV / e-ICV di wilayah Kalimantan Selatan melalui portal resmi Sinkarkes Kemenkes RI.</p>
        </div>
        <!-- Diarahkan lewat redirect pintar di bagian atas file ini, sehingga data Kalimantan Selatan langsung tampil -->
        <a href="index.php?aksi=stok_icv" target="_blank" rel="noopener" style="background: var(--color-teal); color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; transition: 0.2s; cursor: pointer;">
            <i class="fas fa-external-link-alt"></i> Lihat Stok ICV Wilayah Kalsel
        </a>
    </div>


    <!-- ========================================================================= -->
    <!-- LAYANAN PUBLIK (DI ATAS FITUR UTAMA) -->
    <!-- ========================================================================= -->
    <h2 class="section-title" style="margin-top: 60px;">Layanan Publik</h2>
    <div class="menu-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
        <div class="menu-card" onclick="window.location.href='form_pengajuan.php'">
            <div class="icon">📝</div>
            <h2>Pengajuan Izin Baru</h2>
            <p>Klik di sini untuk mengisi formulir pendaftaran izin klinik atau fasyankes baru secara online.</p>
        </div>
        <div class="menu-card" onclick="openModal('modalJuknis')">
            <div class="icon">📚</div>
            <h2>Petunjuk Teknis</h2>
            <p>Klik di sini untuk melihat dan mengunduh dokumen panduan persyaratan pengajuan izin.</p>
        </div>
        <div class="menu-card" style="border-top: 4px solid var(--color-orange); position: relative; z-index: 10;">
            <div class="icon">🔍</div>
            <h2>Lacak Pengajuan</h2>
            <p>Masukkan kode tracking (resi) untuk mengetahui status permohonan izin Anda.</p>
            <form action="cek_resi.php" method="GET" style="margin-top: 15px; display:flex; gap:10px; position: relative; z-index: 50;">
                <input type="text" name="resi" required placeholder="Masukkan Kode Resi..." 
                       onclick="event.stopPropagation();" onmousedown="event.stopPropagation();" 
                       style="flex:1; padding:10px; border:1px solid #ccc; border-radius:6px; outline:none; pointer-events: auto; user-select: text; background: white; color: #333;">
                <button type="submit" onclick="event.stopPropagation();" onmousedown="event.stopPropagation();" 
                        style="padding:10px 15px; background:var(--color-orange); color:white; border:none; border-radius:6px; cursor:pointer; font-weight:bold; pointer-events: auto;">
                    Cari
                </button>
            </form>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- FITUR UTAMA (DI BAWAH LAYANAN PUBLIK) -->
    <!-- ========================================================================= -->
    <h2 class="section-title" style="margin-top: 60px;">Fitur Utama dan Menu Aplikasi</h2>
    <p style="text-align: center; color: var(--text-light); margin-top: -20px; margin-bottom: 30px;">
        SI-EPIC menyediakan berbagai menu esensial untuk mendukung operasional harian Fasyankes:
    </p>
    
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <div class="feature-content">
                <h3>Laporan Bulanan (Monthly Reporting)</h3>
                <p>Fasilitas untuk menginput dan mengunggah data capaian pelayanan vaksinasi serta jumlah ICV yang diterbitkan setiap bulannya.</p>
            </div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🔄</div>
            <div class="feature-content">
                <h3>Update Data</h3>
                <p>Menu dinamis bagi Fasyankes untuk memperbarui informasi terkini, mulai dari profil fasyankes hingga stok logistik vaksin.</p>
            </div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📖</div>
            <div class="feature-content">
                <h3>Petunjuk Teknis (Juknis)</h3>
                <p>Repositori digital yang berisi panduan SOP pengajuan izin, pelayanan vaksinasi, dan pelaporan.</p>
            </div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📄</div>
            <div class="feature-content">
                <h3>Format Dokumen</h3>
                <p>Pusat unduhan template atau format dokumen resmi yang dibutuhkan oleh Fasyankes Binaan.</p>
            </div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">⚖️</div>
            <div class="feature-content">
                <h3>Peraturan Perundang-undangan</h3>
                <p>Perpustakaan regulasi yang berisi dasar hukum terkait karantina kesehatan dan vaksinasi internasional.</p>
            </div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">❓</div>
            <div class="feature-content">
                <h3>FAQ (Frequently Asked Questions)</h3>
                <p>Kumpulan solusi atas kendala yang sering dihadapi pengguna secara teknis maupun administratif.</p>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL JUKNIS DINAMIS ================= -->
<div id="modalJuknis" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal('modalJuknis')">&times;</span>
        <div class="modal-header">
            <h2>Dokumen Petunjuk Teknis Publik</h2>
        </div>
        <ul class="doc-list">
            <?php 
            $q_juknis = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = 'juknis_landing' ORDER BY created_at DESC");
            if(mysqli_num_rows($q_juknis) > 0):
                $no = 1;
                while($j = mysqli_fetch_assoc($q_juknis)):
            ?>
            <li style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #eee;">
                <span style="font-weight:600; color:#444;"><?php echo $no++ . '. ' . htmlspecialchars($j['judul_dokumen']); ?></span>
                <a href="uploads/<?php echo htmlspecialchars($j['nama_file']); ?>" target="_blank" class="btn-download" style="background:var(--color-teal); color:white; padding:5px 12px; border-radius:4px; text-decoration:none; font-size:13px; font-weight:bold;">Unduh</a>
            </li>
            <?php endwhile; else: ?>
                <p style="text-align:center; color:#999; padding:20px;">Belum ada dokumen petunjuk teknis yang diunggah.</p>
            <?php endif; ?>
        </ul>
    </div>
</div>

<!-- ========================================================================= -->
<!-- NEW CONTACT SECTION: Sinkron dengan Database "Pengaturan Kontak" -->
<!-- ========================================================================= -->
<?php
// Ambil data kontak secara real-time dari database
$q_kontak_landing = mysqli_query($koneksi, "SELECT * FROM pengaturan_kontak WHERE id_kontak = 1");
$kontak = mysqli_fetch_assoc($q_kontak_landing);
?>
<div class="container" style="margin-top: 60px; margin-bottom: 60px; font-family: 'Figtree', sans-serif;">
    
    <!-- JUDUL UTAMA (Di tengah seperti Layanan Publik) -->
    <h2 class="section-title">Hubungi Kami & Lokasi</h2>
    <p style="text-align: center; color: var(--text-light); margin-top: -20px; margin-bottom: 40px;">
        Informasi alamat, lokasi peta, dan layanan kontak resmi Balai Kekarantinaan Kesehatan Kelas I Banjarmasin.
    </p>

    <!-- KARTU: LOKASI GOOGLE MAPS -->
    <div style="background: #ffffff; border-radius: 12px; padding: 30px; margin-bottom: 25px; border-top: 4px solid #0ea5e9; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
            <div style="font-size: 28px; margin-right: 20px; background: #f0f9ff; padding: 15px; border-radius: 12px;">🗺️</div>
            <div>
                <h3 style="margin: 0 0 5px 0; color: #1e293b; font-size: 20px;">Lokasi Kami</h3>
                <p style="margin: 0; color: #64748b; font-size: 15px; max-width: 800px; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($kontak['alamat'] ?? '')); ?></p>
            </div>
        </div>
        <div style="width: 100%; height: 350px; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
            <?php 
                // Render iframe Google Maps dengan lebar 100% responsif
                $iframe = $kontak['maps_embed'] ?? '';
                $iframe = preg_replace('/width="\d+"/', 'width="100%"', $iframe);
                $iframe = preg_replace('/height="\d+"/', 'height="100%"', $iframe);
                echo $iframe; 
            ?>
        </div>
    </div>

    <!-- KARTU GRID (INFO RESMI & WHATSAPP) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px;">
        
        <!-- Kolom Kiri: Saluran Informasi -->
        <div style="background: #ffffff; border-radius: 12px; padding: 30px; border-top: 4px solid #f59e0b; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 25px 0; color: #1e293b; font-size: 18px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px;">Saluran Informasi Resmi</h3>
            
            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="font-size: 20px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; margin-right: 15px; background: #fffbeb; border-radius: 10px; border: 1px solid #fde68a; color: #d97706;"><i class="fas fa-phone-alt"></i></div>
                <div>
                    <div style="color: #64748b; font-size: 13px; font-weight: 600; margin-bottom: 3px;">Telepon Kantor</div>
                    <div style="color: #1e293b; font-weight: 800; font-size: 16px;"><?php echo htmlspecialchars($kontak['telepon'] ?? ''); ?></div>
                </div>
            </div>

            <div style="display: flex; align-items: center; margin-bottom: 25px;">
                <div style="font-size: 20px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; margin-right: 15px; background: #eff6ff; border-radius: 10px; border: 1px solid #bfdbfe; color: #2563eb;"><i class="fas fa-envelope"></i></div>
                <div>
                    <div style="color: #64748b; font-size: 13px; font-weight: 600; margin-bottom: 3px;">Email Pelayanan</div>
                    <div style="color: #1e293b; font-weight: 800; font-size: 15px;"><?php echo htmlspecialchars($kontak['email'] ?? ''); ?></div>
                </div>
            </div>

            <div style="display: flex; align-items: center; margin-top: 30px; padding-top: 20px; border-top: 1px dashed #e2e8f0;">
                <div style="font-size: 20px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; margin-right: 15px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; color: #475569;"><i class="fas fa-clock"></i></div>
                <div>
                    <div style="color: #64748b; font-size: 13px; font-weight: 600; margin-bottom: 3px;">Jam Operasional</div>
                    <div style="color: #6366f1; font-weight: 800; font-size: 15px;"><?php echo htmlspecialchars($kontak['jam_operasional'] ?? ''); ?></div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Layanan WA -->
        <div style="background: #ffffff; border-radius: 12px; padding: 30px; border-top: 4px solid #10b981; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 25px 0; color: #1e293b; font-size: 18px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px;">Layanan Chat WhatsApp</h3>
            
            <!-- WA 1 (Fasyankes) -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <div style="color: #d97706; font-size: 11px; font-weight: 800; text-transform: uppercase; margin-bottom: 5px;"><?php echo htmlspecialchars($kontak['label_wa_1'] ?? 'Urusan Fasyankes'); ?></div>
                        <div style="color: #1e293b; font-weight: 800; font-size: 18px;">+<?php echo htmlspecialchars($kontak['whatsapp'] ?? ''); ?></div>
                    </div>
                    <div style="font-size: 32px; color: #10b981;"><i class="fab fa-whatsapp"></i></div>
                </div>
                <a href="https://wa.me/<?php echo htmlspecialchars($kontak['whatsapp'] ?? ''); ?>" target="_blank" style="display: block; width: 100%; text-align: center; background: #10b981; color: #fff; padding: 12px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 14px; transition: 0.2s;">Mulai Chat (WA 1)</a>
            </div>

            <!-- WA 2 (Umum) -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <div style="color: #0d9488; font-size: 11px; font-weight: 800; text-transform: uppercase; margin-bottom: 5px;"><?php echo htmlspecialchars($kontak['label_wa_2'] ?? 'Urusan Umum / Lainnya'); ?></div>
                        <div style="color: #1e293b; font-weight: 800; font-size: 18px;">+<?php echo htmlspecialchars($kontak['whatsapp_2'] ?? ''); ?></div>
                    </div>
                    <div style="font-size: 32px; color: #0ea5e9;"><i class="fab fa-whatsapp"></i></div>
                </div>
                <a href="https://wa.me/<?php echo htmlspecialchars($kontak['whatsapp_2'] ?? ''); ?>" target="_blank" style="display: block; width: 100%; text-align: center; background: #0ea5e9; color: #fff; padding: 12px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 14px; transition: 0.2s;">Mulai Chat (WA 2)</a>
            </div>
        </div>

    </div>
</div>

<script>
// Mengambil data real-time lalu menyerahkannya ke peta
document.addEventListener("DOMContentLoaded", function () {
    function setText(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    fetch('api/get_data_sebaran.php')
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data || data.status !== 'success') return;

            // Statistik angka di kotak bawah peta
            setText('stat-total', data.stats.total_terdaftar);
            setText('stat-aktif', data.stats.total_aktif);
            setText('stat-nonaktif', data.stats.total_tidak_aktif);

            // Data per wilayah -> label peta (kotak Aktif & Tidak aktif) + warna hover
            window.dataAktif = data.sebaran;
            if (typeof window.updateMapLabels === 'function') {
                window.updateMapLabels();
            }
        })
        .catch(function (err) { console.error('Gagal memuat data real-time:', err); });
});
</script>

<?php include 'includes/footer_landing.php'; ?>