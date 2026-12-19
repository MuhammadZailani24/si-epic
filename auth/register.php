<?php
include __DIR__ . '/../config/koneksi.php';

// =========================================================================
// BLOK AJAX: TARIK DATA OTOMATIS BERDASARKAN NOMOR SURAT IZIN
// =========================================================================
if (isset($_GET['aksi']) && $_GET['aksi'] == 'cek_izin') {
    header('Content-Type: application/json');
    $no_surat = trim($_GET['no_surat'] ?? '');
    
    $stmt = mysqli_prepare($koneksi, "SELECT id_pengajuan, nama_instansi, kontak, masa_kadaluarsa_izin 
                                      FROM pengajuan_izin_baru 
                                      WHERE TRIM(nomor_surat_izin) = ? AND status_pengajuan = 'diterima' LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $no_surat);
    mysqli_stmt_execute($stmt);
    $cek = mysqli_stmt_get_result($stmt);
    
    if ($cek && mysqli_num_rows($cek) > 0) {
        $data = mysqli_fetch_assoc($cek);
        $kontak_email = trim((string)($data['kontak'] ?? ''));
        $email_valid  = filter_var($kontak_email, FILTER_VALIDATE_EMAIL) ? $kontak_email : '';
        mysqli_stmt_close($stmt);

        echo json_encode([
            'status' => 'valid', 
            'pesan'  => '✅ Nomor Surat ditemukan! Data otomatis terisi.',
            'data'   => [
                'nama_fasyankes'  => $data['nama_instansi'],
                'email'           => $email_valid,
                'masa_kadaluarsa' => $data['masa_kadaluarsa_izin']
            ]
        ]);
    } else {
        if ($stmt) mysqli_stmt_close($stmt);
        echo json_encode(['status' => 'invalid', 'pesan' => '❌ Izin tidak ditemukan / belum disetujui.']);
    }
    exit;
}

