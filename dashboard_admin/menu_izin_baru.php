<?php
include __DIR__ . '/../config/koneksi.php';
$pesan_notif = "";

// PROSES UPLOAD JUKNIS PUBLIK
if (isset($_POST['upload_juknis_publik'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul_juknis']);
    $nama_file = time() . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES['file_juknis']['name']);
    $tmp_file = $_FILES['file_juknis']['tmp_name'];
    if (move_uploaded_file($tmp_file, __DIR__ . '/../uploads/' . $nama_file)) {
        mysqli_query($koneksi, "INSERT INTO dokumen_publik (judul_dokumen, kategori, nama_file, diunggah_oleh) VALUES ('$judul', 'juknis_landing', '$nama_file', '{$_SESSION['id_user']}')");
        $pesan_notif = "<div class='alert-success'>Juknis Layanan Publik berhasil diunggah.</div>";
    }
}

// PROSES HAPUS JUKNIS
if (isset($_GET['hapus_juknis'])) {
    $id_hapus = intval($_GET['hapus_juknis']);
    $q_file = mysqli_query($koneksi, "SELECT nama_file FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    if (mysqli_num_rows($q_file) > 0) {
        $file_name = mysqli_fetch_assoc($q_file)['nama_file'];
        if (file_exists(__DIR__ . '/../uploads/' . $file_name)) unlink(__DIR__ . '/../uploads/' . $file_name);
        mysqli_query($koneksi, "DELETE FROM dokumen_publik WHERE id_dokumen = '$id_hapus'");
    }
    echo "<script>window.location.href = 'index.php?menu=izin_baru';</script>"; exit;
}

// PROSES KIRIM KEPUTUSAN (TERIMA / TOLAK)
if (isset($_POST['kirim_balasan'])) {
    $id_pengajuan = intval($_POST['id_pengajuan']);
    $status_baru = $_POST['status_pengajuan'];
    $alasan = mysqli_real_escape_string($koneksi, $_POST['alasan_penolakan'] ?? '');
    
    // Inisialisasi variabel tambahan
    $no_surat = "-";
    $masa_kadaluarsa = NULL;
    $file_izin = "";

    // JIKA DITERIMA: Ambil input No Surat, Tanggal, & File PDF
    if ($status_baru === 'diterima') {
        $no_surat = mysqli_real_escape_string($koneksi, $_POST['nomor_surat_izin']);
        $masa_kadaluarsa = mysqli_real_escape_string($koneksi, $_POST['masa_kadaluarsa_izin']);
        
        if (isset($_FILES['file_izin_terbit']) && $_FILES['file_izin_terbit']['name'] != '') {
            $file_izin = time() . '_izin_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES['file_izin_terbit']['name']);
            move_uploaded_file($_FILES['file_izin_terbit']['tmp_name'], __DIR__ . '/../uploads/' . $file_izin);
        }
        $q_update = "UPDATE pengajuan_izin_baru SET status_pengajuan = '$status_baru', file_izin_terbit = '$file_izin', alasan_penolakan = NULL, nomor_surat_izin = '$no_surat', masa_kadaluarsa_izin = '$masa_kadaluarsa' WHERE id_pengajuan = '$id_pengajuan'";
    } 
    // JIKA DITOLAK: No Surat '-' dan Tanggal NULL
    elseif ($status_baru === 'ditolak') { 
        $q_update = "UPDATE pengajuan_izin_baru SET status_pengajuan = '$status_baru', alasan_penolakan = '$alasan', file_izin_terbit = NULL, nomor_surat_izin = '-', masa_kadaluarsa_izin = NULL WHERE id_pengajuan = '$id_pengajuan'";
    }

    mysqli_query($koneksi, $q_update);
    $pesan_notif = "<div class='alert-success'>Status pengajuan izin berhasil diperbarui.</div>";
}

$juknis_publik = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = 'juknis_landing' ORDER BY created_at DESC");
$query_pengajuan = mysqli_query($koneksi, "SELECT * FROM pengajuan_izin_baru ORDER BY created_at DESC");
?>

<div class="card-box" style="border-left: 6px solid var(--color-cyan);">
    <h2>Layanan Publik & Pengajuan Izin Baru</h2>
    <p style="color: var(--text-muted); margin-top: 5px;">Kelola file Juknis untuk masyarakat dan tinjau permohonan izin Fasyankes baru.</p>
</div>

<?php echo $pesan_notif; ?>

<div class="card-box">
    <h3 style="margin-bottom: 15px;">Kelola Petunjuk Teknis (Landing Page)</h3>
    <form action="" method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end;">
            <div class="form-group-admin" style="margin-bottom: 0;">
                <label>Judul Juknis / Persyaratan</label>
                <input type="text" name="judul_juknis" required>
            </div>
            <div class="form-group-admin" style="margin-bottom: 0;">
                <label>File (PDF)</label>
                <input type="file" name="file_juknis" required accept=".pdf,.doc,.docx" style="background: rgba(0,0,0,0.2);">
            </div>
            <button type="submit" name="upload_juknis_publik" class="btn-submit-admin" style="height: 42px;">Upload Juknis</button>
        </div>
    </form>
    
    <table>
        <thead><tr><th>Judul Juknis</th><th>File</th><th style="text-align:center;">Aksi</th></tr></thead>
        <tbody>
            <?php while($jp = mysqli_fetch_assoc($juknis_publik)): ?>
            <tr>
                <td><?php echo htmlspecialchars($jp['judul_dokumen']); ?></td>
                <td><a href="../uploads/<?php echo htmlspecialchars($jp['nama_file']); ?>" target="_blank" style="color: var(--color-cyan);">Lihat PDF</a></td>
                <td style="text-align:center;"><a href="index.php?menu=izin_baru&hapus_juknis=<?php echo $jp['id_dokumen']; ?>" class="btn-aksi btn-rej">Hapus</a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="card-box" style="border-top: 4px solid var(--color-orange);">
    <h3 style="margin-bottom: 15px;">Daftar Pengajuan Izin Fasyankes Baru</h3>
    
    <?php if (isset($_GET['proses_id'])): 
        $id_p = intval($_GET['proses_id']);
        $detail = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengajuan_izin_baru WHERE id_pengajuan = '$id_p'"));
    ?>
        <div style="background: rgba(0,0,0,0.2); padding: 20px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid var(--color-orange);">
            <h4 style="margin-bottom: 15px;">Proses Keputusan: <?php echo htmlspecialchars($detail['nama_instansi']); ?></h4>
            <form action="index.php?menu=izin_baru" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_pengajuan" value="<?php echo $detail['id_pengajuan']; ?>">
                
                <div class="form-group-admin">
                    <label>Keputusan Peninjauan</label>
                    <select name="status_pengajuan" id="status_keputusan" required onchange="toggleInputs()">
                        <option value="">-- Pilih Keputusan --</option>
                        <option value="diterima">Diterima & Terbitkan Izin</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
                
                <!-- BLOK INPUT JIKA DITERIMA (NO SURAT, TGL KADALUARSA, FILE PDF) -->
                <div id="input_diterima" style="display: none; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group-admin" style="margin-bottom: 0;">
                            <label style="color: var(--color-cyan);">Nomor Surat Izin</label>
                            <input type="text" name="nomor_surat_izin" id="no_surat" placeholder="Contoh: BKK/IZIN/001/2026">
                        </div>
                        <div class="form-group-admin" style="margin-bottom: 0;">
                            <label style="color: var(--color-cyan);">Masa Kadaluarsa Izin</label>
                            <input type="date" name="masa_kadaluarsa_izin" id="tgl_kadaluarsa">
                        </div>
                    </div>
                    <div class="form-group-admin" style="margin-top: 15px; margin-bottom: 0;">
                        <label style="color: var(--color-cyan);">Upload Surat Izin Resmi (PDF) - Akan diunduh pemohon</label>
                        <input type="file" name="file_izin_terbit" id="file_pdf" accept=".pdf" style="background: rgba(0,0,0,0.3);">
                    </div>
                </div>

                <!-- BLOK INPUT JIKA DITOLAK -->
                <div class="form-group-admin" id="input_alasan" style="display: none;">
                    <label style="color: var(--color-red);">Alasan Penolakan</label>
                    <textarea name="alasan_penolakan" id="alasan" rows="3" placeholder="Jelaskan alasan penolakan..."></textarea>
                </div>

                <button type="submit" name="kirim_balasan" class="btn-submit-admin" style="background: var(--color-orange);">Simpan Keputusan</button>
                <a href="index.php?menu=izin_baru" class="btn-aksi" style="background: #64748b; margin-left:10px;">Batal</a>
            </form>
        </div>
        <script>
            function toggleInputs() {
                var status = document.getElementById('status_keputusan').value;
                var blokTerima = document.getElementById('input_diterima');
                var blokTolak = document.getElementById('input_alasan');
                
                if (status === 'diterima') {
                    blokTerima.style.display = 'block';
                    blokTolak.style.display = 'none';
                    // Wajib diisi jika diterima
                    document.getElementById('no_surat').required = true;
                    document.getElementById('tgl_kadaluarsa').required = true;
                    document.getElementById('file_pdf').required = true;
                    document.getElementById('alasan').required = false;
                } else if (status === 'ditolak') {
                    blokTerima.style.display = 'none';
                    blokTolak.style.display = 'block';
                    // Wajib diisi jika ditolak
                    document.getElementById('no_surat').required = false;
                    document.getElementById('tgl_kadaluarsa').required = false;
                    document.getElementById('file_pdf').required = false;
                    document.getElementById('alasan').required = true;
                } else {
                    blokTerima.style.display = 'none';
                    blokTolak.style.display = 'none';
                }
            }
        </script>
    <?php endif; ?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kode Tracking</th>
                    <th>Pemohon & Instansi</th>
                    <th>No. Surat & Exp</th>
                    <th>Berkas</th>
                    <th>Status</th>
                    <th style="text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($p = mysqli_fetch_assoc($query_pengajuan)): ?>
                <tr>
                    <td><b><?php echo htmlspecialchars($p['kode_tracking']); ?></b></td>
                    <td><b><?php echo htmlspecialchars($p['nama_instansi']); ?></b><br><span style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars($p['nama_pemohon']); ?></span></td>
                    
                    <!-- KOLOM BARU UNTUK NO SURAT & EXP -->
                    <td style="font-size: 13px;">
                        <?php if ($p['status_pengajuan'] === 'diterima' && !empty($p['nomor_surat_izin']) && $p['nomor_surat_izin'] != '-'): ?>
                            <strong style="color: var(--color-cyan);"><?php echo htmlspecialchars($p['nomor_surat_izin']); ?></strong><br>
                            <span style="color: var(--color-orange); font-size: 11px;">Exp: <?php echo date('d M Y', strtotime($p['masa_kadaluarsa_izin'])); ?></span>
                        <?php elseif ($p['status_pengajuan'] === 'diproses'): ?>
                            <span style="color:var(--text-muted); font-style:italic;">Menunggu...</span>
                        <?php else: ?>
                            <span style="color:var(--text-muted);"> - </span>
                        <?php endif; ?>
                    </td>

                    <td style="font-size:12px;">
                        <?php if(!empty($p['file_persyaratan'])): ?>
                            <a href="../uploads/<?php echo htmlspecialchars($p['file_persyaratan']); ?>" target="_blank" style="color:var(--color-cyan); margin-right:10px;">[Surat]</a>
                        <?php endif; ?>
                        <?php if(!empty($p['lampiran_tambahan'])): ?>
                            <a href="../uploads/<?php echo htmlspecialchars($p['lampiran_tambahan']); ?>" target="_blank" style="color:var(--color-orange);">[Lampiran]</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($p['status_pengajuan'] === 'diterima'): ?> <span class="badge-aktif">DITERIMA</span>
                        <?php elseif($p['status_pengajuan'] === 'diproses'): ?> <span class="badge-pending">DIPROSES</span>
                        <?php else: ?> <span class="badge-nonaktif">DITOLAK</span> <?php endif; ?>
                    </td>
                    <td style="text-align:center;">
                        <?php if($p['status_pengajuan'] === 'diproses'): ?>
                            <a href="index.php?menu=izin_baru&proses_id=<?php echo $p['id_pengajuan']; ?>" class="btn-aksi" style="background:var(--color-orange);">Proses</a>
                        <?php else: ?> <span style="color:var(--text-muted); font-size:12px;">Selesai</span> <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>