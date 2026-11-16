<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";

// =========================================================================
// AUTO-PATCH DATABASE: Buat tabel & pastikan kolom baru tersedia
// =========================================================================
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'pengaturan_kontak'");
if(mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "
        CREATE TABLE pengaturan_kontak (
            id_kontak INT PRIMARY KEY AUTO_INCREMENT,
            alamat TEXT,
            telepon VARCHAR(50),
            email VARCHAR(100),
            whatsapp VARCHAR(50),
            label_wa_1 VARCHAR(100),
            whatsapp_2 VARCHAR(50),
            label_wa_2 VARCHAR(100),
            maps_embed TEXT,
            jam_operasional VARCHAR(100),
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    // Insert default data
    mysqli_query($koneksi, "INSERT INTO pengaturan_kontak (id_kontak, alamat, telepon, email, whatsapp, label_wa_1, whatsapp_2, label_wa_2, maps_embed, jam_operasional) 
                            VALUES (1, 'Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan', '(0511) 3353948', 'balaikarkesbanjarmasin@kemkes.go.id', '6281234567890', 'Urusan Fasyankes', '6280987654321', 'Urusan Umum / Lainnya', '', 'Senin - Jumat: 08:00 - 16:00 WITA')");
} else {
    // Pastikan kolom baru (whatsapp_2, label_wa_1, label_wa_2, maps_embed) sudah ada di tabel lama
    $cek_wa2 = mysqli_query($koneksi, "SHOW COLUMNS FROM pengaturan_kontak LIKE 'whatsapp_2'");
    if(mysqli_num_rows($cek_wa2) == 0) {
        mysqli_query($koneksi, "ALTER TABLE pengaturan_kontak ADD whatsapp_2 VARCHAR(50) NULL AFTER whatsapp");
        mysqli_query($koneksi, "ALTER TABLE pengaturan_kontak ADD maps_embed TEXT NULL AFTER whatsapp_2");
    }
    // Cek kolom label keterangan WA
    $cek_label_wa = mysqli_query($koneksi, "SHOW COLUMNS FROM pengaturan_kontak LIKE 'label_wa_1'");
    if(mysqli_num_rows($cek_label_wa) == 0) {
        mysqli_query($koneksi, "ALTER TABLE pengaturan_kontak ADD label_wa_1 VARCHAR(100) NULL DEFAULT 'Urusan Fasyankes' AFTER whatsapp");
        mysqli_query($koneksi, "ALTER TABLE pengaturan_kontak ADD label_wa_2 VARCHAR(100) NULL DEFAULT 'Urusan Umum / Lainnya' AFTER whatsapp_2");
    }
}

// =========================================================================
// PROSES UPDATE KONTAK
// =========================================================================
if (isset($_POST['simpan_kontak'])) {
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $telepon = mysqli_real_escape_string($koneksi, $_POST['telepon']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $whatsapp = mysqli_real_escape_string($koneksi, $_POST['whatsapp']);
    $label_wa_1 = mysqli_real_escape_string($koneksi, $_POST['label_wa_1']);
    $whatsapp_2 = mysqli_real_escape_string($koneksi, $_POST['whatsapp_2']);
    $label_wa_2 = mysqli_real_escape_string($koneksi, $_POST['label_wa_2']);
    $jam_operasional = mysqli_real_escape_string($koneksi, $_POST['jam_operasional']);
    // Mengamankan tag iframe Google Maps
    $maps_embed = mysqli_real_escape_string($koneksi, $_POST['maps_embed']);

    $update = mysqli_query($koneksi, "UPDATE pengaturan_kontak SET 
        alamat = '$alamat', 
        telepon = '$telepon', 
        email = '$email', 
        whatsapp = '$whatsapp', 
        label_wa_1 = '$label_wa_1', 
        whatsapp_2 = '$whatsapp_2', 
        label_wa_2 = '$label_wa_2', 
        maps_embed = '$maps_embed',
        jam_operasional = '$jam_operasional' 
        WHERE id_kontak = 1");

    if ($update) {
        $pesan_notif = "<div class='alert-success'>Informasi Kontak & Lokasi berhasil diperbarui! Perubahan langsung tampil di halaman Fasyankes.</div>";
    } else {
        $pesan_notif = "<div class='alert-error'>Gagal memperbarui informasi kontak.</div>";
    }
}

// =========================================================================
// AMBIL DATA KONTAK SAAT INI
// =========================================================================
$q_kontak = mysqli_query($koneksi, "SELECT * FROM pengaturan_kontak WHERE id_kontak = 1");
$d_kontak = mysqli_fetch_assoc($q_kontak);
?>

<div class="card-box" style="border-left: 6px solid var(--color-orange);">
    <h2 style="color: var(--text-main);">Atur Informasi Kontak & Lokasi</h2>
    <p style="color: var(--text-muted); margin-top: 5px;">Kelola informasi alamat, email, telepon, keterangan dua nomor WhatsApp, serta sematan Google Maps resmi BKK Kelas 1 Banjarmasin.</p>
</div>

<?php echo $pesan_notif; ?>

<div class="card-box" style="border-top: 4px solid var(--primary);">
    <form action="index.php?menu=atur_kontak" method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group-admin" style="grid-column: span 2;">
                <label>Alamat Lengkap Kantor</label>
                <textarea name="alamat" rows="3" required style="width: 100%; padding: 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2);"><?php echo htmlspecialchars($d_kontak['alamat'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group-admin" style="grid-column: span 2;">
                <label>Sematan (Embed) Google Maps HTML <small style="color: var(--primary); font-weight: normal;">(Copy tag &lt;iframe&gt; dari Google Maps)</small></label>
                <textarea name="maps_embed" rows="3" placeholder='<iframe src="https://www.google.com/maps/embed?..." width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>' style="width: 100%; padding: 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface-2);"><?php echo htmlspecialchars($d_kontak['maps_embed'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group-admin">
                <label>Nomor Telepon Kantor</label>
                <input type="text" name="telepon" value="<?php echo htmlspecialchars($d_kontak['telepon'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group-admin">
                <label>Alamat Email Resmi</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($d_kontak['email'] ?? ''); ?>" required>
            </div>
            
            <!-- WhatsApp 1 -->
            <div class="form-group-admin">
                <label>Keterangan WA 1 <span style="color: var(--color-orange);">(Misal: Urusan Fasyankes)</span></label>
                <input type="text" name="label_wa_1" value="<?php echo htmlspecialchars($d_kontak['label_wa_1'] ?? 'Urusan Fasyankes'); ?>" required>
            </div>
            <div class="form-group-admin">
                <label>Nomor WhatsApp 1</label>
                <input type="text" name="whatsapp" value="<?php echo htmlspecialchars($d_kontak['whatsapp'] ?? ''); ?>" required placeholder="Contoh: 6281234567890">
                <small style="color: var(--text-muted);">Gunakan format 62 (Tanpa + atau 0).</small>
            </div>

            <!-- WhatsApp 2 -->
            <div class="form-group-admin">
                <label>Keterangan WA 2 <span style="color: var(--color-teal);">(Misal: Urusan Umum)</span></label>
                <input type="text" name="label_wa_2" value="<?php echo htmlspecialchars($d_kontak['label_wa_2'] ?? 'Urusan Umum / Lainnya'); ?>" required>
            </div>
            <div class="form-group-admin">
                <label>Nomor WhatsApp 2</label>
                <input type="text" name="whatsapp_2" value="<?php echo htmlspecialchars($d_kontak['whatsapp_2'] ?? ''); ?>" required placeholder="Contoh: 6280987654321">
                <small style="color: var(--text-muted);">Gunakan format 62 (Tanpa + atau 0).</small>
            </div>
            
            <div class="form-group-admin" style="grid-column: span 2;">
                <label>Jam Operasional Pelayanan</label>
                <input type="text" name="jam_operasional" value="<?php echo htmlspecialchars($d_kontak['jam_operasional'] ?? ''); ?>" required>
            </div>
        </div>
        
        <button type="submit" name="simpan_kontak" class="btn-submit-admin" style="background: linear-gradient(135deg, var(--primary), var(--primary-2)); width: 100%; margin-top: 20px; font-size: 16px; padding: 14px;">Simpan Perubahan Kontak</button>
    </form>
</div>