$query_kab = mysqli_query($koneksi, "SELECT * FROM kabupaten_kota ORDER BY nama_kabupaten ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun Fasyankes | SI-EPIC</title>
    <link rel="icon" type="image/webp" href="../assets/img/logo_si-epic.webp">
    <link rel="stylesheet" href="../assets/css/style_landing.css">
    <link rel="stylesheet" href="../assets/css/style_auth.css">
    <style>
        .input-readonly {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            cursor: not-allowed;
            pointer-events: none;
        }
    </style>
</head>
<body>

<div class="auth-container" style="padding: 40px 20px;">
    <div class="auth-card" style="max-width: 600px;">
        <div class="auth-header">
            <?php if(isset($_GET['pesan'])): ?>
                <?php if($_GET['pesan'] == 'username_sudah_ada'): ?>
                    <div class="alert-error" style="background-color: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">Username sudah digunakan, silakan pilih username lain!</div>
                <?php elseif($_GET['pesan'] == 'gagal_validasi'): ?>
                    <div class="alert-error" style="background-color:#ffebee;color:#c62828;padding:12px;border-radius:8px;font-size:14px;text-align:center;">Periksa kembali seluruh kolom pendaftaran, email, dan wilayah. Password maksimal 72 byte.</div>
                <?php elseif($_GET['pesan'] == 'gagal'): ?>
                    <div class="alert-error" style="background-color: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">Terjadi kesalahan sistem saat mendaftar.</div>
                <?php elseif($_GET['pesan'] == 'izin_tidak_valid'): ?>
                    <div class="alert-error" style="background-color: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; font-size: 14px; text-align: center; margin-bottom: 20px; font-weight: 600;">Pendaftaran Ditolak! Nomor Surat Izin tidak valid.</div>
                <?php endif; ?>
            <?php endif; ?>
            <h2>SI-<span>EPIC</span></h2>
            <p>Pendaftaran Akun Fasilitas Pelayanan Kesehatan (Fasyankes)</p>
        </div>

        <form action="proses_register.php" method="POST">
            <!-- 1. Nama Fasyankes (Otomatis Readonly) -->
            <div class="form-group">
                <label>Nama Fasyankes (Otomatis)</label>
                <input type="text" name="nama_fasyankes" id="nama_fasyankes" required class="input-readonly" readonly placeholder="Terisi otomatis setelah ketik No Surat">
            </div>

            <!-- 2. Email Terdaftar (Otomatis dari kolom kontak pengajuan izin baru) -->
            <div class="form-group">
                <label id="label_email">Email Terdaftar (Otomatis)</label>
                <input type="email" name="email" id="email" required class="input-readonly" readonly placeholder="Terisi otomatis dari email pengajuan izin">
            </div>

            <!-- 3. Nama Pimpinan (Manual) -->
            <div class="form-group">
                <label>Nama Pimpinan / Pemilik Fasyankes</label>
                <input type="text" name="nama_pimpinan" required placeholder="Masukkan nama lengkap pimpinan">
            </div>

            <!-- 4. Lokasi (Manual) -->
            <div class="form-group">
                <label>Lokasi Fasyankes (Kabupaten/Kota)</label>
                <select name="id_kabupaten" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; background-color: var(--bg-light);">
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <?php while($kab = mysqli_fetch_assoc($query_kab)): ?>
                        <option value="<?php echo $kab['id_kabupaten']; ?>"><?php echo $kab['nama_kabupaten']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- 5. Nomor Surat (Manual & Trigger Otomatis) -->
            <div class="form-group" style="position: relative;">
                <label style="color: #047857; font-weight: 700;">Nomor Surat Izin Dari BKK Kelas 1 Banjarmasin</label>
                <input type="text" name="no_surat_izin" id="no_surat_izin" required placeholder="Ketik nomor surat izin di sini..." style="border: 2px solid #10b981;">
                <div id="izin_msg" style="min-height: 20px; margin-top: 5px;"></div>
            </div>

            <!-- 6. Masa Kadaluarsa (Otomatis Readonly) -->
            <div class="form-group">
                <label>Masa Kadaluarsa Izin (Otomatis)</label>
                <input type="date" name="masa_berlaku_izin" id="masa_berlaku_izin" required class="input-readonly" readonly>
            </div>

            <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
            
            <!-- 7 & 8. Username dan Password -->
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Buat username untuk login">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Buat password rahasia">
            </div>
            
            <button type="submit" id="btn_submit_register" class="btn-submit" style="opacity: 0.5; cursor: not-allowed;" disabled>Daftar Sekarang</button>
        </form>

        <div class="auth-footer">
            <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
            <p style="margin-top: 10px;"><a href="../index.php">&larr; Kembali ke Beranda Utama</a></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const noSuratInput = document.getElementById('no_surat_izin');
    const msgBox = document.getElementById('izin_msg');
    const btnSubmit = document.getElementById('btn_submit_register');
    
    // Target Otomatis
    const namaFasyankesInput = document.getElementById('nama_fasyankes');
    const emailInput = document.getElementById('email');
    const labelEmail = document.getElementById('label_email');
    const tglInput = document.getElementById('masa_berlaku_izin');

    function fetchIzinData() {
        const noSurat = noSuratInput.value.trim();
        
        if (noSurat.length > 3) {
            msgBox.innerHTML = '<span style="color:#f59e0b; font-size: 13px; font-weight: bold;">⏳ Memeriksa izin...</span>';
            
            fetch(`register.php?aksi=cek_izin&no_surat=${encodeURIComponent(noSurat)}`)
            .then(res => res.json())
            .then(data => {
                if(data.status === 'valid') {
                    msgBox.innerHTML = `<span style="color:#10b981; font-size: 13.5px; font-weight:bold;">${data.pesan}</span>`;
                    
                    namaFasyankesInput.value = data.data.nama_fasyankes;
                    tglInput.value = data.data.masa_kadaluarsa;

                    if (data.data.email && data.data.email.trim() !== '') {
                        emailInput.value = data.data.email.trim();
                        emailInput.readOnly = true;
                        emailInput.classList.add('input-readonly');
                        labelEmail.textContent = 'Email Terdaftar (Otomatis)';
                    } else {
                        emailInput.value = '';
                        emailInput.readOnly = false;
                        emailInput.classList.remove('input-readonly');
                        emailInput.placeholder = 'Masukkan email / Gmail aktif fasyankes';
                        labelEmail.textContent = 'Email / Gmail Aktif Fasyankes *';
                    }
                    
                    btnSubmit.disabled = false;
                    btnSubmit.style.opacity = '1';
                    btnSubmit.style.cursor = 'pointer';
                } else {
                    msgBox.innerHTML = `<span style="color:#ef4444; font-size: 13.5px; font-weight:bold;">${data.pesan}</span>`;
                    kosongkanData();
                }
            }).catch(err => {
                msgBox.innerHTML = '<span style="color:#ef4444; font-size: 13px;">Terjadi kesalahan sistem.</span>';
                kosongkanData();
            });
        } else {
            msgBox.innerHTML = '';
            kosongkanData();
        }
    }

    function kosongkanData() {
        namaFasyankesInput.value = '';
        emailInput.value = '';
        emailInput.readOnly = true;
        emailInput.classList.add('input-readonly');
        emailInput.placeholder = 'Terisi otomatis dari email pengajuan izin';
        labelEmail.textContent = 'Email Terdaftar (Otomatis)';
        tglInput.value = '';
        btnSubmit.disabled = true;
        btnSubmit.style.opacity = '0.5';
        btnSubmit.style.cursor = 'not-allowed';
    }

    let typingTimer;
    noSuratInput.addEventListener('input', function() {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(fetchIzinData, 600);
    });
});
</script>

</body>
</html>