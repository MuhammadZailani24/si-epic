<?php
include __DIR__ . '/../config/koneksi.php';

$kab_id       = isset($_GET['kab_id']) ? intval($_GET['kab_id']) : 0;
$faskes_id    = isset($_GET['faskes_id']) ? intval($_GET['faskes_id']) : 0;
$highlight_id = isset($_GET['highlight_id']) ? intval($_GET['highlight_id']) : 0;
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2>Monitoring Laporan Bulanan Fasyankes</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pantau, tinjau, dan unduh dokumen laporan bulanan yang dikirimkan oleh Fasyankes.</p>
</div>

<?php if ($faskes_id > 0): 
    // LEVEL 3: LIHAT DETAIL LAPORAN MILIK 1 FASYANKES
    $q_faskes = mysqli_query($koneksi, "SELECT f.*, k.nama_kabupaten FROM fasyankes f JOIN kabupaten_kota k ON f.id_kabupaten = k.id_kabupaten WHERE f.id_fasyankes = '$faskes_id'");
    $d_faskes = mysqli_fetch_assoc($q_faskes);
    
    $q_laporan = mysqli_query($koneksi, "SELECT * FROM laporan_bulanan WHERE id_fasyankes = '$faskes_id' ORDER BY tahun_lapor DESC, created_at DESC, id_laporan DESC");
?>
    <a href="index.php?menu=laporan&kab_id=<?php echo $d_faskes['id_kabupaten']; ?>" class="btn-action" style="background: #ff5252; padding: 10px 15px; border-radius: 6px; color: white; text-decoration: none; display: inline-block; margin-bottom: 20px; font-weight: bold;">&larr; Kembali ke Daftar Fasyankes</a>

    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Riwayat Laporan: <span style="color: var(--color-teal);"><?php echo htmlspecialchars($d_faskes['nama_fasyankes']); ?></span></h3>
        
        <?php if (mysqli_num_rows($q_laporan) > 0): ?>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Tgl & Jam Dikirim</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Periode Laporan</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Status</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: center;">Berkas Laporan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $row_idx = 0;
                    while ($l = mysqli_fetch_assoc($q_laporan)): 
                        $row_idx++;
                        $is_highlighted = ($highlight_id > 0 && intval($l['id_laporan']) === $highlight_id) || ($highlight_id === 0 && isset($_GET['faskes_id']) && $row_idx === 1);
                        $waktu_upload = !empty($l['created_at']) ? $l['created_at'] : $l['tanggal_lapor'];
                        $jam_upload   = !empty($l['created_at']) ? date('H:i', strtotime($l['created_at'])) . ' WITA' : '-';
                    ?>
                    <tr <?php echo $is_highlighted ? 'id="highlightedLaporan" style="background: rgba(13, 148, 136, 0.12);"' : ''; ?>>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;">
                            <div style="font-weight: 700; color: var(--text-main);">
                                <?php echo date('d M Y', strtotime($waktu_upload)); ?>
                            </div>
                            <div style="font-size: 12px; color: var(--color-teal); font-weight: 700; margin-top: 2px;">
                                Jam <?php echo $jam_upload; ?>
                            </div>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($l['bulan_lapor'] . ' ' . $l['tahun_lapor']); ?></b></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;">
                            <?php if ($l['status_laporan'] == 'Laporan Pertama'): ?>
                                <span class="badge-aktif" style="background: var(--color-teal); color: white;">Pertama</span>
                            <?php else: ?>
                                <span class="badge-pending" style="background: var(--color-orange); color: white;">Revisi</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                            <a href="../uploads/laporan/<?php echo htmlspecialchars($l['file_laporan']); ?>" target="_blank" class="btn-action" style="background: #555; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px; margin-right: 5px;">Lihat PDF</a>
                            <a href="../uploads/laporan/<?php echo htmlspecialchars($l['file_laporan']); ?>" download class="btn-action" style="background: var(--color-teal); padding: 6px 12px; border-radius: 4px; text-decoration: none; color: white; font-size: 12px;">Unduh</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-light); padding: 20px;">Fasyankes ini belum pernah mengirim laporan bulanan.</p>
        <?php endif; ?>
    </div>

<?php elseif ($kab_id > 0): 
    // LEVEL 2: LIHAT DAFTAR FASYANKES BERDASARKAN KABUPATEN
    $q_kab = mysqli_query($koneksi, "SELECT nama_kabupaten FROM kabupaten_kota WHERE id_kabupaten = '$kab_id'");
    $nama_kab = mysqli_fetch_assoc($q_kab)['nama_kabupaten'];
    
    $q_faskes = mysqli_query($koneksi, "SELECT * FROM fasyankes WHERE id_kabupaten = '$kab_id' ORDER BY nama_fasyankes ASC");
?>
    <a href="index.php?menu=laporan" class="btn-action" style="background: #ff5252; padding: 10px 15px; border-radius: 6px; color: white; text-decoration: none; display: inline-block; margin-bottom: 20px; font-weight: bold;">&larr; Kembali ke Daftar Wilayah</a>

    <div class="card-box">
        <h3 style="margin-bottom: 15px;">Fasyankes di Wilayah: <span style="color: var(--color-teal);"><?php echo htmlspecialchars($nama_kab); ?></span></h3>
        
        <?php if (mysqli_num_rows($q_faskes) > 0): ?>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">No</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Nama Fasyankes</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">Pimpinan</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: left;">No. Surat Izin</th>
                        <th style="padding: 12px; border-bottom: 2px solid #ddd; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($f = mysqli_fetch_assoc($q_faskes)): ?>
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo $no++; ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><b><?php echo htmlspecialchars($f['nama_fasyankes']); ?></b></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($f['nama_pimpinan']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($f['no_surat_izin']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #eee; text-align: center;">
                            <a href="index.php?menu=laporan&faskes_id=<?php echo $f['id_fasyankes']; ?>" class="btn-action" style="background: var(--color-teal); padding: 8px 15px; border-radius: 4px; text-decoration: none; color: white; font-weight: bold; font-size: 13px;">Buka Laporan</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-light); padding: 20px;">Belum ada fasyankes terdaftar di wilayah ini.</p>
        <?php endif; ?>
    </div>

<?php else: 
    // LEVEL 1: TAMPILKAN DAFTAR KABUPATEN / KOTA
    $q_wilayah = mysqli_query($koneksi, "
        SELECT k.id_kabupaten, k.nama_kabupaten, COUNT(f.id_fasyankes) as jml_faskes 
        FROM kabupaten_kota k 
        LEFT JOIN fasyankes f ON k.id_kabupaten = f.id_kabupaten 
        GROUP BY k.id_kabupaten 
        ORDER BY k.nama_kabupaten ASC
    ");
?>
    <div class="grid-cards">
        <?php while ($w = mysqli_fetch_assoc($q_wilayah)): ?>
        <div class="sub-card" style="border-top-color: var(--color-teal); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 16px; margin-bottom: 8px; color: #333;"><?php echo htmlspecialchars($w['nama_kabupaten']); ?></h4>
                <p style="font-size: 13px; color: var(--text-light); margin-bottom: 15px;">Mencakup <b style="color: var(--color-orange);"><?php echo $w['jml_faskes']; ?> Fasyankes</b> terdaftar.</p>
            </div>
            <a href="index.php?menu=laporan&kab_id=<?php echo $w['id_kabupaten']; ?>" class="btn-action" style="background: var(--color-teal); text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; text-decoration: none; color: white; display: block;">Lihat Fasyankes &rarr;</a>
        </div>
        <?php endwhile; ?>
    </div>
<?php endif; ?>