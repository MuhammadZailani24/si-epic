<?php
include __DIR__ . '/../config/koneksi.php';

// Pastikan data dipanggil sesuai urutan yang diatur Admin (ORDER BY urutan ASC)
$query_format = mysqli_query($koneksi, "SELECT * FROM dokumen_publik WHERE kategori = 'format_dokumen' ORDER BY urutan ASC, created_at ASC");
?>

<div class="card-box" style="border-left: 6px solid var(--color-teal); margin-bottom: 25px;">
    <h2>Format Dokumen Pelaksanaan Penerbitan ICV / e-ICV</h2>
    <p style="color: var(--text-light); margin-top: 5px;">Pusat unduhan template dokumen resmi pendukung operasional.</p>
</div>

<!-- Container untuk List Vertikal -->
<div style="display: flex; flex-direction: column; gap: 15px;">
    <?php if (mysqli_num_rows($query_format) > 0): ?>
        <?php while($f = mysqli_fetch_assoc($query_format)): ?>
        
        <!-- Baris List / Row Dokumen -->
        <div style="background: #ffffff; border-radius: 10px; padding: 18px 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border: 1px solid #e2e8f0; border-left: 5px solid var(--color-cyan); box-shadow: 0 2px 5px rgba(0,0,0,0.02);">
            
            <!-- Bagian Kiri: Informasi Teks -->
            <div style="flex: 1; min-width: 250px;">
                <div style="font-size: 11px; font-weight: 800; color: var(--color-cyan); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                    Dokumen #<?php echo $f['urutan'] + 1; ?>
                </div>
                <h4 style="font-size: 16px; margin: 0 0 6px 0; color: #1e293b; font-weight: 700;">
                    <?php echo htmlspecialchars($f['judul_dokumen']); ?>
                </h4>
                <p style="font-size: 13px; color: #64748b; margin: 0;">
                    <i class="far fa-calendar-alt" style="margin-right: 5px;"></i> Diunggah pada: <?php echo date('d M Y', strtotime($f['created_at'])); ?>
                </p>
            </div>
            
            <!-- Bagian Kanan: Tombol Aksi -->
            <div style="display: flex; gap: 10px;">
                <a href="../lihat_dokumen.php?id=<?php echo (int)$f['id_dokumen']; ?>" target="_blank" style="background: #64748b; color: white; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.2s ease;">
                    <i class="fas fa-eye"></i> Lihat
                </a>
                <a href="../uploads/<?php echo htmlspecialchars($f['nama_file']); ?>" download style="background: var(--color-teal); color: white; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px; transition: all 0.2s ease;">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>

        </div>

        <?php endwhile; ?>
    <?php else: ?>
        <div class="card-box" style="text-align: center; color: var(--text-light); padding: 40px 20px;">
            <i class="fas fa-folder-open" style="font-size: 32px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <p style="margin: 0;">Belum ada format dokumen yang diunggah oleh Admin.</p>
        </div>
    <?php endif; ?>
</div>