<?php
include __DIR__ . '/../config/koneksi.php';
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal);">
    <h2 style="color: var(--text-main);">Petunjuk Teknis (Juknis)</h2>
    <p style="color: var(--text-muted); margin-top: 5px;">Panduan operasional resmi terbaru yang diterbitkan oleh Administrator BKK Kelas I Banjarmasin.</p>
</div>

<div class="card-box" style="border-top: 4px solid var(--primary);">
    <h3 style="margin-bottom: 20px; color: var(--text-main);">Daftar Dokumen Panduan</h3>
    
    <?php
    // Memanggil data berdasarkan urutan yang diset admin
    $q_files = mysqli_query($koneksi, "
        SELECT * FROM dokumen_publik 
        WHERE kategori = 'Juknis' 
        ORDER BY urutan ASC, id_dokumen ASC
    ");
    
    if (mysqli_num_rows($q_files) > 0):
    ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th>Judul Dokumen Juknis</th>
                    <th>Tanggal Rilis</th>
                    <th style="text-align: center; width: 25%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; while($f = mysqli_fetch_assoc($q_files)): ?>
                <tr>
                    <td><div style="font-weight: 800; color: var(--text-muted); font-size: 14px;"><?php echo $no++; ?></div></td>
                    <td>
                        <div style="font-weight: 800; color: var(--text-main); font-size: 15px; margin-bottom: 4px;"><?php echo htmlspecialchars($f['judul_dokumen']); ?></div>
                        <div style="font-size: 12px; color: var(--text-muted); font-weight: 600;">File: <?php echo htmlspecialchars(substr($f['nama_file'], 11)); ?></div>
                    </td>
                    <td>
                        <div style="font-size: 13px; font-weight: 700; color: var(--text-dark);">
                            <?php echo date('d F Y', strtotime($f['created_at'])); ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" target="_blank" class="btn-aksi" style="background: var(--surface-2); color: var(--text-main); border: 1px solid var(--border-strong); padding: 8px 16px; font-size: 12px; box-shadow: none;">Lihat Dokumen</a>
                            <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" download class="btn-aksi btn-submit-admin" style="padding: 8px 16px; font-size: 12px;">Unduh Berkas</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px 20px; background: var(--surface-2); border-radius: 12px; border: 2px dashed var(--border-strong);">
            <div style="font-size: 40px; margin-bottom: 10px;">📄</div>
            <h4 style="color: var(--text-dark); margin-bottom: 5px;">Dokumen Kosong</h4>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Belum ada Petunjuk Teknis yang diterbitkan oleh Administrator.</p>
        </div>
    <?php endif; ?>
</div>